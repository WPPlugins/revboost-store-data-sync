<?php
/**
 * Event-Driven Real-time Synchronization Hooks for WordPress, WooCommerce & Google Sheets
 *
 * Listens for Post, Product, Order, and User updates, stock adjustments, thank you page visits,
 * trashing/untrashing, and bulk actions. Locates matching items in Google Sheets using the
 * indexed lookup (revsheet_format_index_number pattern), retrieves updated attributes using
 * WordPress/WooCommerce native functions, and updates/deletes single rows in Google Sheets.
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Revsheet\EventHooks' ) ) {

	/**
	 * Class EventHooks
	 */
	class EventHooks {

		/**
		 * Static registry to prevent duplicate executions within a single PHP request.
		 *
		 * @var array
		 */
		protected static $processed_requests = [];

		/**
		 * Static in-memory queue to debounce multiple hooks into a single execution.
		 * Structure: [ 'product_191' => [ 'source' => 'product', 'item_id' => 191 ], ... ]
		 *
		 * @var array
		 */
		protected static $sync_queue = [];

		/**
		 * Whether the shutdown hook has been registered.
		 *
		 * @var bool
		 */
		protected static $shutdown_registered = false;

		/**
		 * Static in-memory cache for sheet headers to prevent duplicate network calls.
		 *
		 * @var array
		 */
		protected static $cached_headers = [];

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->register_hooks();
		}

		/**
		 * Register WordPress and WooCommerce event action hooks.
		 *
		 * @return void
		 */
		public function register_hooks() {
			// ==========================================
			// 1. WooCommerce Order Hooks
			// ==========================================
			add_action( 'woocommerce_thankyou', [ $this, 'woocommerce_thankyou' ], 10, 1 );
			add_action( 'woocommerce_update_order', [ $this, 'update_order_callback' ], 10, 2 );
			add_action( 'woocommerce_order_status_changed', [ $this, 'order_status_changed_callback' ], 10, 4 );
			add_action( 'woocommerce_trash_order', [ $this, 'save_post_callback_trash' ], 10, 1 );
			add_action( 'woocommerce_untrash_order', [ $this, 'save_post_callback_untrash' ], 10, 1 );

			// ==========================================
			// 2. WooCommerce Product & Stock Hooks
			// ==========================================
			add_action( 'woocommerce_product_set_stock', [ $this, 'revsheet_woocommerce_product_set_stock' ], 10, 1 );
			add_action( 'woocommerce_after_product_object_save', [ $this, 'after_save_product' ], 10, 2 );
			add_action( 'woocommerce_product_bulk_edit_save', [ $this, 'after_product_quick_edit' ], 10, 1 );
			add_action( 'woocommerce_product_quick_edit_save', [ $this, 'after_product_quick_edit' ], 10, 1 );
			add_action( 'woocommerce_save_product_variation', [ $this, 'after_update_product_variation' ], 10, 2 );
			add_action( 'woocommerce_before_delete_product_variation', [ $this, 'trashed_post_callback' ], 10, 1 );

			// ==========================================
			// 3. Post Trashed / Untrashed & Save Hooks
			// ==========================================
			add_action( 'trashed_post', [ $this, 'trashed_post_callback' ], 10, 1 );
			add_action( 'untrashed_post', [ $this, 'untrashed_post_callback' ], 10, 1 );
			add_action( 'save_post', [ $this, 'on_save_post' ], 20, 3 );
			add_action( 'post_updated', [ $this, 'on_post_updated' ], 20, 3 );

			// ==========================================
			// 4. WordPress User Lifecycle Hooks
			// ==========================================
			add_action( 'user_register', [ $this, 'on_user_register' ], 10, 1 );
			add_action( 'profile_update', [ $this, 'on_profile_update' ], 10, 2 );
			add_action( 'delete_user', [ $this, 'on_delete_user' ], 10, 1 );

			// ==========================================
			// 5. Post-Sale Background Cron Product Sync
			// ==========================================
			add_action( 'revsheet_sync_sold_products_cron', [ $this, 'process_sold_products_cron' ], 10, 1 );

			// ==========================================
			// 6. Cross-Sheet Background Cron Reflection Sync
			// ==========================================
			add_action( 'revsheet_cross_sheet_sync_cron', [ $this, 'process_cross_sheet_sync_cron' ], 10, 1 );
		}

		// =========================================================================
		// Loop Prevention & De-bounce Queue Engine
		// =========================================================================

		/**
		 * Determines whether the current request is an incoming sync from Google Sheets / REST API.
		 * If true, all outgoing event-driven hooks must remain silent to prevent loops.
		 *
		 * @return bool
		 */
		public static function is_incoming_sync() {
			if ( defined( 'REVSHEET_IS_INCOMING_SYNC' ) && REVSHEET_IS_INCOMING_SYNC ) {
				return true;
			}

			// Detect incoming RevSheet REST API requests early before hooks fire
			if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
				$uri = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
				if (
					false !== strpos( $uri, '/wp-json/revsheet/' ) ||
					false !== strpos( $uri, 'rest_route=%2Frevsheet' ) ||
					false !== strpos( $uri, 'rest_route=/revsheet' ) ||
					false !== strpos( $uri, 'revsheet/v1' )
				) {
					if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
						define( 'REVSHEET_IS_INCOMING_SYNC', true );
					}
					return true;
				}
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Webhook authentication token verified via header or query parameter.
			if ( ! empty( $_SERVER['HTTP_X_REVSHEET_TOKEN'] ) || ( ! empty( $_GET['token'] ) && isset( $_GET['mode'] ) ) ) {
				if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
					define( 'REVSHEET_IS_INCOMING_SYNC', true );
				}
				return true;
			}

			if ( apply_filters( 'revsheet_suppress_outgoing_sync', false ) ) {
				return true;
			}

			return false;
		}

		/**
		 * Queues an entity for single deferred execution on 'shutdown'.
		 * Dedupes duplicate hooks (e.g. stock + save + variation) so only 1 Google Sheets API hit occurs per item.
		 *
		 * @param string $source  Entity type ('product', 'order', 'post', 'user').
		 * @param int    $item_id Entity ID.
		 * @return void
		 */
		public function queue_sync( $source, $item_id ) {
			if ( self::is_incoming_sync() ) {
				return;
			}

			$item_id = intval( $item_id );
			if ( ! $item_id || empty( $source ) ) {
				return;
			}

			$key = "{$source}_{$item_id}";
			self::$sync_queue[ $key ] = [
				'source'  => $source,
				'item_id' => $item_id,
			];

			if ( ! self::$shutdown_registered ) {
				add_action( 'shutdown', [ $this, 'process_sync_queue' ], 999 );
				self::$shutdown_registered = true;
			}
		}

		/**
		 * Processes all queued entities on WordPress 'shutdown'.
		 * Dispatches exactly one sync call per unique entity to Google Sheets.
		 *
		 * @return void
		 */
		public function process_sync_queue() {
			if ( self::is_incoming_sync() ) {
				self::$sync_queue = [];
				return;
			}

			if ( empty( self::$sync_queue ) ) {
				return;
			}

			$queue = self::$sync_queue;
			self::$sync_queue = [];

			// If FastCGI is available, close the browser connection immediately
			// so the user experiences an instant page load while Google API syncs in background.
			if ( function_exists( 'fastcgi_finish_request' ) && php_sapi_name() !== 'cli' ) {
				@session_write_close();
				@fastcgi_finish_request();
			}

			foreach ( $queue as $entry ) {
				$this->handle_single_sync( $entry['source'], $entry['item_id'], true );
			}
		}

		// =========================================================================
		// Order Callbacks
		// =========================================================================

		/**
		 * Callback when customer completes order and arrives on the Thank You page.
		 * Syncs the order to the Order sheet, AND triggers product sync for all
		 * purchased items so that reduced stock and increased sales are immediately
		 * updated in connected Product sheets.
		 *
		 * @param int $order_id Order ID.
		 * @return void
		 */
		public function woocommerce_thankyou( $order_id ) {
			if ( ! $order_id ) {
				return;
			}

			// 1. Queue the Order for syncing to Order Sheet(s)
			$this->queue_sync( 'order', $order_id );

			// 2. Reduce stock & update sales for purchased products in Product Sheet(s)
			// Runs via background cron only if an active Product sync task is configured
			if ( function_exists( 'wc_get_order' ) && $this->has_active_product_sync_task() ) {
				$order = wc_get_order( $order_id );
				if ( $order ) {
					$product_ids = [];
					foreach ( $order->get_items() as $item ) {
						$product_id   = $item->get_product_id();
						$variation_id = $item->get_variation_id();

						if ( $product_id ) {
							$product_ids[] = intval( $product_id );
						}
						if ( $variation_id ) {
							$product_ids[] = intval( $variation_id );
						}
					}

					$product_ids = array_unique( array_filter( $product_ids ) );

					if ( ! empty( $product_ids ) ) {
						$use_cron = apply_filters( 'revsheet_enable_sale_product_cron', true );
						if ( $use_cron && function_exists( 'wp_schedule_single_event' ) ) {
							// Queue sold products for background cron execution so checkout is instantaneous
							wp_schedule_single_event( time(), 'revsheet_sync_sold_products_cron', [ $product_ids ] );
						} else {
							foreach ( $product_ids as $pid ) {
								$this->queue_sync( 'product', $pid );
							}
						}
					}
				}
			}
		}

		/**
		 * Callback when an order is updated.
		 *
		 * @param int      $order_id Order ID.
		 * @param \WP_Post|null $order_post Order post object or null.
		 * @return void
		 */
		public function update_order_callback( $order_id, $order_post = null ) {
			$this->queue_sync( 'order', $order_id );
		}

		/**
		 * Callback when order status changes.
		 *
		 * @param int         $order_id   Order ID.
		 * @param string|null $old_status Old status slug.
		 * @param string|null $new_status New status slug.
		 * @param \WC_Order|null $order   Order object.
		 * @return void
		 */
		public function order_status_changed_callback( $order_id, $old_status = null, $new_status = null, $order = null ) {
			// Queue order row
			$this->queue_sync( 'order', $order_id );

			// If status changed to cancelled, refunded, failed, or completed, stock/sales may change: sync products via cron
			if ( in_array( $new_status, [ 'cancelled', 'refunded', 'failed', 'completed' ], true ) && $this->has_active_product_sync_task() ) {
				if ( ! is_a( $order, 'WC_Order' ) && function_exists( 'wc_get_order' ) ) {
					$order = wc_get_order( $order_id );
				}
				if ( $order ) {
					$p_ids = [];
					foreach ( $order->get_items() as $item ) {
						$p_id = $item->get_product_id();
						if ( $p_id ) {
							$p_ids[] = intval( $p_id );
						}
					}
					$p_ids = array_unique( array_filter( $p_ids ) );
					if ( ! empty( $p_ids ) ) {
						if ( apply_filters( 'revsheet_enable_sale_product_cron', true ) && function_exists( 'wp_schedule_single_event' ) ) {
							wp_schedule_single_event( time(), 'revsheet_sync_sold_products_cron', [ $p_ids ] );
						} else {
							foreach ( $p_ids as $p_id ) {
								$this->queue_sync( 'product', $p_id );
							}
						}
					}
				}
			}
		}

		/**
		 * Check if there is an active product sync task configured.
		 *
		 * @return bool
		 */
		public function has_active_product_sync_task() {
			$tasks = function_exists( 'revsheet_get_tasks' ) ? revsheet_get_tasks() : [];
			if ( empty( $tasks ) || ! is_array( $tasks ) ) {
				return false;
			}
			foreach ( $tasks as $task ) {
				if ( ! empty( $task['status'] ) && 'active' === $task['status'] && ! empty( $task['source'] ) && 'product' === $task['source'] ) {
					$direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
					if ( 'sheet_to_wp' !== $direction && 'backup' !== $direction ) {
						return true;
					}
				}
			}
			return false;
		}

		/**
		 * Background cron handler to sync sold products after an order/sale.
		 *
		 * @param array $product_ids List of product/variation IDs to sync.
		 * @return void
		 */
		public function process_sold_products_cron( $product_ids ) {
			if ( empty( $product_ids ) || ! is_array( $product_ids ) ) {
				return;
			}
			foreach ( $product_ids as $pid ) {
				$this->handle_single_sync( 'product', intval( $pid ), true );
			}
		}

		/**
		 * Background cron handler to reflect changes across other connected Google Sheets.
		 * When an update originates from Sheet 1, this cron syncs the changes to Sheet 2, Sheet 3, etc.
		 *
		 * @param string $queue_id Transient key storing update payload.
		 * @return void
		 */
		public function process_cross_sheet_sync_cron( $queue_id ) {
			if ( empty( $queue_id ) ) {
				return;
			}

			$data = get_transient( $queue_id );
			if ( empty( $data ) || ! is_array( $data ) ) {
				return;
			}

			// Clean up transient immediately
			delete_transient( $queue_id );

			$source   = ! empty( $data['source'] ) ? sanitize_key( $data['source'] ) : 'product';
			$item_ids = ! empty( $data['item_ids'] ) ? (array) $data['item_ids'] : [];
			$task_ids = ! empty( $data['task_ids'] ) ? (array) $data['task_ids'] : [];

			if ( empty( $item_ids ) || empty( $task_ids ) ) {
				return;
			}

			// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Extended execution time for batch cross-sheet background sync.
			@set_time_limit( 180 );
			// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Extended memory limit for batch cross-sheet background sync.
			@ini_set( 'memory_limit', '256M' );

			foreach ( $task_ids as $tid ) {
				$task = revsheet_get_task( $tid );
				if ( ! $task || empty( $task['status'] ) || 'active' !== $task['status'] ) {
					continue;
				}

				// ONLY allow syncing changes to other sheets if direction is strictly 'two_way' or 'wp_to_sheet'
				$direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
				if ( ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
					continue;
				}

				foreach ( $item_ids as $item_id ) {
					$item_id = intval( $item_id );
					if ( ! $item_id ) {
						continue;
					}

					$object = null;
					if ( 'product' === $source ) {
						if ( function_exists( 'wc_get_product' ) ) {
							$object = wc_get_product( $item_id );
						}
					} elseif ( 'order' === $source ) {
						if ( function_exists( 'wc_get_order' ) ) {
							$object = wc_get_order( $item_id );
						}
					} elseif ( 'user' === $source ) {
						$object = get_user_by( 'id', $item_id );
					} else {
						$object = get_post( $item_id );
					}

					if ( ! $object ) {
						continue;
					}

					// Verify task filters (category, status, etc.)
					if ( ! $this->task_matches_item_filters( $source, $item_id, $object, $task ) ) {
						$this->delete_entity_from_single_task_sheet( $source, $item_id, $task );
						continue;
					}

					// Update target row in this secondary/other sheet
					$this->sync_item_to_task( $source, $item_id, $object, $task );
				}
			}
		}

		/**
		 * Callback when an order is moved to trash.
		 * Deletes the matching order row from connected Google Sheets.
		 *
		 * @param int $order_id Order ID.
		 * @return void
		 */
		public function save_post_callback_trash( $order_id ) {
			$this->delete_entity_from_sheets( 'order', $order_id );
		}

		/**
		 * Callback when an order is restored from trash.
		 * Re-syncs the order back into connected Google Sheets.
		 *
		 * @param int $order_id Order ID.
		 * @return void
		 */
		public function save_post_callback_untrash( $order_id ) {
			$this->queue_sync( 'order', $order_id );
		}

		// =========================================================================
		// Product Callbacks
		// =========================================================================

		/**
		 * Callback when product stock is updated.
		 *
		 * @param \WC_Product|int $product Product object or ID.
		 * @return void
		 */
		public function revsheet_woocommerce_product_set_stock( $product ) {
			$product_id = is_object( $product ) && method_exists( $product, 'get_id' ) ? $product->get_id() : intval( $product );
			if ( $product_id ) {
				$this->queue_sync( 'product', $product_id );
			}
		}

		/**
		 * Callback when a product object is saved.
		 *
		 * @param \WC_Product $product    Product object.
		 * @param mixed       $data_store Data store.
		 * @return void
		 */
		public function after_save_product( $product, $data_store = null ) {
			$product_obj = is_object( $product ) ? $product : wc_get_product( intval( $product ) );
			$product_id  = ( $product_obj && method_exists( $product_obj, 'get_id' ) ) ? $product_obj->get_id() : intval( $product );
			if ( $product_id ) {
				$this->queue_sync( 'product', $product_id );
				if ( $product_obj && method_exists( $product_obj, 'is_type' ) && $product_obj->is_type( 'variable' ) && method_exists( $product_obj, 'get_children' ) ) {
					foreach ( (array) $product_obj->get_children() as $child_id ) {
						if ( $child_id ) {
							$this->queue_sync( 'product', intval( $child_id ) );
						}
					}
				}
			}
		}

		/**
		 * Callback when product is saved via bulk edit or quick edit.
		 *
		 * @param \WC_Product|int $product Product object or ID.
		 * @return void
		 */
		public function after_product_quick_edit( $product ) {
			$product_obj = is_object( $product ) ? $product : wc_get_product( intval( $product ) );
			$product_id  = ( $product_obj && method_exists( $product_obj, 'get_id' ) ) ? $product_obj->get_id() : intval( $product );
			if ( $product_id ) {
				$this->queue_sync( 'product', $product_id );
				if ( $product_obj && method_exists( $product_obj, 'is_type' ) && $product_obj->is_type( 'variable' ) && method_exists( $product_obj, 'get_children' ) ) {
					foreach ( (array) $product_obj->get_children() as $child_id ) {
						if ( $child_id ) {
							$this->queue_sync( 'product', intval( $child_id ) );
						}
					}
				}
			}
		}

		/**
		 * Callback when a product variation is saved.
		 *
		 * @param int $variation_id Variation ID.
		 * @param int $i            Index.
		 * @return void
		 */
		public function after_update_product_variation( $variation_id, $i = 0 ) {
			if ( $variation_id ) {
				$this->queue_sync( 'product', $variation_id );
			}
		}

		// =========================================================================
		// Post & Trashed / Untrashed Callbacks
		// =========================================================================

		/**
		 * Callback when any post is moved to trash.
		 *
		 * @param int $post_id Post ID.
		 * @return void
		 */
		public function trashed_post_callback( $post_id ) {
			$post_type = get_post_type( $post_id );
			if ( in_array( $post_type, [ 'product', 'product_variation' ], true ) ) {
				$this->delete_entity_from_sheets( 'product', $post_id );
			} elseif ( in_array( $post_type, [ 'shop_order' ], true ) ) {
				$this->delete_entity_from_sheets( 'order', $post_id );
			} else {
				$syncable_types = function_exists( 'revsheet_get_syncable_post_types' ) ? array_keys( revsheet_get_syncable_post_types() ) : [ 'post' ];
				if ( in_array( $post_type, $syncable_types, true ) ) {
					$this->delete_entity_from_sheets( 'post', $post_id );
				}
			}
		}

		/**
		 * Callback when any post is restored from trash.
		 *
		 * @param int $post_id Post ID.
		 * @return void
		 */
		public function untrashed_post_callback( $post_id ) {
			$post_type = get_post_type( $post_id );
			if ( in_array( $post_type, [ 'product', 'product_variation' ], true ) ) {
				$this->queue_sync( 'product', $post_id );
			} elseif ( in_array( $post_type, [ 'shop_order' ], true ) ) {
				$this->queue_sync( 'order', $post_id );
			} else {
				$syncable_types = function_exists( 'revsheet_get_syncable_post_types' ) ? array_keys( revsheet_get_syncable_post_types() ) : [ 'post' ];
				if ( in_array( $post_type, $syncable_types, true ) ) {
					$this->queue_sync( 'post', $post_id );
				}
			}
		}

		/**
		 * Callback when a WordPress Post or Page is saved/updated.
		 *
		 * @param int      $post_id Post ID.
		 * @param \WP_Post $post    Post object.
		 * @param bool     $update  Whether this is an existing post update.
		 * @return void
		 */
		public function on_save_post( $post_id, $post = null, $update = null ) {
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			}
			if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
				return;
			}
			if ( self::is_incoming_sync() ) {
				return;
			}

			if ( ! is_a( $post, 'WP_Post' ) ) {
				$post = get_post( $post_id );
			}
			if ( ! $post ) {
				return;
			}

			// Exclude WooCommerce products and orders (handled by dedicated hooks)
			if ( in_array( $post->post_type, [ 'product', 'product_variation', 'shop_order' ], true ) ) {
				return;
			}

			// Only process eligible public post types and CPTs (excluding pages and WC core types)
			$syncable_types = function_exists( 'revsheet_get_syncable_post_types' ) ? array_keys( revsheet_get_syncable_post_types() ) : [ 'post' ];
			if ( ! in_array( $post->post_type, $syncable_types, true ) ) {
				return;
			}

			// Skip auto-drafts and trash
			if ( in_array( $post->post_status, [ 'auto-draft', 'inherit', 'trash' ], true ) ) {
				return;
			}

			$this->queue_sync( 'post', $post_id );
		}

		/**
		 * Callback when an existing post is updated.
		 *
		 * @param int      $post_id     Post ID.
		 * @param \WP_Post $post_after  Post object after update.
		 * @param \WP_Post $post_before Post object before update.
		 * @return void
		 */
		public function on_post_updated( $post_id, $post_after = null, $post_before = null ) {
			$this->on_save_post( $post_id, $post_after );
		}

		// =========================================================================
		// User Lifecycle Callbacks
		// =========================================================================

		/**
		 * Callback when a new user registers in WordPress.
		 *
		 * @param int $user_id User ID.
		 * @return void
		 */
		public function on_user_register( $user_id ) {
			if ( $user_id ) {
				$this->queue_sync( 'user', $user_id );
			}
		}

		/**
		 * Callback when an existing user's profile is updated.
		 *
		 * @param int      $user_id       User ID.
		 * @param \WP_User $old_user_data Old user data.
		 * @return void
		 */
		public function on_profile_update( $user_id, $old_user_data = null ) {
			if ( $user_id ) {
				$this->queue_sync( 'user', $user_id );
			}
		}

		/**
		 * Callback when a user is deleted from WordPress.
		 *
		 * @param int $user_id User ID.
		 * @return void
		 */
		public function on_delete_user( $user_id ) {
			if ( $user_id ) {
				$this->delete_entity_from_sheets( 'user', $user_id );
			}
		}

		// =========================================================================
		// Core Sync Engine
		// =========================================================================

		/**
		 * Core dispatcher to locate matching tasks and sync single entity to connected Google Sheets.
		 *
		 * @param string $source     Source entity type ('order', 'product', 'post', 'user').
		 * @param int    $item_id    Entity identifier (Order ID, Product ID, Post ID, User ID).
		 * @param bool   $force_sync Bypass request deduplication.
		 * @return bool
		 */
		public function handle_single_sync( $source, $item_id, $force_sync = false ) {
			$item_id = intval( $item_id );
			if ( ! $item_id ) {
				return false;
			}

			// Prevent sync loops when processing incoming webhooks/bulk updates from Google Sheets
			if ( self::is_incoming_sync() ) {
				return false;
			}

			// If not forced (external direct call), debounce via queue and let shutdown handle it
			if ( ! $force_sync ) {
				$this->queue_sync( $source, $item_id );
				return true;
			}

			// Prevent duplicate consecutive runs within the same request lifecycle
			$req_key = "{$source}_{$item_id}";
			if ( isset( self::$processed_requests[ $req_key ] ) ) {
				return false;
			}
			self::$processed_requests[ $req_key ] = true;



			// Retrieve all tasks
			$all_tasks = revsheet_get_tasks();
			if ( empty( $all_tasks ) || ! is_array( $all_tasks ) ) {
				return false;
			}

			// Filter tasks actively connected to this entity type
			$matching_tasks = [];
			foreach ( $all_tasks as $task ) {
				if ( empty( $task['status'] ) || 'active' !== $task['status'] ) {
					continue;
				}

				$task_source = ! empty( $task['source'] ) ? $task['source'] : 'product';
				if ( $task_source !== $source ) {
					if ( ! ( 'page' === $source && 'post' === $task_source ) ) {
						continue;
					}
				}

				// ONLY allow syncing changes to other sheets if direction is strictly 'two_way' or 'wp_to_sheet'
				$direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
				if ( ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
					continue;
				}

				// Skip manual snapshot tasks from automatic single updates
				$sync_mode = ! empty( $task['sync_mode'] ) ? $task['sync_mode'] : 'realtime';
				if ( 'manual' === $sync_mode ) {
					continue;
				}

				if ( empty( $task['spreadsheet_id'] ) ) {
					continue;
				}

				$matching_tasks[] = $task;
			}

			if ( empty( $matching_tasks ) ) {
				return false;
			}

			// Retrieve the entity object cleanly using native WordPress / WooCommerce functions
			$object = null;
			if ( 'order' === $source ) {
				if ( ! function_exists( 'wc_get_order' ) ) {
					return false;
				}
				$object = wc_get_order( $item_id );
				if ( ! is_a( $object, 'WC_Order' ) ) {
					return false;
				}
			} elseif ( 'product' === $source ) {
				if ( ! function_exists( 'wc_get_product' ) ) {
					return false;
				}
				$object = wc_get_product( $item_id );
				if ( ! is_a( $object, 'WC_Product' ) ) {
					return false;
				}
			} elseif ( 'post' === $source || 'page' === $source ) {
				$object = get_post( $item_id );
				if ( ! is_a( $object, 'WP_Post' ) ) {
					return false;
				}
			} elseif ( 'user' === $source ) {
				$object = get_user_by( 'id', $item_id );
				if ( ! is_a( $object, 'WP_User' ) ) {
					return false;
				}
			}

			$all_successful = true;

			// Loop through all connected tasks for this entity
			foreach ( $matching_tasks as $task ) {
				// Verify task filter rules (Category, Status, Date Range):
				// If item does not match task filters, ensure it is removed from this sheet if previously present, and skip syncing.
				if ( ! $this->task_matches_item_filters( $source, $item_id, $object, $task ) ) {
					$this->delete_entity_from_single_task_sheet( $source, $item_id, $task );
					continue;
				}

				$synced = $this->sync_item_to_task( $source, $item_id, $object, $task );
				if ( ! $synced ) {
					$all_successful = false;
				}
			}

			return $all_successful;
		}

		/**
		 * Checks whether a single entity matches the category and status filter rules of a task.
		 *
		 * If a task is configured to sync only specific categories or publication statuses,
		 * items belonging to other categories or statuses will be skipped and will NOT touch that task's sheet.
		 *
		 * @param string $source  Source entity type ('product', 'order', 'post', 'user').
		 * @param int    $item_id Item ID.
		 * @param object $object  Entity object.
		 * @param array  $task    Task configuration.
		 * @return bool True if item matches all active task filters, false to skip.
		 */
		protected function task_matches_item_filters( $source, $item_id, $object, $task ) {
			if ( empty( $task['filters'] ) || ! is_array( $task['filters'] ) ) {
				return true;
			}

			$filters = $task['filters'];

			// 1. PRODUCT FILTERS (Category & Publication Status)
			if ( 'product' === $source ) {
				// 1.1 Category Filter:
				if ( ! empty( $filters['export_categories'] ) ) {
					$allowed_cats = array_filter( (array) $filters['export_categories'], function ( $c ) {
						return ! empty( $c ) && 'all' !== $c;
					} );

					if ( ! empty( $allowed_cats ) ) {
						$target_product_id = $item_id;
						if ( is_a( $object, 'WC_Product' ) ) {
							$target_product_id = $object->get_id();
							if ( $object->is_type( 'variation' ) ) {
								$parent_id = $object->get_parent_id();
								if ( $parent_id ) {
									$target_product_id = $parent_id;
								}
							}
						}

						$product_cat_slugs = wp_get_post_terms( $target_product_id, 'product_cat', [ 'fields' => 'slugs' ] );
						if ( is_wp_error( $product_cat_slugs ) ) {
							$product_cat_slugs = [];
						}

						$product_cat_ids = wp_get_post_terms( $target_product_id, 'product_cat', [ 'fields' => 'ids' ] );
						if ( is_wp_error( $product_cat_ids ) ) {
							$product_cat_ids = [];
						}

						// Fetch directly from WC_Product if available to avoid stale object caches
						if ( is_a( $object, 'WC_Product' ) && method_exists( $object, 'get_category_ids' ) ) {
							$wc_cat_ids = $object->get_category_ids();
							if ( ! empty( $wc_cat_ids ) && is_array( $wc_cat_ids ) ) {
								$product_cat_ids = array_unique( array_merge( $product_cat_ids, array_map( 'intval', $wc_cat_ids ) ) );
							}
						}

						// Include parent ancestor category IDs and slugs (so subcategory products match parent filters)
						if ( ! empty( $product_cat_ids ) ) {
							$ancestor_ids = [];
							foreach ( $product_cat_ids as $cid ) {
								$ancs = get_ancestors( $cid, 'product_cat', 'taxonomy' );
								if ( ! empty( $ancs ) ) {
									$ancestor_ids = array_merge( $ancestor_ids, $ancs );
								}
							}
							if ( ! empty( $ancestor_ids ) ) {
								$product_cat_ids = array_unique( array_merge( $product_cat_ids, array_map( 'intval', $ancestor_ids ) ) );
							}
						}

						// Resolve slugs for all accumulated category IDs
						foreach ( $product_cat_ids as $cid ) {
							$term = get_term( $cid, 'product_cat' );
							if ( $term && ! is_wp_error( $term ) && ! empty( $term->slug ) ) {
								$product_cat_slugs[] = $term->slug;
							}
						}
						$product_cat_slugs = array_values( array_unique( $product_cat_slugs ) );

						$has_matching_category = false;
						foreach ( $allowed_cats as $allowed ) {
							$allowed_str = strval( $allowed );
							if ( in_array( $allowed_str, $product_cat_slugs, true ) || ( is_numeric( $allowed ) && in_array( intval( $allowed ), $product_cat_ids, true ) ) ) {
								$has_matching_category = true;
								break;
							}
						}

						if ( ! $has_matching_category ) {
							// Product belongs to a different category! Skip syncing to this sheet!
							return false;
						}
					}
				}

				// 1.2 Product Status Filter:
				if ( ! empty( $filters['export_post_status'] ) && 'all' !== $filters['export_post_status'] ) {
					$current_status = '';
					if ( is_a( $object, 'WC_Product' ) ) {
						if ( $object->is_type( 'variation' ) && $object->get_parent_id() ) {
							$parent_obj     = wc_get_product( $object->get_parent_id() );
							$current_status = $parent_obj ? $parent_obj->get_status() : get_post_status( $object->get_parent_id() );
						} else {
							$current_status = $object->get_status();
						}
					} else {
						$current_status = get_post_status( $item_id );
					}

					if ( $current_status !== $filters['export_post_status'] ) {
						return false;
					}
				}
			}

			// 2. ORDER FILTERS (Order Status)
			if ( 'order' === $source ) {
				$filter_status = ! empty( $filters['export_order_status'] ) ? $filters['export_order_status'] : ( ! empty( $filters['order_statuses'] ) ? $filters['order_statuses'] : 'all' );

				if ( is_array( $filter_status ) ) {
					$clean_allowed = array_filter( $filter_status, function ( $s ) { return ! empty( $s ) && 'all' !== $s; } );
					if ( ! empty( $clean_allowed ) ) {
						$current_order_status = is_a( $object, 'WC_Order' ) ? $object->get_status() : '';
						if ( ! in_array( $current_order_status, $clean_allowed, true ) && ! in_array( 'wc-' . $current_order_status, $clean_allowed, true ) ) {
							return false;
						}
					}
				} elseif ( is_string( $filter_status ) && 'all' !== $filter_status && ! empty( $filter_status ) ) {
					$current_order_status = is_a( $object, 'WC_Order' ) ? $object->get_status() : '';
					$clean_filter         = str_replace( 'wc-', '', $filter_status );
					$clean_order          = str_replace( 'wc-', '', $current_order_status );
					if ( $clean_filter !== $clean_order ) {
						return false;
					}
				}
			}

			// 3. POST FILTERS (Post Type / CPT, Category & Status)
			if ( 'post' === $source || 'page' === $source ) {
				// Post Type / CPT filter:
				$p_type_filter   = ! empty( $filters['export_post_type'] ) ? sanitize_key( $filters['export_post_type'] ) : 'all';
				$current_p_type  = isset( $object->post_type ) ? $object->post_type : get_post_type( $item_id );
				$allowed_p_types = function_exists( 'revsheet_resolve_post_types_for_query' ) ? (array) revsheet_resolve_post_types_for_query( $p_type_filter ) : [ 'post' ];
				if ( ! in_array( $current_p_type, $allowed_p_types, true ) ) {
					return false;
				}

				// Category filter for posts:
				$raw_post_cats = ! empty( $filters['export_post_categories'] ) ? $filters['export_post_categories'] : ( ! empty( $filters['post_categories'] ) ? $filters['post_categories'] : ( ! empty( $filters['categories'] ) ? $filters['categories'] : ( ! empty( $filters['export_categories'] ) ? $filters['export_categories'] : [] ) ) );

				if ( ! empty( $raw_post_cats ) ) {
					$allowed_post_cats = array_filter( (array) $raw_post_cats, function ( $c ) {
						return ! empty( $c ) && 'all' !== $c;
					} );

					if ( ! empty( $allowed_post_cats ) ) {
						$post_cat_ids = wp_get_post_categories( $item_id );
						if ( empty( $post_cat_ids ) || is_wp_error( $post_cat_ids ) ) {
							$post_cat_ids = [];
						}

						// Fetch ancestors for hierarchy support (subcategories match parent filter)
						$ancestor_ids = [];
						foreach ( $post_cat_ids as $cid ) {
							$ancs = get_ancestors( $cid, 'category', 'taxonomy' );
							if ( ! empty( $ancs ) ) {
								$ancestor_ids = array_merge( $ancestor_ids, $ancs );
							}
						}
						if ( ! empty( $ancestor_ids ) ) {
							$post_cat_ids = array_unique( array_merge( $post_cat_ids, array_map( 'intval', $ancestor_ids ) ) );
						}

						$post_cat_slugs = wp_get_post_terms( $item_id, 'category', [ 'fields' => 'slugs' ] );
						if ( is_wp_error( $post_cat_slugs ) ) {
							$post_cat_slugs = [];
						}
						$post_cat_names = wp_get_post_terms( $item_id, 'category', [ 'fields' => 'names' ] );
						if ( is_wp_error( $post_cat_names ) ) {
							$post_cat_names = [];
						}

						// Also include ancestor slugs and names
						foreach ( $post_cat_ids as $cid ) {
							$term = get_term( $cid, 'category' );
							if ( $term && ! is_wp_error( $term ) ) {
								if ( ! empty( $term->slug ) ) {
									$post_cat_slugs[] = $term->slug;
								}
								if ( ! empty( $term->name ) ) {
									$post_cat_names[] = $term->name;
								}
							}
						}
						$post_cat_slugs = array_values( array_unique( $post_cat_slugs ) );
						$post_cat_names = array_values( array_unique( $post_cat_names ) );

						$slugs_lower = array_map( 'strtolower', $post_cat_slugs );
						$names_lower = array_map( 'strtolower', $post_cat_names );

						$has_matching_post_cat = false;
						foreach ( $allowed_post_cats as $allowed ) {
							$allowed_str  = strtolower( trim( (string) $allowed ) );
							$allowed_slug = sanitize_title( $allowed );
							$allowed_id   = is_numeric( $allowed ) ? intval( $allowed ) : 0;

							if (
								( $allowed_id && in_array( $allowed_id, $post_cat_ids, true ) ) ||
								in_array( $allowed_str, $slugs_lower, true ) ||
								in_array( $allowed_slug, $slugs_lower, true ) ||
								in_array( $allowed_str, $names_lower, true )
							) {
								$has_matching_post_cat = true;
								break;
							}
						}

						if ( ! $has_matching_post_cat ) {
							return false;
						}
					}
				}

				// Status filter for posts:
				$p_status_filter = ! empty( $filters['export_post_status_select'] ) ? $filters['export_post_status_select'] : ( ! empty( $filters['export_post_status'] ) ? $filters['export_post_status'] : 'all' );
				if ( 'all' !== $p_status_filter && ! empty( $p_status_filter ) ) {
					$current_p_status = isset( $object->post_status ) ? $object->post_status : get_post_status( $item_id );
					if ( $current_p_status !== $p_status_filter ) {
						return false;
					}
				}
			}

			return true;
		}

		/**
		 * Synchronizes a single entity to a specific Google Sheet task.
		 *
		 * 1. Fetches first/ID column data from the Google Sheet.
		 * 2. Formats array with revsheet_format_index_number() using array_flip.
		 * 3. Finds 1-based index row position via revsheet_get_index_number_option().
		 * 4. Extracts entity row values using native WordPress getters via Column schema.
		 * 5. Updates targeted single row in Google Sheets (or appends if not present).
		 *
		 * @param string $source  Source type ('order', 'product', 'post', 'user').
		 * @param int    $item_id Item ID.
		 * @param object $object  WordPress / WooCommerce entity object.
		 * @param array  $task    Task configuration.
		 * @return bool
		 */
		public function sync_item_to_task( $source, $item_id, $object, $task ) {
			try {
				// Strict guard: ONLY allow syncing to Google Sheets if direction is strictly 'two_way' or 'wp_to_sheet'
				$direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
				if ( ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
					return false;
				}
				$spreadsheet_id = $task['spreadsheet_id'];
				$tab_name       = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Sheet1';
				$credential_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : null;

				$is_split_by_cat = ( 'product' === $source ) && ! empty( $task['filters']['split_by_category'] ) && in_array( $task['filters']['split_by_category'], [ 'yes', '1', true ], true );

				if ( $is_split_by_cat ) {
					// B2B Wholesale Realtime Product Sync: Respect task filter & selected split category tabs
					$task_filters     = ! empty( $task['filters'] ) && is_array( $task['filters'] ) ? $task['filters'] : [];
					$split_cat_filter = function_exists( 'revsheet_resolve_split_category_filter' )
						? revsheet_resolve_split_category_filter( $task_filters )
						: [];

					$cat_tabs = function_exists( 'revsheet_get_product_split_tab_names' )
						? revsheet_get_product_split_tab_names( $object, $split_cat_filter )
						: [];

					$default_headers = [];
					if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
						foreach ( $task['mapping'] as $m ) {
							if ( ! empty( $m['header'] ) ) {
								$default_headers[] = $m['header'];
							} elseif ( ! empty( $m['label'] ) ) {
								$default_headers[] = $m['label'];
							}
						}
					}
					if ( empty( $default_headers ) ) {
						$default_headers = Column::get_column_names( 'product' );
					}

					// Determine expected ID column letter from task mapping
					$expected_id_col = 'A';
					if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
						foreach ( array_values( $task['mapping'] ) as $col_idx => $m ) {
							$m_key = strtolower( trim( (string) ( $m['key'] ?? '' ) ) );
							$m_hdr = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) ( $m['header'] ?? ( $m['label'] ?? '' ) ) ) ) );
							if ( in_array( $m_key, [ 'product_id', 'id', 'sku' ], true ) || in_array( $m_hdr, [ 'product_id', 'id', 'sku' ], true ) ) {
								$expected_id_col = Sheet::get_column_letter( $col_idx + 1 );
								break;
							}
						}
					}

					$target_tabs  = array_unique( array_merge( [ $tab_name ], $cat_tabs ) );
					$master_sheet = new Sheet( $spreadsheet_id, $tab_name, $credential_id );
					$master_sheet->setSource( 'product' );

					// 1. Check persistent Header & Row Index cache first (0 GET calls on cache hit!)
					$batch_updates = [];
					$missed_tabs   = [];
					$append_tabs   = [];
					$any_success   = false;

					foreach ( $target_tabs as $cat_tab ) {
						$cached_hdrs = $master_sheet->get_cached_headers( $cat_tab );
						$cached_row  = $master_sheet->get_cached_row_index( $item_id, $cat_tab );
						if ( ! empty( $cached_hdrs ) && $cached_row ) {
							$row_data        = Column::extract_product_row_data( $object, $cached_hdrs );
							$tab_quoted      = "'" . str_replace( "'", "''", $cat_tab ) . "'";
							$batch_updates[] = [
								'range'  => $tab_quoted . '!' . $cached_row . ':' . $cached_row,
								'values' => [ $row_data ],
							];
						} else {
							$missed_tabs[] = $cat_tab;
						}
					}

					// 2. Only fetch tabs that missed cache in ONE single values:batchGet call
					if ( ! empty( $missed_tabs ) ) {
						$tabs_batch_data = $master_sheet->batch_get_tabs_headers_and_id_columns( $missed_tabs, $expected_id_col );
						foreach ( $missed_tabs as $cat_tab ) {
							$tab_data     = $tabs_batch_data[ $cat_tab ] ?? [];
							$live_headers = $tab_data['headers'] ?? [];
							$sheets_info  = $tab_data['id_values'] ?? [];

							if ( empty( $live_headers ) ) {
								$append_tabs[] = $cat_tab;
								continue;
							}

							$row_data    = Column::extract_product_row_data( $object, $live_headers );
							$sheet_index = revsheet_format_index_number( $sheets_info );
							$row_number  = revsheet_get_index_number_option( $item_id, $sheet_index );

							if ( $row_number ) {
								$tab_quoted      = "'" . str_replace( "'", "''", $cat_tab ) . "'";
								$batch_updates[] = [
									'range'  => $tab_quoted . '!' . $row_number . ':' . $row_number,
									'values' => [ $row_data ],
								];
							} else {
								$append_tabs[] = [
									'tab'      => $cat_tab,
									'headers'  => $live_headers,
									'row_data' => $row_data,
									'is_new'   => false,
								];
							}
						}
					}

					// 3. Single values:batchUpdate call for ALL existing rows across ALL category tabs at once
					if ( ! empty( $batch_updates ) ) {
						if ( $master_sheet->batch_update_ranges( $batch_updates ) ) {
							$any_success = true;
						}
					}

					// 4. Only create/append for tabs where the product or tab did not exist yet
					foreach ( $append_tabs as $app_item ) {
						$cat_tab_name = is_array( $app_item ) ? $app_item['tab'] : $app_item;
						$cat_sheet    = new Sheet( $spreadsheet_id, $cat_tab_name, $credential_id );
						$cat_sheet->setSource( 'product' );

						if ( is_string( $app_item ) ) {
							$cat_sheet->check_or_create_tab( $cat_tab_name );
							$cat_sheet->sync_sheet_headers( $default_headers, false, 'product' );
							$row_data = Column::extract_product_row_data( $object, $default_headers );
						} else {
							$row_data = $app_item['row_data'];
						}

						if ( $cat_sheet->append_new_row( $row_data, method_exists( $object, 'get_type' ) ? $object->get_type() : 'simple' ) ) {
							$cat_sheet->invalidate_sheet_cache( $cat_tab_name );
							$any_success = true;
						}
					}

					if ( $any_success ) {
						$this->update_task_stats( $task['id'] );
						revsheet_log_sync( $task['id'], 'update', 'wp_to_sheet', 'success', 1, 'Category tab real-time sync' );
					}
					return $any_success;
				}

				$sheet = new Sheet( $spreadsheet_id, $tab_name, $credential_id );

				// Determine expected ID column letter from task mapping to fetch Headers + ID column in ONE single batchGet call
				$expected_id_col = 'A';
				if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
					$id_keys = [ 'product_id', 'order_id', 'orderid', 'order_number', 'post_id', 'postid', 'user_id', 'userid', 'item_id', 'id', 'sku', 'user_email', 'username', 'user_login' ];
					foreach ( array_values( $task['mapping'] ) as $col_idx => $m ) {
						$m_key = strtolower( trim( (string) ( $m['key'] ?? '' ) ) );
						$m_hdr = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) ( $m['header'] ?? ( $m['label'] ?? '' ) ) ) ) );
						if ( in_array( $m_key, $id_keys, true ) || in_array( $m_hdr, $id_keys, true ) ) {
							$expected_id_col = Sheet::get_column_letter( $col_idx + 1 );
							break;
						}
					}
				}

				// Step 1: Check persistent Header & Row Index cache first (0 GET calls on cache hit!)
				$header_cache_key = "{$spreadsheet_id}_{$tab_name}";
				$cached_hdrs      = $sheet->get_cached_headers();
				$sheet_index      = $sheet->get_cached_row_map();
				$row_number       = false;

				if ( ! empty( $cached_hdrs ) && ! empty( $sheet_index ) ) {
					self::$cached_headers[ $header_cache_key ] = $cached_hdrs;
					$row_number = revsheet_get_index_number_option( $item_id, $sheet_index );
					if ( ! $row_number && 'order' === $source && method_exists( $object, 'get_order_number' ) ) {
						$order_number = $object->get_order_number();
						if ( $order_number ) {
							$row_number = revsheet_get_index_number_option( $order_number, $sheet_index );
						}
					} elseif ( ! $row_number && 'user' === $source && isset( $object->user_login ) ) {
						$row_number = revsheet_get_index_number_option( $object->user_login, $sheet_index );
						if ( ! $row_number && isset( $object->user_email ) ) {
							$row_number = revsheet_get_index_number_option( $object->user_email, $sheet_index );
						}
					}
				}

				// Cache MISS (or item not yet in cached map): fetch Headers + ID column in ONE single batchGet call
				if ( empty( $cached_hdrs ) || ! $row_number ) {
					$batch_result = $sheet->fetch_headers_and_id_column( $expected_id_col );
					$sheets_info  = $batch_result['id_values'] ?? [];

					if ( ! empty( $batch_result['headers'] ) ) {
						self::$cached_headers[ $header_cache_key ] = $batch_result['headers'];
					}

					// Step 2: Format ID index map using array_flip (revsheet_format_index_number pattern)
					$sheet_index = revsheet_format_index_number( $sheets_info );

					// Step 3: Determine 1-based Google Sheet row number
					$row_number = revsheet_get_index_number_option( $item_id, $sheet_index );

					// Order Number or Username fallback resolution if ID not directly matched
					if ( ! $row_number && 'order' === $source && method_exists( $object, 'get_order_number' ) ) {
						$order_number = $object->get_order_number();
						if ( $order_number ) {
							$row_number = revsheet_get_index_number_option( $order_number, $sheet_index );
						}
					} elseif ( ! $row_number && 'user' === $source && isset( $object->user_login ) ) {
						$row_number = revsheet_get_index_number_option( $object->user_login, $sheet_index );
						if ( ! $row_number && isset( $object->user_email ) ) {
							$row_number = revsheet_get_index_number_option( $object->user_email, $sheet_index );
						}
					}
				}

				// Step 4: Determine headers from Google Sheet row 1 (already cached from Step 1 batchGet!)
				$headers = self::$cached_headers[ $header_cache_key ] ?? null;

				if ( empty( $headers ) ) {
					$headers = $sheet->fetch_sheet_header();
					if ( empty( $headers ) ) {
						if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
							$headers = array_column( $task['mapping'], 'label' );
						}
						if ( empty( $headers ) ) {
							$headers = Column::get_column_names( $source );
						}
					}
					if ( ! empty( $headers ) ) {
						self::$cached_headers[ $header_cache_key ] = $headers;
					}
				}

				// Step 5: Extract updated single row data using WordPress/WooCommerce native functions
				$row_data = [];
				if ( 'order' === $source ) {
					$row_data = Column::extract_order_row_data( $object, $headers );
				} elseif ( 'product' === $source ) {
					$row_data = Column::extract_product_row_data( $object, $headers );
				} elseif ( 'user' === $source ) {
					$row_data = Column::extract_user_row_data( $object, $headers );
				} else {
					$row_data = Column::extract_post_row_data( $object, $headers );
				}

				if ( empty( $row_data ) || ! is_array( $row_data ) ) {
					return false;
				}

				// Step 6: Targeted Single Row Update
				if ( $row_number ) {
					$updated = $sheet->update_single_row_values( $row_number, [ $row_data ] );
					if ( ! $updated ) {
						// Retry once
						$updated = $sheet->update_single_row_values( $row_number, [ $row_data ] );
					}

					if ( $updated ) {
						$this->update_task_stats( $task['id'] );
						revsheet_log_sync(
							$task['id'],
							'update',
							'wp_to_sheet',
							'success',
							1,
							/* translators: 1: row number, 2: source type name, 3: item ID, 4: sheet tab name */
							sprintf( __( 'Real-time single row #%1$d updated for %2$s ID %3$s in sheet tab "%4$s"', 'revboost-store-data-sync' ), $row_number, ucfirst( $source ), $item_id, $tab_name )
						);
						return true;
					} else {
						$last_err = $sheet->get_last_error() ?: __( 'Unknown API error', 'revboost-store-data-sync' );
						revsheet_log_sync(
							$task['id'],
							'update',
							'wp_to_sheet',
							'error',
							0,
							/* translators: 1: row number, 2: source type name, 3: item ID, 4: error message */
							sprintf( __( 'Failed to update row #%1$d for %2$s ID %3$s: %4$s', 'revboost-store-data-sync' ), $row_number, ucfirst( $source ), $item_id, $last_err )
						);
						return false;
					}
				} else {
					// If row was not found in the sheet, append it
					$appended = $sheet->append_new_row( $row_data );
					if ( $appended ) {
						$this->update_task_stats( $task['id'] );
						revsheet_log_sync(
							$task['id'],
							'append',
							'wp_to_sheet',
							'success',
							1,
							/* translators: 1: source type name, 2: item ID, 3: sheet tab name */
							sprintf( __( 'Real-time new row appended for %1$s ID %2$s into sheet tab "%3$s"', 'revboost-store-data-sync' ), ucfirst( $source ), $item_id, $tab_name )
						);
						return true;
					}
				}
			} catch ( \Throwable $e ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, Squiz.PHP.DiscouragedFunctions.Discouraged -- Catch-block logging of runtime sync error.
				error_log( 'RevBoost Store Data Sync error syncing single item to sheet: ' . $e->getMessage() );
			}

			return false;
		}

		/**
		 * Deletes a matching item's row from connected Google Sheets when trashed or deleted.
		 *
		 * @param string $source  Source entity type ('order', 'product', 'post', 'user').
		 * @param int    $item_id Entity identifier.
		 * @return bool
		 */
		public function delete_entity_from_sheets( $source, $item_id ) {
			if ( self::is_incoming_sync() ) {
				return false;
			}

			$item_id = intval( $item_id );
			if ( ! $item_id ) {
				return false;
			}

			// Remove from pending sync queue if it was queued
			$req_key = "{$source}_{$item_id}";
			unset( self::$sync_queue[ $req_key ] );

			$all_tasks = revsheet_get_tasks();
			if ( empty( $all_tasks ) || ! is_array( $all_tasks ) ) {
				return false;
			}

			$matching_tasks = [];
			foreach ( $all_tasks as $task ) {
				if ( empty( $task['status'] ) || 'active' !== $task['status'] ) {
					continue;
				}

				$task_source = ! empty( $task['source'] ) ? $task['source'] : 'product';
				if ( $task_source !== $source ) {
					if ( ! ( 'page' === $source && 'post' === $task_source ) ) {
						continue;
					}
				}

				if ( empty( $task['spreadsheet_id'] ) ) {
					continue;
				}

				// ONLY allow deleting row from Google Sheets if direction is strictly 'two_way' or 'wp_to_sheet'
				$direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
				if ( ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
					continue;
				}

				$sync_mode = ! empty( $task['sync_mode'] ) ? $task['sync_mode'] : 'realtime';
				if ( 'manual' === $sync_mode ) {
					continue;
				}

				$matching_tasks[] = $task;
			}

			if ( empty( $matching_tasks ) ) {
				return false;
			}

			foreach ( $matching_tasks as $task ) {
				try {
					$spreadsheet_id = $task['spreadsheet_id'];
					$tab_name       = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Sheet1';
					$credential_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : null;

					$sheet = new Sheet( $spreadsheet_id, $tab_name, $credential_id );

					$sheets_info = $sheet->get_first_columns();
					if ( empty( $sheets_info ) ) {
						$sheets_info = $sheet->get_first_columns();
					}

					$sheet_index = revsheet_format_index_number( $sheets_info );
					$row_number  = revsheet_get_index_number_option( $item_id, $sheet_index );

					if ( $row_number ) {
						$deleted = $sheet->delete_single_row( $row_number );
						if ( $deleted ) {
							revsheet_log_sync(
								$task['id'],
								'delete',
								'wp_to_sheet',
								'success',
								1,
								/* translators: 1: row number, 2: source type name, 3: item ID, 4: sheet tab name */
								sprintf( __( 'Deleted row #%1$d for %2$s ID %3$s in sheet tab "%4$s"', 'revboost-store-data-sync' ), $row_number, ucfirst( $source ), $item_id, $tab_name )
							);
						}
					}
				} catch ( \Throwable $e ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, Squiz.PHP.DiscouragedFunctions.Discouraged -- Catch-block logging of runtime deletion error.
					error_log( 'RevBoost Store Data Sync error deleting item from sheet: ' . $e->getMessage() );
				}
			}

			return true;
		}

		/**
		 * Deletes a single entity row from a specific task's Google Sheet if it exists.
		 * Used when an item was modified in WordPress and no longer matches the task's filter rules.
		 *
		 * @param string $source  Source entity type ('product', 'order', 'post', 'user').
		 * @param int    $item_id Item ID.
		 * @param array  $task    Task configuration.
		 * @return bool True if row was found and deleted, false otherwise.
		 */
		public function delete_entity_from_single_task_sheet( $source, $item_id, $task ) {
			if ( self::is_incoming_sync() ) {
				return false;
			}

			$item_id = intval( $item_id );
			if ( ! $item_id || empty( $task['spreadsheet_id'] ) ) {
				return false;
			}

			// ONLY allow modifying sheets if direction is strictly 'two_way' or 'wp_to_sheet'
			$direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
			if ( ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
				return false;
			}

			$sync_mode = ! empty( $task['sync_mode'] ) ? $task['sync_mode'] : 'realtime';
			if ( 'manual' === $sync_mode ) {
				return false;
			}

			try {
				$spreadsheet_id = $task['spreadsheet_id'];
				$tab_name       = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Sheet1';
				$credential_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : null;

				$sheet = new Sheet( $spreadsheet_id, $tab_name, $credential_id );
				$sheet->setSource( $source );

				$sheets_info = $sheet->get_first_columns();
				if ( empty( $sheets_info ) ) {
					return false;
				}

				$sheet_index = revsheet_format_index_number( $sheets_info );
				$row_number  = revsheet_get_index_number_option( $item_id, $sheet_index );

				if ( $row_number && intval( $row_number ) > 1 ) {
					$deleted = $sheet->delete_single_row( intval( $row_number ) );
					if ( $deleted ) {
						revsheet_log_sync(
							$task['id'],
							'filter_exclusion',
							'wp_to_sheet',
							'success',
							1,
							/* translators: 1: row number, 2: source type name, 3: item ID, 4: sheet tab name */
							sprintf( __( 'Removed row #%1$d for %2$s ID %3$s because item no longer matches task filters in sheet tab "%4$s"', 'revboost-store-data-sync' ), $row_number, ucfirst( $source ), $item_id, $tab_name )
						);
						return true;
					}
				}
			} catch ( \Throwable $e ) {
				// Silently fail if not found or cannot connect
			}

			return false;
		}

		/**
		 * Updates task synced count and last sync timestamp in the custom database table.
		 *
		 * @param string $task_id Task UID.
		 * @return void
		 */
		protected function update_task_stats( $task_id ) {
			global $wpdb;
			$table = esc_sql( $wpdb->prefix . 'revsheet_tasks' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"UPDATE {$table} SET synced_count = synced_count + 1, last_sync = %s WHERE task_uid = %s",
					current_time( 'mysql' ),
					$task_id
				)
			);
		}
	}

	class_alias( '\Revsheet\EventHooks', '\RevBoostSheetSync\EventHooks' );

	// Instantiate event hooks.
	new EventHooks();
}
