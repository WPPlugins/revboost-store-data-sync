<?php
/**
 * Class Rest_Handler
 *
 * Provides REST API endpoints for RevBoost Store Data Sync:
 * - /wp-json/revsheet/v1/update (POST/GET/OPTIONS: Bulk chunk updates from Google Sheets with write-back sync)
 * - /wp-json/revsheet/v1/action (POST/GET/OPTIONS: Action engine for fetch, count, sync, columns, status, cell_edit)
 *
 * Implements high-performance bulk chunk updates (bulk_chunk_update):
 * 1. Updates WordPress/WooCommerce database in bulk for modified items.
 * 2. Uses revsheet_format_index_number() and revsheet_get_index_number_option() to determine sheet row positions.
 * 3. Retrieves fresh, clean, formatted rows using Column schema extractors with native WP getters.
 * 4. Writes updated data back to Google Sheets in bulk via update_multiple_row_values() at start_index.
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );

if ( ! class_exists( '\Revsheet\Rest_Handler' ) ) {

	/**
	 * Class Rest_Handler
	 */
	class Rest_Handler {

		/**
		 * Namespaces for REST routes.
		 *
		 * @var string
		 */
		const REST_NAMESPACE = 'revsheet/v1';

		/**
		 * Count of rows blocked due to missing ID (create requests) during the last bulk update.
		 *
		 * @var int
		 */
		protected $last_blocked_creates_count = 0;

		/**
		 * Constructor.
		 */
		public function __construct() {
			add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		}

		/**
		 * Register REST API routes.
		 * Registers routes under primary namespace 'revsheet/v1' and plugin slug alias 'revboost-store-data-sync/v1'.
		 */
		public function register_routes() {
			$routes = [
				'update' => [
					'methods'             => [ 'GET', 'POST' ],
					'callback'            => [ $this, 'update_api_callback' ],
					'permission_callback' => [ $this, 'permission_callback' ],
				],

				'action' => [
					'methods'             => [ 'GET', 'POST' ],
					'callback'            => [ $this, 'action_api_callback' ],
					'permission_callback' => [ $this, 'permission_callback' ],
				],
			];

			$namespaces = [ self::REST_NAMESPACE, 'revboost-store-data-sync/v1' ];

			foreach ( $namespaces as $namespace ) {
				foreach ( $routes as $route => $args ) {
					register_rest_route( $namespace, '/' . $route, $args );
				}
			}
		}

		/**
		 * Check permissions / token validation.
		 *
		 * @param \WP_REST_Request $request
		 * @return bool
		 */
		public function permission_callback( $request = null ) {
			// Handle OPTIONS requests for CORS preflight
			if ( $request && 'OPTIONS' === $request->get_method() ) {
				return true;
			}

			$token = '';

			// 1. Check custom X-RevSheet-Token header
			if ( $request && $request->get_header( 'x-revsheet-token' ) ) {
				$token = sanitize_text_field( $request->get_header( 'x-revsheet-token' ) );
			} elseif ( isset( $_SERVER['HTTP_X_REVSHEET_TOKEN'] ) ) {
				$token = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REVSHEET_TOKEN'] ) );
			}

			// 2. Check Authorization Bearer header
			if ( empty( $token ) ) {
				$auth = $request ? $request->get_header( 'authorization' ) : '';
				if ( empty( $auth ) && isset( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
					$auth = sanitize_text_field( wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ) );
				}
				if ( empty( $auth ) && isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
					$auth = sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
				}
				if ( ! empty( $auth ) && preg_match( '/Bearer\s+(.*)$/i', $auth, $matches ) ) {
					$token = trim( $matches[1] );
				}
			}

			// 3. Check query parameters or body parameters
			if ( empty( $token ) && $request ) {
				$token = sanitize_text_field( (string) $request->get_param( 'token' ) );
			}
			if ( empty( $token ) && $request ) {
				$token = sanitize_text_field( (string) $request->get_param( 'access_token' ) );
			}
			if ( empty( $token ) && $request ) {
				$token = sanitize_text_field( (string) $request->get_param( 'accessToken' ) );
			}

			// 4. Check parsed JSON body if present
			if ( empty( $token ) && $request && is_callable( [ $request, 'get_json_params' ] ) ) {
				$json_params = $request->get_json_params();
				if ( is_array( $json_params ) ) {
					if ( ! empty( $json_params['token'] ) ) {
						$token = sanitize_text_field( (string) $json_params['token'] );
					} elseif ( ! empty( $json_params['accessToken'] ) ) {
						$token = sanitize_text_field( (string) $json_params['accessToken'] );
					} elseif ( ! empty( $json_params['access_token'] ) ) {
						$token = sanitize_text_field( (string) $json_params['access_token'] );
					}
				}
			}

			// 5. Authenticate via Google Apps Script Secret Webhook Token
			if ( ! empty( $token ) ) {
				$saved_token = function_exists( 'revsheet_get_webhook_token' ) ? revsheet_get_webhook_token() : get_option( 'revsheet_webhook_token', '' );

				if ( ! empty( $saved_token ) && hash_equals( (string) $saved_token, (string) $token ) ) {
					return true;
				}

				// Check legacy or session nonce for backward compatibility
				if ( wp_verify_nonce( $token, 'revsheet_webhook' ) ) {
					return true;
				}
			}

			// 6. Authenticate via Logged-in Administrator Cookie (Requires REST Nonce to prevent CSRF)
			if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
				$nonce = $request ? $request->get_header( 'x_wp_nonce' ) : null;
				if ( ! $nonce && isset( $_SERVER['HTTP_X_WP_NONCE'] ) ) {
					$nonce = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) );
				}
				if ( $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Helper to format standard REST responses.
		 *
		 * @param bool  $success Success status.
		 * @param mixed $data    Data payload.
		 * @param string|null $message Message.
		 * @return \WP_REST_Response
		 */
		public function response( $success = true, $data = null, $message = null ) {
			$res = [
				'success' => (bool) $success,
			];

			if ( null !== $message ) {
				$res['message'] = $message;
			}

			if ( null !== $data ) {
				if ( is_array( $data ) || is_object( $data ) ) {
					$res['data'] = $data;
				} elseif ( empty( $res['message'] ) ) {
					$res['message'] = (string) $data;
				}
			}

			return new \WP_REST_Response( $res, 200 );
		}

		/**
		 * Verify that an incoming Google Sheets REST request corresponds to an allowed active task.
		 * Prevents disabled/unlicensed sheets (beyond the first free task) from syncing while
		 * their configurations remain stored in the database.
		 *
		 * @param string           $mode    Entity/source mode.
		 * @param \WP_REST_Request $request Incoming REST request.
		 * @return true|\WP_REST_Response True when allowed, or error response when blocked.
		 */
		protected function ensure_incoming_task_allowed( $mode, $request ) {
			if ( apply_filters( 'revsheet_check_active_addon', false ) ) {
				return true;
			}

			$tasks          = function_exists( 'revsheet_get_tasks' ) ? revsheet_get_tasks() : [];
			$spreadsheet_id = '';
			if ( $request ) {
				$spreadsheet_id = sanitize_text_field( (string) ( $request->get_param( 'spreadsheet_id' ) ?: $request->get_param( 'spreadsheetId' ) ) );
			}

			foreach ( $tasks as $t ) {
				if ( 'active' !== ( $t['status'] ?? '' ) ) {
					continue;
				}
				if ( ( $t['source'] ?? '' ) !== $mode ) {
					continue;
				}
				if ( '' !== $spreadsheet_id && ( $t['spreadsheet_id'] ?? '' ) !== $spreadsheet_id ) {
					continue;
				}
				return true;
			}

			return new \WP_REST_Response( [
				'success' => false,
				'error'   => 'task_inactive_or_pro_required',
				'revert'  => true,
				'message' => __( 'This Google Sheet sync task is inactive or requires an active Premium license.', 'revboost-store-data-sync' ),
			], 200 );
		}

		/**
		 * Callback for /update endpoint.
		 * Handles batch updates from Google Sheets Apps Script.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function update_api_callback( $request ) {
			// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Extended execution time for incoming batch spreadsheet update.
			@set_time_limit( 120 );
			// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Extended memory limit for incoming batch spreadsheet update.
			@ini_set( 'memory_limit', '256M' );

			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}
			$params = $request->get_params();

			// If cell_edit action was sent to /update endpoint, route directly to handle_cell_edit
			if ( isset( $params['action'] ) && ( 'cell_edit' === $params['action'] || 'webhook' === $params['action'] ) ) {
				return $this->handle_cell_edit( $request );
			}

			// Read payload data: Priority to 'rowData', with backward-compatible fallbacks
			$raw_payload_data = $params['rowData'] ?? ( $params['row_data'] ?? ( $params['rows'] ?? ( $params['items'] ?? ( $params['products'] ?? ( $params['orders'] ?? ( $params['posts'] ?? ( $params['users'] ?? null ) ) ) ) ) ) );

			// Normalize to array of rows (whether array of rows or single row object)
			$items = null;
			if ( is_array( $raw_payload_data ) ) {
				if ( ! empty( $raw_payload_data ) && ! isset( $raw_payload_data[0] ) ) {
					$items = [ $raw_payload_data ];
				} else {
					$items = $raw_payload_data;
				}
			}

			$first_index = isset( $params['firstIndex'] ) ? intval( $params['firstIndex'] ) : ( isset( $params['first_index'] ) ? intval( $params['first_index'] ) : ( isset( $params['start_index'] ) ? intval( $params['start_index'] ) : 2 ) );
			$last_index  = isset( $params['lastIndex'] ) ? intval( $params['lastIndex'] ) : ( isset( $params['last_index'] ) ? intval( $params['last_index'] ) : ( isset( $params['end_index'] ) ? intval( $params['end_index'] ) : $first_index ) );
			$mode        = sanitize_key( $params['mode'] ?? '' );

			if ( empty( $items ) || ! is_array( $items ) ) {
				return $this->response( false, null, __( 'No items specified to update.', 'revboost-store-data-sync' ) );
			}

			// Auto-detect mode if not explicitly passed
			if ( empty( $mode ) ) {
				$first_item = reset( $items );
				if ( isset( $params['orders'] ) || isset( $first_item['order_Id'] ) || isset( $first_item['order_id'] ) || isset( $first_item['order_status'] ) ) {
					$mode = 'order';
				} elseif ( isset( $params['products'] ) || isset( $first_item['regular_price'] ) || isset( $first_item['sale_price'] ) || isset( $first_item['stock_quantity'] ) || isset( $first_item['stock'] ) ) {
					$mode = 'product';
				} elseif ( isset( $params['users'] ) || isset( $first_item['user_login'] ) || isset( $first_item['user_email'] ) || isset( $first_item['role'] ) ) {
					$mode = 'user';
				} elseif ( isset( $params['posts'] ) || isset( $first_item['post_title'] ) || isset( $first_item['post_name'] ) ) {
					$mode = 'post';
				} else {
					$mode = 'product';
				}
			}

			$allowed_check = $this->ensure_incoming_task_allowed( $mode, $request );
			if ( true !== $allowed_check ) {
				return $allowed_check;
			}

			try {
				$this->last_blocked_creates_count = 0;
				// Skip redundant writeback to originating sheet by default to save massive execution time and API quota
				$skip_writeback = ! isset( $params['force_writeback'] ) || ! $params['force_writeback'];
				$result  = $this->bulk_chunk_update( $items, $first_index, $last_index, $mode, $skip_writeback, $request );
				$blocked = $this->last_blocked_creates_count;

				$entity_label = 'order' === $mode
					? __( 'orders', 'revboost-store-data-sync' )
					: ( 'product' === $mode ? __( 'products', 'revboost-store-data-sync' ) : __( 'records', 'revboost-store-data-sync' ) );

				if ( ! $result && $blocked > 0 ) {
					return new \WP_REST_Response( [
						'success'        => false,
						'error'          => 'create_not_allowed',
						'create_request' => true,
						'revert'         => true,
						'message'        => sprintf(
							/* translators: 1: blocked rows count, 2: entity type (products/orders) */
							__( 'Create request blocked (%1$d row(s) without ID): Creating new %2$s from Google Sheets is not allowed. Only existing records can be updated.', 'revboost-store-data-sync' ),
							$blocked,
							$entity_label
						),
					], 200 );
				}

				if ( $blocked > 0 ) {
					return $this->response(
						true,
						$result,
						sprintf(
							/* translators: 1: mode name, 2: blocked rows count, 3: entity type */
							__( 'Existing %1$s items updated. Notice: %2$d create request row(s) without ID were blocked (creating new %3$s from Google Sheets is not allowed).', 'revboost-store-data-sync' ),
							ucfirst( $mode ),
							$blocked,
							$entity_label
						)
					);
				}

				/* translators: %s: mode name */
				return $this->response( true, $result, sprintf( __( 'Bulk chunk update completed successfully for %s items.', 'revboost-store-data-sync' ), ucfirst( $mode ) ) );
			} catch ( \Throwable $e ) {
				return $this->response( false, $e->getMessage() );
			}
		}

		/**
		 * High-Performance Bulk Chunk Update Engine:
		 *
		 * 1. Updates database records for all modified items in WordPress / WooCommerce.
		 * 2. Uses revsheet_format_index_number() on the sheet's ID column to verify row positions.
		 * 3. Retrieves refreshed, formatted row data for all updated items via Column schema extractors.
		 * 4. Updates Google Sheets in bulk at start_index in a single fast call via update_multiple_row_values().
		 *
		 * @param array  $items       Array of modified item data from Google Sheets.
		 * @param int    $start_index Starting 1-based row index in Google Sheet.
		 * @param int    $end_index   Ending 1-based row index in Google Sheet.
		 * @param string           $mode           Entity mode ('order', 'product', 'post', 'user').
		 * @param bool             $skip_writeback Whether to skip Google Sheets API write-back.
		 * @param \WP_REST_Request|null $request   Incoming REST request object.
		 * @return bool
		 */
		public function bulk_chunk_update( $items = [], $start_index = 2, $end_index = 2, $mode = 'order', $skip_writeback = false, $request = null ) {
			if ( empty( $items ) || ! is_array( $items ) ) {
				return false;
			}

			$updated_ids   = [];
			$internal_keys = [ '_row', '_rowNumber', 'index_number', 'revsheet_extra_data_info', 'extra_data_info', 'mode', 'action' ];

			// =========================================================================
			// STEP 1: Process and save all updates into WordPress / WooCommerce
			// =========================================================================
			foreach ( $items as $item_data ) {
				if ( ! is_array( $item_data ) ) {
					continue;
				}

				// Check if row has any user-entered content (ignore completely blank rows)
				$has_user_data = false;
				foreach ( $item_data as $raw_k => $raw_v ) {
					if ( ! in_array( (string) $raw_k, $internal_keys, true ) && '' !== trim( (string) $raw_v ) ) {
						$has_user_data = true;
						break;
					}
				}
				if ( ! $has_user_data ) {
					continue;
				}

				// Normalize item keys so both raw headers ('Parent ID', 'Regular Price')
				// and normalized keys ('parent_id', 'regular_price') are available
				$normalized_item = $item_data;
				foreach ( $item_data as $raw_k => $raw_v ) {
					$norm_k = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], (string) $raw_k ) ) );
					$norm_k = trim( $norm_k, '_' );
					if ( ! empty( $norm_k ) && ! isset( $normalized_item[ $norm_k ] ) ) {
						$normalized_item[ $norm_k ] = $raw_v;
					}
				}
				$item_data = $normalized_item;

				// Resolve ID from various possible fields
				$item_id = null;
				$id_keys = [ 'order_Id', 'order_id', 'id', 'ID', 'product_id', 'post_id', 'user_id', 'Order ID', 'Product ID' ];
				foreach ( $id_keys as $k ) {
					if ( ! empty( $item_data[ $k ] ) ) {
						$item_id = intval( $item_data[ $k ] );
						break;
					}
				}

				// Check nested extra data info if present
				if ( ! $item_id && ! empty( $item_data['revsheet_extra_data_info'] ) ) {
					$extra = json_decode( $item_data['revsheet_extra_data_info'], true );
					if ( ! empty( $extra['order_Id'] ) ) {
						$item_id = intval( $extra['order_Id'] );
					}
				}

				// If ID is missing on a non-empty row, treat it as a Create Request
				if ( ! $item_id ) {
					if ( 'order' !== $mode && 'product' !== $mode ) {
						$created_id = apply_filters( 'revsheet_rest_handle_create_bulk_item', 0, $mode, $item_data );
						if ( intval( $created_id ) > 0 ) {
							$updated_ids[] = intval( $created_id );
							continue;
						}
					}

					$this->last_blocked_creates_count++;
					continue;
				}

				// Apply entity-specific database updates
				if ( 'order' === $mode && function_exists( 'wc_get_order' ) ) {
					$order = wc_get_order( $item_id );
					if ( $order ) {
						$changed = false;

						// Order Status (Free core editable field)
						$new_status = $item_data['order_status'] ?? ( $item_data['status'] ?? null );
						if ( $new_status ) {
							$old_status   = $order->get_status();
							$clean_status = sanitize_text_field( (string) $new_status );
							$clean_status = preg_replace( '/^wc-/', '', $clean_status );
							$order->update_status( $clean_status, __( 'Updated from Google Sheet via SheetSync.', 'revboost-store-data-sync' ) );
							$changed = true;

							if ( function_exists( 'revsheet_record_change_log' ) && $old_status !== $clean_status ) {
								revsheet_record_change_log( [
									'item_id'     => $item_id,
									/* translators: %d: order ID */
									'item_title'  => sprintf( __( 'Order #%d', 'revboost-store-data-sync' ), $item_id ),
									'item_type'   => 'order',
									'field_name'  => 'status',
									'field_label' => __( 'Order Status', 'revboost-store-data-sync' ),
									'old_value'   => $old_status,
									'new_value'   => $clean_status,
									'source'      => 'Google Sheet (Bulk Push)',
								] );
							}
						}

						if ( isset( $item_data['customer_note'] ) || isset( $item_data['note'] ) ) {
							$order->set_customer_note( sanitize_textarea_field( $item_data['customer_note'] ?? $item_data['note'] ) );
							$changed = true;
						}

						// Extra Order Fields & Dynamic Order Meta (handled via filters in Pro)
						$changed = (bool) apply_filters( 'revsheet_rest_bulk_update_order_fields', $changed, $order, $item_data, $item_id, $internal_keys );
						$changed = (bool) apply_filters( 'revsheet_rest_bulk_update_custom_meta', $changed, $item_id, $item_data, 'order', $internal_keys );

						if ( $changed ) {
							$order->save();
						}
						$updated_ids[] = $item_id;
					} else {
						$this->last_blocked_creates_count++;
					}
				} elseif ( 'product' === $mode && function_exists( 'wc_get_product' ) ) {
					$product = wc_get_product( $item_id );
					if ( $product ) {
						$changed = false;

						if ( isset( $item_data['name'] ) || isset( $item_data['product_name'] ) || isset( $item_data['title'] ) ) {
							$n = $item_data['name'] ?? ( $item_data['product_name'] ?? $item_data['title'] );
							$product->set_name( sanitize_text_field( $n ) );
							$changed = true;
						}
						if ( isset( $item_data['sku'] ) ) {
							try {
								$product->set_sku( sanitize_text_field( $item_data['sku'] ) );
								$changed = true;
							} catch ( \WC_Data_Exception $e ) {
								// Skip invalid/duplicate SKU in bulk sync without fatal error
							}
						}
						if ( isset( $item_data['post_status'] ) || isset( $item_data['status'] ) || isset( $item_data['product_status'] ) ) {
							$product->set_status( sanitize_key( $item_data['post_status'] ?? ( $item_data['status'] ?? $item_data['product_status'] ) ) );
							$changed = true;
						}
						if ( isset( $item_data['description'] ) || isset( $item_data['product_description'] ) ) {
							$product->set_description( wp_kses_post( $item_data['description'] ?? $item_data['product_description'] ) );
							$changed = true;
						}
						if ( isset( $item_data['short_description'] ) ) {
							$product->set_short_description( wp_kses_post( $item_data['short_description'] ) );
							$changed = true;
						}
						if ( ! $product->is_type( 'variable' ) && isset( $item_data['regular_price'] ) ) {
							$old_rp = $product->get_regular_price();
							$new_rp = '' === $item_data['regular_price'] ? '' : wc_format_decimal( $item_data['regular_price'] );
							$product->set_regular_price( $new_rp );
							$changed = true;

							if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_rp !== (string) $new_rp ) {
								revsheet_record_change_log( [
									'item_id'     => $item_id,
									'item_title'  => $product->get_name(),
									'item_type'   => 'product',
									'field_name'  => 'regular_price',
									'field_label' => __( 'Regular Price', 'revboost-store-data-sync' ),
									'old_value'   => $old_rp,
									'new_value'   => $new_rp,
									'source'      => 'Google Sheet (Bulk Push)',
								] );
							}
						}
						if ( ! $product->is_type( 'variable' ) && isset( $item_data['sale_price'] ) ) {
							$old_sp = $product->get_sale_price();
							$new_sp = '' === $item_data['sale_price'] ? '' : wc_format_decimal( $item_data['sale_price'] );
							$product->set_sale_price( $new_sp );
							$changed = true;

							if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_sp !== (string) $new_sp ) {
								revsheet_record_change_log( [
									'item_id'     => $item_id,
									'item_title'  => $product->get_name(),
									'item_type'   => 'product',
									'field_name'  => 'sale_price',
									'field_label' => __( 'Sale Price', 'revboost-store-data-sync' ),
									'old_value'   => $old_sp,
									'new_value'   => $new_sp,
									'source'      => 'Google Sheet (Bulk Push)',
								] );
							}
						}
						if ( isset( $item_data['stock'] ) || isset( $item_data['stock_quantity'] ) || isset( $item_data['stock_qty'] ) || isset( $item_data['stock_status'] ) ) {
							$stock_val = $item_data['stock'] ?? ( $item_data['stock_quantity'] ?? ( $item_data['stock_qty'] ?? $item_data['stock_status'] ) );
							$stock_res = self::apply_merged_stock_to_product( $product, $stock_val );
							$changed   = true;

							if ( function_exists( 'revsheet_record_change_log' ) && (string) $stock_res['old'] !== (string) $stock_res['new'] ) {
								revsheet_record_change_log( [
									'item_id'     => $item_id,
									'item_title'  => $product->get_name(),
									'item_type'   => 'product',
									'field_name'  => 'stock',
									'field_label' => __( 'Stock', 'revboost-store-data-sync' ),
									'old_value'   => $stock_res['old'],
									'new_value'   => $stock_res['new'],
									'source'      => 'Google Sheet (Bulk Push)',
								] );
							}
						}

						if ( isset( $item_data['categories'] ) || isset( $item_data['category'] ) || isset( $item_data['product_cat'] ) ) {
							$raw_cats = $item_data['categories'] ?? ( $item_data['category'] ?? $item_data['product_cat'] );
							self::assign_terms( $item_id, $raw_cats, 'product_cat' );
							$changed = true;
						}
						if ( isset( $item_data['tags'] ) || isset( $item_data['tag'] ) || isset( $item_data['product_tag'] ) ) {
							$raw_tags = $item_data['tags'] ?? ( $item_data['tag'] ?? $item_data['product_tag'] );
							self::assign_terms( $item_id, $raw_tags, 'product_tag' );
							$changed = true;
						}
						if ( isset( $item_data['image_url'] ) || isset( $item_data['featured_image'] ) || isset( $item_data['image'] ) ) {
							$raw_img = $item_data['image_url'] ?? ( $item_data['featured_image'] ?? $item_data['image'] );
							if ( '' === trim( (string) $raw_img ) ) {
								delete_post_thumbnail( $item_id );
							} else {
								self::attach_featured_image( $item_id, $raw_img );
							}
							$changed = true;
						}

						// Extra Product Fields & Dynamic Meta/Attributes
						$changed = (bool) apply_filters( 'revsheet_rest_bulk_update_product_fields', $changed, $product, $item_data, $item_id, $internal_keys );
						$changed = (bool) apply_filters( 'revsheet_rest_bulk_update_custom_meta', $changed, $item_id, $item_data, 'product', $internal_keys );

						// Direct Custom Product Meta Handling
						$product_known_keys = [
							'id', 'parent_id', 'product_type', 'type', 'name', 'title', 'sku', 'post_status', 'status',
							'product_status', 'description', 'short_description', 'regular_price', 'sale_price', 'stock',
							'stock_quantity', 'stock_qty', 'stock_status', 'categories', 'category', 'product_cat',
							'tags', 'tag', 'product_tag', 'image_url', 'featured_image', 'image'
						];
						foreach ( $item_data as $mk => $mv ) {
							if ( ! in_array( (string) $mk, $internal_keys, true ) && ! in_array( (string) $mk, $product_known_keys, true ) ) {
								update_post_meta( $item_id, sanitize_key( $mk ), sanitize_text_field( $mv ) );
								if ( method_exists( $product, 'update_meta_data' ) ) {
									$product->update_meta_data( sanitize_key( $mk ), sanitize_text_field( $mv ) );
								}
								$changed = true;
							}
						}

						if ( $changed ) {
							$product->save();
							if ( $product->is_type( 'variation' ) && $product->get_parent_id() && class_exists( '\WC_Product_Variable' ) ) {
								\WC_Product_Variable::sync( $product->get_parent_id() );
							}
						}
						$updated_ids[] = $item_id;
					} else {
						$this->last_blocked_creates_count++;
					}
				} elseif ( 'post' === $mode ) {
					if ( ! get_post( $item_id ) ) {
						$this->last_blocked_creates_count++;
						continue;
					}
					$post_args = [ 'ID' => $item_id ];
					if ( isset( $item_data['post_title'] ) || isset( $item_data['title'] ) ) {
						$post_args['post_title'] = sanitize_text_field( $item_data['post_title'] ?? $item_data['title'] );
					}
					if ( isset( $item_data['post_status'] ) || isset( $item_data['status'] ) ) {
						$post_args['post_status'] = sanitize_key( $item_data['post_status'] ?? $item_data['status'] );
					}
					if ( isset( $item_data['post_excerpt'] ) || isset( $item_data['excerpt'] ) ) {
						$post_args['post_excerpt'] = sanitize_textarea_field( $item_data['post_excerpt'] ?? $item_data['excerpt'] );
					}
					if ( isset( $item_data['post_content'] ) || isset( $item_data['content'] ) ) {
						$post_args['post_content'] = wp_kses_post( $item_data['post_content'] ?? $item_data['content'] );
					}
					if ( count( $post_args ) > 1 ) {
						wp_update_post( $post_args );
					}
					if ( isset( $item_data['tags'] ) || isset( $item_data['tag'] ) ) {
						$raw_tags = $item_data['tags'] ?? $item_data['tag'];
						self::assign_terms( $item_id, $raw_tags, 'post_tag' );
					}
					if ( isset( $item_data['categories'] ) || isset( $item_data['category'] ) ) {
						$raw_cats = $item_data['categories'] ?? $item_data['category'];
						self::assign_terms( $item_id, $raw_cats, 'category' );
					}
					if ( ! empty( $item_data['image_url'] ) || ! empty( $item_data['featured_image'] ) || ! empty( $item_data['image'] ) ) {
						$raw_img = $item_data['image_url'] ?? ( $item_data['featured_image'] ?? $item_data['image'] );
						if ( ! empty( $raw_img ) ) {
							self::attach_featured_image( $item_id, $raw_img );
						}
					}

					// Dynamic Post Meta & ACF Fields
					apply_filters( 'revsheet_rest_bulk_update_custom_meta', false, $item_id, $item_data, 'post', $internal_keys );

					// Direct Custom Post Meta Handling
					$post_known_keys = [
						'post_id', 'id', 'post_title', 'title', 'post_status', 'status', 'post_excerpt', 'excerpt',
						'post_content', 'content', 'tags', 'tag', 'categories', 'category', 'image_url', 'featured_image', 'image'
					];
					foreach ( $item_data as $mk => $mv ) {
						if ( ! in_array( (string) $mk, $internal_keys, true ) && ! in_array( (string) $mk, $post_known_keys, true ) ) {
							update_post_meta( $item_id, sanitize_key( $mk ), sanitize_text_field( $mv ) );
						}
					}

					$updated_ids[] = $item_id;
				} elseif ( 'user' === $mode ) {
					$user = get_user_by( 'id', $item_id );
					if ( ! $user ) {
						$this->last_blocked_creates_count++;
						continue;
					}

					$user_args    = [ 'ID' => $item_id ];
					$user_changed = false;

					// 1. Email update (only if valid and not taken by another user)
					if ( isset( $item_data['user_email'] ) || isset( $item_data['email'] ) ) {
						$new_email = sanitize_email( $item_data['user_email'] ?? $item_data['email'] );
						if ( is_email( $new_email ) ) {
							$existing_user = email_exists( $new_email );
							if ( ( ! $existing_user || (int) $existing_user === (int) $item_id ) && $user->user_email !== $new_email ) {
								$user_args['user_email'] = $new_email;
								$user_changed            = true;
							}
						}
					}

					// 2. Display Name / Full Name update
					if ( isset( $item_data['display_name'] ) || isset( $item_data['full_name'] ) || isset( $item_data['name'] ) ) {
						$new_name = sanitize_text_field( $item_data['display_name'] ?? ( $item_data['full_name'] ?? $item_data['name'] ) );
						if ( '' !== $new_name && $user->display_name !== $new_name ) {
							$user_args['display_name'] = $new_name;
							$user_changed              = true;
						}
					}

					if ( count( $user_args ) > 1 ) {
						wp_update_user( $user_args );
					}

					// 3. First Name & Last Name (Meta)
					if ( isset( $item_data['first_name'] ) ) {
						update_user_meta( $item_id, 'first_name', sanitize_text_field( $item_data['first_name'] ) );
						$user_changed = true;
					}
					if ( isset( $item_data['last_name'] ) ) {
						update_user_meta( $item_id, 'last_name', sanitize_text_field( $item_data['last_name'] ) );
						$user_changed = true;
					}

					// 4. Custom User Meta Fields (handled via filter in Pro)
					$custom_changed = (bool) apply_filters( 'revsheet_rest_bulk_update_custom_meta', false, $item_id, $item_data, 'user', $internal_keys );

					if ( $user_changed || $custom_changed ) {
						$updated_ids[] = $item_id;
					}
				}
			}

			if ( empty( $updated_ids ) ) {
				return false;
			}

			$updated_ids = array_values( array_unique( $updated_ids ) );

			// Dispatch cross-sheet background reflection to OTHER connected sheets (Sheet 2, Sheet 3, etc.)
			$this->dispatch_cross_sheet_sync( $mode, $updated_ids, $request );

			// If skip_writeback is requested (e.g., call originating from Google Apps Script) or filtered, return immediately!
			if ( $skip_writeback || apply_filters( 'revsheet_skip_bulk_writeback', false, $mode ) ) {
				return true;
			}

			// =========================================================================
			// STEP 2: Find active matching task and initialize Sheet client
			// =========================================================================
			$tasks = revsheet_get_tasks();
			$target_task = null;
			foreach ( $tasks as $t ) {
				if ( ! empty( $t['status'] ) && 'active' === $t['status'] && ( $t['source'] ?? '' ) === $mode && ! empty( $t['spreadsheet_id'] ) ) {
					$target_task = $t;
					break;
				}
			}

			if ( ! $target_task ) {
				// Pick any active task if source didn't match directly
				foreach ( $tasks as $t ) {
					if ( ! empty( $t['status'] ) && 'active' === $t['status'] && ! empty( $t['spreadsheet_id'] ) ) {
						$target_task = $t;
						break;
					}
				}
			}

			if ( ! $target_task ) {
				return true; // Database updated, but no active task to write back
			}

			$spreadsheet_id = $target_task['spreadsheet_id'];
			$tab_name       = ! empty( $target_task['tab_name'] ) ? $target_task['tab_name'] : 'Sheet1';
			$credential_id  = ! empty( $target_task['credential_id'] ) ? $target_task['credential_id'] : null;

			// If no Service Account credentials configured or empty spreadsheet ID, return immediately
			$creds = get_option( 'revsheet_google_credentials', [] );
			if ( empty( $credential_id ) || empty( $creds[ $credential_id ] ) || empty( $spreadsheet_id ) ) {
				return true;
			}

			try {
				$sheet = new Sheet( $spreadsheet_id, $tab_name, $credential_id );

				// =========================================================================
				// STEP 3: Verify start index using revsheet_format_index_number()
				// =========================================================================
				$sheets_info = $sheet->get_first_columns();
				if ( empty( $sheets_info ) ) {
					$sheets_info = $sheet->get_first_columns();
				}

				$sheet_index = revsheet_format_index_number( $sheets_info );

				$first_id = $updated_ids[0] ?? null;
				if ( $first_id && ! empty( $sheet_index ) ) {
					$find_index_from_sheet = revsheet_get_index_number_option( $first_id, $sheet_index );
					if ( $find_index_from_sheet ) {
						if ( $find_index_from_sheet !== $start_index ) {
							$prev_val = revsheet_get_previous_value( $sheet_index, $first_id );
							if ( $prev_val ) {
								$start_index = intval( $prev_val ) + 2;
							} else {
								$start_index = $find_index_from_sheet;
							}
						}
					}
				}

				// =========================================================================
				// STEP 4: Retrieve formatted information from WordPress using Column schema
				// =========================================================================
				$headers = $sheet->fetch_sheet_header();
				if ( empty( $headers ) ) {
					if ( ! empty( $target_task['mapping'] ) && is_array( $target_task['mapping'] ) ) {
						$headers = array_column( $target_task['mapping'], 'label' );
					}
					if ( empty( $headers ) ) {
						$headers = Column::get_column_names( $mode );
					}
				}

				$retrieved_rows = [];
				foreach ( $updated_ids as $id ) {
					if ( 'order' === $mode && function_exists( 'wc_get_order' ) ) {
						$obj = wc_get_order( $id );
						if ( $obj ) {
							$retrieved_rows[] = Column::extract_order_row_data( $obj, $headers );
						}
					} elseif ( 'product' === $mode && function_exists( 'wc_get_product' ) ) {
						$obj = wc_get_product( $id );
						if ( $obj ) {
							$retrieved_rows[] = Column::extract_product_row_data( $obj, $headers );
						}
					} elseif ( 'user' === $mode ) {
						$obj = get_user_by( 'id', $id );
						if ( $obj ) {
							$retrieved_rows[] = Column::extract_user_row_data( $obj, $headers );
						}
					} else {
						$obj = get_post( $id );
						if ( $obj ) {
							$retrieved_rows[] = Column::extract_post_row_data( $obj, $headers );
						}
					}
				}

				// =========================================================================
				// STEP 5: Write updated values back to Google Sheet in bulk at start_index
				// =========================================================================
				if ( ! empty( $retrieved_rows ) ) {
					$start_index   = max( 2, intval( $start_index ) );
					$update_values = $sheet->update_multiple_row_values( $retrieved_rows, $start_index );
					if ( ! $update_values ) {
						// Retry once for transient network glitch
						$sheet->update_multiple_row_values( $retrieved_rows, $start_index );
					}

					revsheet_log_sync(
						$target_task['id'],
						'bulk_update',
						'sheet_to_wp',
						'success',
						count( $retrieved_rows ),
						/* translators: 1: number of items, 2: mode name, 3: sheet row index */
						sprintf( __( 'Bulk chunk updated %1$d %2$s items in Sheet at row #%3$d', 'revboost-store-data-sync' ), count( $retrieved_rows ), $mode, $start_index )
					);
				}
			} catch ( \Throwable $sheet_err ) {
				// Don't fail the REST response if write-back had an issue (since DB was updated)
			}

			return true;
		}

		/**
		 * Callback for /action endpoint.
		 * Handles data fetching, counts, sync status, column mappings, plugin status, and realtime cell edits.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function action_api_callback( $request ) {
			$params = $request->get_params();
			$action = strtolower( trim( (string) ( $params['action'] ?? '' ) ) );
			$mode   = sanitize_key( $params['mode'] ?? 'product' );

			// Enforce HTTP POST for all state-changing actions to prevent CSRF via GET
			if ( in_array( $action, [ 'update', 'bulk_push', 'cell_edit', 'webhook', 'create_product', 'create_order', 'create_post', 'create_user' ], true ) && 'POST' !== $request->get_method() ) {
				return $this->response( false, null, __( 'State-changing actions require HTTP POST.', 'revboost-store-data-sync' ) );
			}

			// Dedicated Product Creation from Google Sheets UX Box
			if ( 'create_product' === $action ) {
				$allowed_check = $this->ensure_incoming_task_allowed( 'product', $request );
				return true === $allowed_check ? $this->handle_create_product( $request ) : $allowed_check;
			}

			// Dedicated Order Creation from Google Sheets UX Box
			if ( 'create_order' === $action ) {
				$allowed_check = $this->ensure_incoming_task_allowed( 'order', $request );
				return true === $allowed_check ? $this->handle_create_order( $request ) : $allowed_check;
			}

			// Dedicated Post Creation from Google Sheets UX Box
			if ( 'create_post' === $action ) {
				$allowed_check = $this->ensure_incoming_task_allowed( 'post', $request );
				return true === $allowed_check ? $this->handle_create_post( $request ) : $allowed_check;
			}

			// Dedicated User Creation from Google Sheets UX Box
			if ( 'create_user' === $action ) {
				$allowed_check = $this->ensure_incoming_task_allowed( 'user', $request );
				return true === $allowed_check ? $this->handle_create_user( $request ) : $allowed_check;
			}

			// Validate WooCommerce coupon code for Order UX modal
			if ( 'validate_coupon' === $action ) {
				return $this->handle_validate_coupon( $request );
			}

			// Live search WooCommerce products & variations for Order Line Items UX
			if ( 'search_products' === $action ) {
				return $this->handle_search_products( $request );
			}

			// Redirect update / bulk push to update_api_callback
			if ( 'update' === $action || 'bulk_push' === $action ) {
				return $this->update_api_callback( $request );
			}

			// Single cell edit / webhook from Google Sheets
			if ( 'cell_edit' === $action || 'webhook' === $action ) {
				return $this->handle_cell_edit( $request );
			}

			// Total items count for Google Apps Script pull initiation
			if ( 'count' === $action ) {
				$allowed_check = $this->ensure_incoming_task_allowed( $mode, $request );
				return true === $allowed_check ? $this->handle_count( $mode ) : $allowed_check;
			}

			// Column preferences & schema definitions
			if ( 'columns' === $action || 'get_columns' === $action ) {
				return $this->columns_api_callback( $request );
			}

			// Plugin health / status check
			if ( 'plugin-status' === $action || 'status' === $action || 'health' === $action ) {
				return $this->plugin_status_callback( $request );
			}

			// Sync status check
			if ( 'sync' === $action ) {
				$allowed_check = $this->ensure_incoming_task_allowed( $mode, $request );
				return true === $allowed_check ? $this->action_sync( $request ) : $allowed_check;
			}

			// Default / 'fetch' / 'pull' / 'get': Fetch rows of data for mode
			$allowed_check = $this->ensure_incoming_task_allowed( $mode, $request );
			return true === $allowed_check ? $this->handle_fetch_data( $request, $mode ) : $allowed_check;
		}

		/**
		 * Callback for action sync.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function action_sync( $request ) {
			$params = $request->get_params();
			$mode   = sanitize_key( $params['mode'] ?? 'product' );

			$counts = 0;
			switch ( $mode ) {
				case 'product':
					$counts = function_exists( 'wc_get_products' ) ? (int) ( wp_count_posts( 'product' )->publish ?? 0 ) : 0;
					break;
				case 'order':
					$counts = function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( 'all' ) : 0;
					break;
				case 'user':
					$counts = (int) ( count_users()['total_users'] ?? 0 );
					break;
				case 'post':
					$counts = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
					break;
			}

			/* translators: %s: mode name */
			return $this->response( true, [ 'total' => $counts ], sprintf( __( '%s sync status checked.', 'revboost-store-data-sync' ), ucfirst( $mode ) ) );
		}

		/**
		 * Callback for /columns endpoint.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function columns_api_callback( $request ) {
			$params         = $request->get_params();
			$raw_mode       = sanitize_key( $params['mode'] ?? 'product' );
			$allowed_modes  = [ 'product', 'order', 'user', 'post', 'visitor' ];
			$mode           = in_array( $raw_mode, $allowed_modes, true ) ? $raw_mode : 'product';

			$raw_mapping    = $params['columnMapping'] ?? ( $params['mapping'] ?? null );

			if ( ! empty( $raw_mapping ) && is_array( $raw_mapping ) ) {
				$sanitized_mapping = [];
				foreach ( $raw_mapping as $col_key => $col_val ) {
					$clean_key = sanitize_text_field( (string) $col_key );
					if ( is_array( $col_val ) ) {
						$sanitized_mapping[ $clean_key ] = array_map( 'sanitize_text_field', $col_val );
					} else {
						$sanitized_mapping[ $clean_key ] = sanitize_text_field( (string) $col_val );
					}
				}

				$allowed_options = [
					'product' => 'revsheet_product_columns_preference',
					'order'   => 'revsheet_order_columns_preference',
					'user'    => 'revsheet_user_columns_preference',
					'post'    => 'revsheet_post_columns_preference',
					'visitor' => 'revsheet_visitor_columns_preference',
				];

				$option_name = $allowed_options[ $mode ];
				update_option( $option_name, $sanitized_mapping );

				return $this->response( true, $sanitized_mapping, __( 'Column preferences saved successfully.', 'revboost-store-data-sync' ) );
			}

			$columns = Column::get_column_names( $mode );
			return $this->response( true, [ 'columns' => $columns ] );
		}

		/**
		 * Callback for /plugin-status endpoint.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function plugin_status_callback( $request ) {
			$status_data = [
				'is_active' => true,
				'status'    => 'active',
				'version'   => defined( 'REVSHEET_VERSION' ) ? REVSHEET_VERSION : '1.0.0',
				'message'   => __( 'RevBoost Store Data Sync API is healthy and operational.', 'revboost-store-data-sync' ),
			];
			return $this->response( true, $status_data );
		}

		/**
		 * Backward compatibility alias for handle_cell_edit.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_webhook( $request ) {
			return $this->handle_cell_edit( $request );
		}

		/**
		 * Handle dedicated product creation from Google Sheets UX Box.
		 * Supports Simple, Variable, External, and Grouped products.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_create_product( $request ) {
			if ( ! function_exists( 'wc_get_product' ) || ! class_exists( 'WooCommerce' ) ) {
				return $this->response( false, null, __( 'WooCommerce is not active.', 'revboost-store-data-sync' ) );
			}

			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}

			$params = $request->get_params();
			$data   = isset( $params['product'] ) && is_array( $params['product'] ) ? $params['product'] : $params;

			$title = sanitize_text_field( $data['title'] ?? ( $data['name'] ?? '' ) );
			if ( empty( $title ) ) {
				return $this->response( false, null, __( 'Product title is required.', 'revboost-store-data-sync' ) );
			}

			$product_type = sanitize_key( $data['product_type'] ?? ( $data['type'] ?? 'simple' ) );
			if ( ! in_array( $product_type, [ 'simple', 'variable', 'external', 'grouped' ], true ) ) {
				$product_type = 'simple';
			}

			$status            = sanitize_key( $data['status'] ?? ( $data['post_status'] ?? 'publish' ) );
			$description       = wp_kses_post( $data['description'] ?? ( $data['post_content'] ?? '' ) );
			$short_description = wp_kses_post( $data['short_description'] ?? ( $data['post_excerpt'] ?? '' ) );
			$sku               = sanitize_text_field( $data['sku'] ?? '' );
			$regular_price     = sanitize_text_field( (string) ( $data['regular_price'] ?? '' ) );
			$sale_price        = sanitize_text_field( (string) ( $data['sale_price'] ?? '' ) );
			$manage_stock      = ! empty( $data['manage_stock'] );
			$stock_qty         = isset( $data['stock_quantity'] ) && '' !== $data['stock_quantity'] ? (int) $data['stock_quantity'] : ( isset( $data['stock'] ) && '' !== $data['stock'] ? (int) $data['stock'] : null );
			$stock_status      = sanitize_key( $data['stock_status'] ?? 'instock' );
			$weight            = sanitize_text_field( (string) ( $data['weight'] ?? '' ) );
			$length            = sanitize_text_field( (string) ( $data['length'] ?? '' ) );
			$width             = sanitize_text_field( (string) ( $data['width'] ?? '' ) );
			$height            = sanitize_text_field( (string) ( $data['height'] ?? '' ) );
			$categories        = $data['categories'] ?? ( $data['category'] ?? '' );
			$tags              = $data['tags'] ?? ( $data['tag'] ?? '' );
			$image_url         = esc_url_raw( trim( (string) ( $data['image_url'] ?? ( $data['image'] ?? '' ) ) ) );
			$gallery_urls      = $data['gallery_urls'] ?? ( $data['gallery'] ?? '' );

			// Pre-validate SKUs (parent + variations) before creating anything in WooCommerce
			$seen_skus = [];
			if ( ! empty( $sku ) ) {
				$existing_sku_id = function_exists( 'wc_get_product_id_by_sku' ) ? wc_get_product_id_by_sku( $sku ) : 0;
				if ( $existing_sku_id ) {
					return $this->response(
						false,
						null,
						sprintf(
							/* translators: %s: duplicate SKU */
							__( 'SKU "%s" already exists on another product. Please enter a unique SKU.', 'revboost-store-data-sync' ),
							$sku
						)
					);
				}
				$seen_skus[ strtolower( $sku ) ] = true;
			}

			if ( 'variable' === $product_type && ! empty( $data['variations'] ) && is_array( $data['variations'] ) ) {
				foreach ( $data['variations'] as $v_idx => $var_item ) {
					$var_sku = ! empty( $var_item['sku'] ) ? sanitize_text_field( $var_item['sku'] ) : '';
					if ( empty( $var_sku ) ) {
						continue;
					}
					$var_sku_key = strtolower( $var_sku );
					if ( isset( $seen_skus[ $var_sku_key ] ) ) {
						return $this->response(
							false,
							null,
							sprintf(
								/* translators: 1: duplicate variation SKU, 2: variation row number */
								__( 'Duplicate SKU "%1$s" found on variation #%2$d. Every variation must have a unique SKU.', 'revboost-store-data-sync' ),
								$var_sku,
								$v_idx + 1
							)
						);
					}
					$existing_var_sku_id = function_exists( 'wc_get_product_id_by_sku' ) ? wc_get_product_id_by_sku( $var_sku ) : 0;
					if ( $existing_var_sku_id ) {
						return $this->response(
							false,
							null,
							sprintf(
								/* translators: 1: variation SKU, 2: variation row number */
								__( 'Variation #%2$d SKU "%1$s" already exists in WooCommerce. Please use a unique SKU.', 'revboost-store-data-sync' ),
								$var_sku,
								$v_idx + 1
							)
						);
					}
					$seen_skus[ $var_sku_key ] = true;
				}
			}

			try {
				$product               = null;
				$created_variation_ids = [];

				if ( 'variable' === $product_type ) {
					$product = new \WC_Product_Variable();
				} elseif ( 'external' === $product_type ) {
					$product = new \WC_Product_External();
					if ( ! empty( $data['product_url'] ) ) {
						$product->set_product_url( esc_url_raw( $data['product_url'] ) );
					}
					if ( ! empty( $data['button_text'] ) ) {
						$product->set_button_text( sanitize_text_field( $data['button_text'] ) );
					}
				} elseif ( 'grouped' === $product_type ) {
					$product = new \WC_Product_Grouped();
				} else {
					$product = new \WC_Product_Simple();
				}

				// Core common fields
				$product->set_name( $title );
				$product->set_status( $status );
				$product->set_description( $description );
				$product->set_short_description( $short_description );

				if ( ! empty( $sku ) ) {
					$product->set_sku( $sku );
				}

				if ( '' !== $weight ) $product->set_weight( $weight );
				if ( '' !== $length ) $product->set_length( $length );
				if ( '' !== $width ) $product->set_width( $width );
				if ( '' !== $height ) $product->set_height( $height );

				// Prices & Stock for non-variable products
				if ( 'variable' !== $product_type ) {
					if ( '' !== $regular_price ) {
						$product->set_regular_price( $regular_price );
					}
					if ( '' !== $sale_price ) {
						$product->set_sale_price( $sale_price );
					}

					if ( $manage_stock ) {
						$product->set_manage_stock( true );
						if ( null !== $stock_qty ) {
							$product->set_stock_quantity( $stock_qty );
						}
					} else {
						$product->set_manage_stock( false );
					}
					$product->set_stock_status( $stock_status );
				}

				$product_id = $product->save();
				if ( ! $product_id || is_wp_error( $product_id ) ) {
					return $this->response( false, null, __( 'Failed to save product in WooCommerce.', 'revboost-store-data-sync' ) );
				}

				// If Variable Product: Handle Attributes & Child Variations
				if ( 'variable' === $product_type ) {
					$raw_attributes = $data['attributes'] ?? [];
					$wc_attributes  = [];
					$attr_position  = 0;

					if ( is_array( $raw_attributes ) ) {
						foreach ( $raw_attributes as $attr ) {
							$attr_name = sanitize_text_field( $attr['name'] ?? '' );
							$attr_vals = $attr['values'] ?? [];
							if ( is_string( $attr_vals ) ) {
								$attr_vals = array_map( 'trim', explode( '|', $attr_vals ) );
							}
							$attr_vals = array_filter( array_map( 'sanitize_text_field', (array) $attr_vals ) );
							if ( empty( $attr_name ) || empty( $attr_vals ) ) {
								continue;
							}

							$wc_attr = new \WC_Product_Attribute();
							$wc_attr->set_id( 0 );
							$wc_attr->set_name( $attr_name );
							$wc_attr->set_options( $attr_vals );
							$wc_attr->set_position( $attr_position++ );
							$wc_attr->set_visible( true );
							$wc_attr->set_variation( true );
							$wc_attributes[ sanitize_title( $attr_name ) ] = $wc_attr;
						}
					}

					if ( ! empty( $wc_attributes ) ) {
						$product->set_attributes( $wc_attributes );
						$product->save();
					}

					// Create child variations
					$raw_variations = $data['variations'] ?? [];
					if ( is_array( $raw_variations ) ) {
						foreach ( $raw_variations as $var_item ) {
							$variation = new \WC_Product_Variation();
							$variation->set_parent_id( $product_id );
							$var_status = ! empty( $var_item['status'] ) ? sanitize_key( $var_item['status'] ) : 'publish';
							$variation->set_status( $var_status );

							// Attributes
							$var_attrs       = $var_item['attributes'] ?? [];
							$clean_var_attrs = [];
							if ( is_array( $var_attrs ) ) {
								foreach ( $var_attrs as $ak => $av ) {
									$clean_ak                      = sanitize_title( $ak );
									$clean_var_attrs[ $clean_ak ] = sanitize_text_field( $av );
								}
							}
							$variation->set_attributes( $clean_var_attrs );

							// SKU
							if ( ! empty( $var_item['sku'] ) ) {
								$variation->set_sku( sanitize_text_field( $var_item['sku'] ) );
							}

							// Prices
							$var_reg  = isset( $var_item['regular_price'] ) ? sanitize_text_field( (string) $var_item['regular_price'] ) : '';
							$var_sale = isset( $var_item['sale_price'] ) ? sanitize_text_field( (string) $var_item['sale_price'] ) : '';
							if ( '' !== $var_reg ) {
								$variation->set_regular_price( $var_reg );
							}
							if ( '' !== $var_sale ) {
								$variation->set_sale_price( $var_sale );
							}

							// Stock
							$var_manage = ! empty( $var_item['manage_stock'] );
							if ( $var_manage ) {
								$variation->set_manage_stock( true );
								if ( isset( $var_item['stock_quantity'] ) && '' !== $var_item['stock_quantity'] ) {
									$variation->set_stock_quantity( (int) $var_item['stock_quantity'] );
								}
							} else {
								$variation->set_manage_stock( false );
							}
							$var_stock_status = ! empty( $var_item['stock_status'] ) ? sanitize_key( $var_item['stock_status'] ) : 'instock';
							$variation->set_stock_status( $var_stock_status );

							$var_id = $variation->save();
							if ( $var_id ) {
								$created_variation_ids[] = $var_id;
							}
						}
					}

					if ( class_exists( '\WC_Product_Variable' ) ) {
						\WC_Product_Variable::sync( $product_id );
					}
				}
			} catch ( \WC_Data_Exception $e ) {
				return $this->response( false, null, $e->getMessage() );
			} catch ( \Throwable $e ) {
				return $this->response( false, null, $e->getMessage() );
			}

			// Taxonomies
			if ( ! empty( $categories ) ) {
				self::assign_terms( $product_id, $categories, 'product_cat' );
			}
			if ( ! empty( $tags ) ) {
				self::assign_terms( $product_id, $tags, 'product_tag' );
			}

			// Featured Image
			if ( ! empty( $image_url ) ) {
				self::attach_featured_image( $product_id, $image_url );
			}

			// Gallery Images
			if ( ! empty( $gallery_urls ) ) {
				$gallery_arr = is_array( $gallery_urls ) ? $gallery_urls : array_map( 'trim', explode( ',', $gallery_urls ) );
				$gallery_ids = [];
				foreach ( $gallery_arr as $g_url ) {
					$att_id = self::attach_featured_image( $product_id, $g_url );
					if ( $att_id ) {
						$gallery_ids[] = $att_id;
					}
				}
				if ( ! empty( $gallery_ids ) ) {
					$product_obj = wc_get_product( $product_id );
					if ( $product_obj ) {
						$product_obj->set_gallery_image_ids( $gallery_ids );
						$product_obj->save();
					}
				}
			}

			// Reload fresh product instance to format row for Google Sheets
			$fresh_product = wc_get_product( $product_id );
			$sheet_headers = [];
			if ( ! empty( $params['headers'] ) && is_array( $params['headers'] ) ) {
				$sheet_headers = array_map( 'sanitize_text_field', $params['headers'] );
			} elseif ( class_exists( '\Revsheet\Column' ) ) {
				$sheet_headers = \Revsheet\Column::get_column_names( 'product' );
			}

			$parent_row_data      = [];
			$parent_field_map     = [];
			$variation_rows       = [];
			$variation_field_maps = [];

			if ( class_exists( '\Revsheet\Column' ) && $fresh_product ) {
				$parent_row_data  = \Revsheet\Column::extract_product_row_data( $fresh_product, $sheet_headers );
				$parent_field_map = \Revsheet\Column::get_product_field_map( $fresh_product );

				foreach ( $created_variation_ids as $cv_id ) {
					$cv_prod = wc_get_product( $cv_id );
					if ( $cv_prod ) {
						$variation_rows[]       = \Revsheet\Column::extract_product_row_data( $cv_prod, $sheet_headers );
						$variation_field_maps[] = \Revsheet\Column::get_product_field_map( $cv_prod );
					}
				}
			}

			// Log sync
			if ( function_exists( 'revsheet_log_sync' ) ) {
				revsheet_log_sync(
					0,
					'create_product',
					'sheet_to_wp',
					'success',
					1 + count( $created_variation_ids ),
					/* translators: 1: product title, 2: product ID, 3: product type */
					sprintf( __( 'Product "%1$s" (#%2$d) [%3$s] created from Google Sheets UX.', 'revboost-store-data-sync' ), $title, $product_id, $product_type )
				);
			}

			// Dispatch real-time cross-sheet sync to any OTHER connected Google Sheets
			$this->dispatch_cross_sheet_sync( 'product', [ $product_id ], $request );

			return $this->response( true, [
				'product_id'           => $product_id,
				'product_title'        => $title,
				'product_type'         => $product_type,
				'edit_url'             => admin_url( 'post.php?post=' . $product_id . '&action=edit' ),
				'permalink'            => get_permalink( $product_id ),
				'row_data'             => $parent_row_data,
				'field_map'            => $parent_field_map,
				'variation_rows'       => $variation_rows,
				'variation_field_maps' => $variation_field_maps,
				'variation_count'      => count( $created_variation_ids ),
				/* translators: %s: product title */
			], sprintf( __( 'Product "%s" created successfully in WooCommerce!', 'revboost-store-data-sync' ), $title ) );
		}

		/**
		 * Live search WooCommerce products & variations for Google Sheets Order UX Line Items.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_search_products( $request ) {
			if ( ! function_exists( 'wc_get_product' ) || ! class_exists( 'WooCommerce' ) ) {
				return $this->response( false, [], __( 'WooCommerce is not active.', 'revboost-store-data-sync' ) );
			}

			$query = sanitize_text_field( (string) ( $request->get_param( 'query' ) ?? ( $request->get_param( 'q' ) ?? '' ) ) );
			$query = trim( $query );

			if ( '' === $query ) {
				return $this->response( true, [ 'products' => [] ] );
			}

			global $wpdb;
			$matched_ids = [];

			// 1. Exact ID match if numeric
			if ( is_numeric( $query ) ) {
				$exact_id = intval( $query );
				$p_obj    = wc_get_product( $exact_id );
				if ( $p_obj ) {
					$matched_ids[] = $exact_id;
				}
			}

			// 2. Search by SKU (both simple products and variations)
			$like_sku = '%' . $wpdb->esc_like( $query ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$sku_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT p.ID FROM {$wpdb->posts} p
					 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
					 WHERE p.post_type IN ('product', 'product_variation')
					   AND p.post_status IN ('publish', 'private')
					   AND pm.meta_key = '_sku'
					   AND pm.meta_value LIKE %s
					 LIMIT 15",
					$like_sku
				)
			);
			if ( ! empty( $sku_ids ) ) {
				$matched_ids = array_merge( $matched_ids, array_map( 'intval', $sku_ids ) );
			}

			// 3. Search by Product / Variation Title
			$title_query = new \WP_Query( [
				'post_type'      => [ 'product', 'product_variation' ],
				'post_status'    => [ 'publish', 'private' ],
				's'              => $query,
				'posts_per_page' => 15,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			] );
			if ( ! empty( $title_query->posts ) ) {
				$matched_ids = array_merge( $matched_ids, array_map( 'intval', $title_query->posts ) );
			}

			$matched_ids = array_values( array_unique( array_filter( $matched_ids ) ) );
			$results     = [];
			$added_ids   = [];

			$format_item = static function ( $prod ) {
				$active_price = $prod->get_price();
				if ( '' === $active_price || null === $active_price ) {
					$active_price = $prod->get_regular_price();
				}
				return [
					'id'           => $prod->get_id(),
					'name'         => $prod->get_name(),
					'sku'          => (string) $prod->get_sku(),
					'price'        => '' !== (string) $active_price ? number_format( (float) $active_price, 2, '.', '' ) : '0.00',
					'type'         => $prod->get_type(),
					'stock_status' => $prod->get_stock_status(),
					'stock_qty'    => $prod->managing_stock() ? $prod->get_stock_quantity() : null,
				];
			};

			foreach ( $matched_ids as $pid ) {
				if ( count( $results ) >= 15 ) {
					break;
				}
				$prod = wc_get_product( $pid );
				if ( ! $prod ) {
					continue;
				}

				if ( $prod->is_type( 'variable' ) ) {
					$children = $prod->get_children();
					if ( ! empty( $children ) ) {
						foreach ( $children as $cid ) {
							if ( count( $results ) >= 15 || isset( $added_ids[ $cid ] ) ) {
								continue;
							}
							$child = wc_get_product( $cid );
							if ( $child ) {
								$results[]         = $format_item( $child );
								$added_ids[ $cid ] = true;
							}
						}
						continue;
					}
				}

				if ( ! isset( $added_ids[ $pid ] ) ) {
					$results[]         = $format_item( $prod );
					$added_ids[ $pid ] = true;
				}
			}

			return $this->response( true, [ 'products' => $results ] );
		}

		/**
		 * Validate WooCommerce coupon code for Order UX modal.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_validate_coupon( $request ) {
			if ( ! function_exists( 'wc_get_coupon_id_by_code' ) || ! class_exists( 'WC_Coupon' ) ) {
				return $this->response( false, null, __( 'WooCommerce coupons are not available.', 'revboost-store-data-sync' ) );
			}

			$code = sanitize_text_field( $request->get_param( 'code' ) ?: '' );
			if ( empty( $code ) ) {
				return $this->response( false, null, __( 'Please enter a coupon code.', 'revboost-store-data-sync' ) );
			}

			$coupon_id = wc_get_coupon_id_by_code( $code );
			if ( ! $coupon_id ) {
				/* translators: %s: coupon code */
				return $this->response( false, null, sprintf( __( 'Coupon "%s" does not exist in WooCommerce.', 'revboost-store-data-sync' ), $code ) );
			}

			$coupon = new \WC_Coupon( $coupon_id );
			if ( ! $coupon->is_valid() ) {
				/* translators: %s: coupon code */
				return $this->response( false, null, sprintf( __( 'Coupon "%s" is expired or invalid.', 'revboost-store-data-sync' ), $code ) );
			}

			$discount_type = (string) $coupon->get_discount_type();
			$amount        = (float) $coupon->get_amount();

			return $this->response( true, [
				'code'          => (string) $coupon->get_code(),
				'discount_type' => $discount_type,
				'amount'        => $amount,
				'description'   => (string) $coupon->get_description(),
				/* translators: %s: coupon code */
			], sprintf( __( 'Coupon "%s" verified successfully!', 'revboost-store-data-sync' ), $coupon->get_code() ) );
		}

		/**
		 * Dedicated Handler for Order Creation from Google Sheets UX Box.
		 * Supports customer billing & shipping details, dynamic line items, shipping fees, payment methods, and notes.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_create_order( $request ) {
			if ( ! function_exists( 'wc_create_order' ) || ! class_exists( 'WooCommerce' ) ) {
				return $this->response( false, null, __( 'WooCommerce is not active.', 'revboost-store-data-sync' ) );
			}

			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}

			$params = $request->get_params();
			$data   = isset( $params['order'] ) && is_array( $params['order'] ) ? $params['order'] : $params;

			// Strict Line Items Validation: Never create an empty order
			$raw_items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : [];
			$items     = [];
			foreach ( $raw_items as $item_raw ) {
				$it_name = sanitize_text_field( $item_raw['name'] ?? ( $item_raw['title'] ?? '' ) );
				$it_pid  = isset( $item_raw['product_id'] ) ? absint( $item_raw['product_id'] ) : 0;
				if ( ! empty( $it_name ) || $it_pid > 0 ) {
					$items[] = $item_raw;
				}
			}

			if ( empty( $items ) ) {
				return $this->response( false, null, __( 'Cannot create an empty order: at least one line item is required.', 'revboost-store-data-sync' ) );
			}

			$status         = sanitize_key( $data['status'] ?? 'processing' );
			$valid_statuses = array_keys( wc_get_order_statuses() );
			$clean_status   = str_replace( 'wc-', '', $status );
			if ( ! in_array( 'wc-' . $clean_status, $valid_statuses, true ) && ! in_array( $clean_status, [ 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed' ], true ) ) {
				$clean_status = 'processing';
			}

			$customer_id   = isset( $data['customer_id'] ) ? absint( $data['customer_id'] ) : 0;
			$customer_note = sanitize_textarea_field( $data['customer_note'] ?? '' );
			$admin_note    = sanitize_textarea_field( $data['admin_note'] ?? '' );
			$billing       = isset( $data['billing'] ) && is_array( $data['billing'] ) ? $data['billing'] : [];

			// Request Idempotency Lock: Prevent duplicate order creation within 30 seconds for identical payload
			$order_hash = md5( wp_json_encode( [
				'items'       => $items,
				'customer_id' => $customer_id,
				'email'       => $billing['email'] ?? '',
				'shipping'    => $data['shipping_cost'] ?? 0,
			] ) );
			$lock_key   = 'revsheet_order_lock_' . $order_hash;
			$locked_id  = (int) get_transient( $lock_key );
			if ( $locked_id > 0 && function_exists( 'wc_get_order' ) ) {
				$locked_order = wc_get_order( $locked_id );
				if ( $locked_order ) {
					$sheet_headers = [];
					if ( ! empty( $params['headers'] ) && is_array( $params['headers'] ) ) {
						$sheet_headers = array_map( 'sanitize_text_field', $params['headers'] );
					} elseif ( class_exists( '\Revsheet\Column' ) ) {
						$sheet_headers = \Revsheet\Column::get_column_names( 'order' );
					}
					$row_data  = class_exists( '\Revsheet\Column' ) ? \Revsheet\Column::extract_order_row_data( $locked_order, $sheet_headers ) : [];
					$field_map = class_exists( '\Revsheet\Column' ) ? \Revsheet\Column::get_order_field_map( $locked_order ) : [];

					return $this->response( true, [
						'order_id'            => $locked_id,
						'order_number'        => (string) ( $locked_order->get_order_number() ?: $locked_id ),
						'status'              => $locked_order->get_status(),
						'order_total'         => (string) $locked_order->get_total(),
						'discount_total'      => (string) $locked_order->get_discount_total(),
						'currency'            => $locked_order->get_currency(),
						'item_count'          => $locked_order->get_item_count(),
						'customer_name'       => trim( $locked_order->get_formatted_billing_full_name() ),
						'edit_url'            => admin_url( 'post.php?post=' . $locked_id . '&action=edit' ),
						'row_data'            => $row_data,
						'field_map'           => $field_map,
						'duplicate_prevented' => true,
						/* translators: %d: order ID */
					], sprintf( __( 'Order #%d was already created successfully.', 'revboost-store-data-sync' ), $locked_id ) );
				}
			}

			// Initialize WooCommerce order
			$order = wc_create_order( [
				'status'        => $clean_status,
				'customer_id'   => $customer_id,
				'customer_note' => $customer_note,
			] );

			if ( is_wp_error( $order ) || ! $order ) {
				return $this->response( false, null, __( 'Failed to create WooCommerce order.', 'revboost-store-data-sync' ) );
			}

			$order_id = $order->get_id();

			// Billing Address
			$billing = isset( $data['billing'] ) && is_array( $data['billing'] ) ? $data['billing'] : [];
			$order->set_address( [
				'first_name' => sanitize_text_field( $billing['first_name'] ?? ( $data['billing_first_name'] ?? '' ) ),
				'last_name'  => sanitize_text_field( $billing['last_name'] ?? ( $data['billing_last_name'] ?? '' ) ),
				'company'    => sanitize_text_field( $billing['company'] ?? ( $data['billing_company'] ?? '' ) ),
				'email'      => sanitize_email( $billing['email'] ?? ( $data['billing_email'] ?? '' ) ),
				'phone'      => sanitize_text_field( $billing['phone'] ?? ( $data['billing_phone'] ?? '' ) ),
				'address_1'  => sanitize_text_field( $billing['address_1'] ?? ( $data['billing_address_1'] ?? '' ) ),
				'address_2'  => sanitize_text_field( $billing['address_2'] ?? ( $data['billing_address_2'] ?? '' ) ),
				'city'       => sanitize_text_field( $billing['city'] ?? ( $data['billing_city'] ?? '' ) ),
				'state'      => sanitize_text_field( $billing['state'] ?? ( $data['billing_state'] ?? '' ) ),
				'postcode'   => sanitize_text_field( $billing['postcode'] ?? ( $data['billing_postcode'] ?? '' ) ),
				'country'    => sanitize_text_field( $billing['country'] ?? ( $data['billing_country'] ?? '' ) ),
			], 'billing' );

			// Shipping Address
			$shipping = isset( $data['shipping'] ) && is_array( $data['shipping'] ) ? $data['shipping'] : [];
			$order->set_address( [
				'first_name' => sanitize_text_field( $shipping['first_name'] ?? ( $data['shipping_first_name'] ?? ( $billing['first_name'] ?? '' ) ) ),
				'last_name'  => sanitize_text_field( $shipping['last_name'] ?? ( $data['shipping_last_name'] ?? ( $billing['last_name'] ?? '' ) ) ),
				'company'    => sanitize_text_field( $shipping['company'] ?? ( $data['shipping_company'] ?? ( $billing['company'] ?? '' ) ) ),
				'address_1'  => sanitize_text_field( $shipping['address_1'] ?? ( $data['shipping_address_1'] ?? ( $billing['address_1'] ?? '' ) ) ),
				'address_2'  => sanitize_text_field( $shipping['address_2'] ?? ( $data['shipping_address_2'] ?? ( $billing['address_2'] ?? '' ) ) ),
				'city'       => sanitize_text_field( $shipping['city'] ?? ( $data['shipping_city'] ?? ( $billing['city'] ?? '' ) ) ),
				'state'      => sanitize_text_field( $shipping['state'] ?? ( $data['shipping_state'] ?? ( $billing['state'] ?? '' ) ) ),
				'postcode'   => sanitize_text_field( $shipping['postcode'] ?? ( $data['shipping_postcode'] ?? ( $billing['postcode'] ?? '' ) ) ),
				'country'    => sanitize_text_field( $shipping['country'] ?? ( $data['shipping_country'] ?? ( $billing['country'] ?? '' ) ) ),
			], 'shipping' );

			// Payment Method
			$payment_method = sanitize_text_field( $data['payment_method'] ?? 'cod' );
			$payment_title  = sanitize_text_field( $data['payment_method_title'] ?? '' );
			if ( ! empty( $payment_method ) ) {
				$order->set_payment_method( $payment_method );
				if ( empty( $payment_title ) ) {
					$available_gateways = ( function_exists( 'WC' ) && WC()->payment_gateways ) ? WC()->payment_gateways->get_available_payment_gateways() : [];
					if ( isset( $available_gateways[ $payment_method ] ) ) {
						$payment_title = $available_gateways[ $payment_method ]->get_title();
					} else {
						$payment_title = ucfirst( str_replace( [ '_', '-' ], ' ', $payment_method ) );
					}
				}
				$order->set_payment_method_title( $payment_title );
			}

			// Currency
			if ( ! empty( $data['currency'] ) ) {
				$order->set_currency( sanitize_text_field( $data['currency'] ) );
			}

			// Line Items
			$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : [];
			if ( ! empty( $items ) ) {
				foreach ( $items as $item_raw ) {
					$item_name  = sanitize_text_field( $item_raw['name'] ?? ( $item_raw['title'] ?? '' ) );
					$product_id = isset( $item_raw['product_id'] ) ? absint( $item_raw['product_id'] ) : 0;
					$quantity   = isset( $item_raw['quantity'] ) ? max( 1, (int) $item_raw['quantity'] ) : 1;
					$price      = isset( $item_raw['price'] ) ? (float) $item_raw['price'] : 0.0;
					$total      = isset( $item_raw['total'] ) && '' !== $item_raw['total'] ? (float) $item_raw['total'] : ( $price * $quantity );

					$product = $product_id ? wc_get_product( $product_id ) : null;
					if ( $product ) {
						$args = [
							'subtotal' => $total,
							'total'    => $total,
							'quantity' => $quantity,
						];
						$order->add_product( $product, $quantity, $args );
					} else {
						if ( empty( $item_name ) ) {
							$item_name = __( 'Item', 'revboost-store-data-sync' );
						}
						$line_item = new \WC_Order_Item_Product();
						$line_item->set_name( $item_name );
						if ( $product_id ) {
							$line_item->set_product_id( $product_id );
						}
						$line_item->set_quantity( $quantity );
						$line_item->set_subtotal( $total );
						$line_item->set_total( $total );
						$order->add_item( $line_item );
					}
				}
			}

			// Shipping Item
			$shipping_title = sanitize_text_field( $data['shipping_method_title'] ?? ( $data['shipping_method'] ?? '' ) );
			$shipping_cost  = isset( $data['shipping_cost'] ) ? (float) $data['shipping_cost'] : 0.0;
			if ( ! empty( $shipping_title ) || $shipping_cost > 0 ) {
				$shipping_item = new \WC_Order_Item_Shipping();
				$shipping_item->set_method_title( $shipping_title ?: __( 'Standard Shipping', 'revboost-store-data-sync' ) );
				$shipping_item->set_total( $shipping_cost );
				$order->add_item( $shipping_item );
			}

			// Admin Note
			if ( ! empty( $admin_note ) ) {
				$order->add_order_note( $admin_note, false );
			}

			// Coupon & Flat Discount
			$coupon_code     = sanitize_text_field( $data['coupon_code'] ?? ( $data['coupon'] ?? '' ) );
			$discount_amount = isset( $data['discount_amount'] ) ? (float) $data['discount_amount'] : ( isset( $data['flat_discount'] ) ? (float) $data['flat_discount'] : 0.0 );
			$coupon_applied  = false;

			if ( ! empty( $coupon_code ) && function_exists( 'wc_get_coupon_id_by_code' ) ) {
				$coupon_id = wc_get_coupon_id_by_code( $coupon_code );
				if ( $coupon_id ) {
					$coupon_res = $order->apply_coupon( $coupon_code );
					if ( ! is_wp_error( $coupon_res ) ) {
						$coupon_applied = true;
					}
				}
			}

			if ( $discount_amount > 0 && ! $coupon_applied ) {
				$discount_title = ! empty( $coupon_code )
					/* translators: %s: coupon code */
					? sprintf( __( 'Coupon: %s', 'revboost-store-data-sync' ), strtoupper( $coupon_code ) )
					: __( 'Flat Discount', 'revboost-store-data-sync' );
				$discount_item = new \WC_Order_Item_Fee();
				$discount_item->set_name( $discount_title );
				$discount_item->set_amount( -1 * abs( $discount_amount ) );
				$discount_item->set_total( -1 * abs( $discount_amount ) );
				$order->add_item( $discount_item );
			}

			// Calculate Totals & Save
			$order->calculate_totals();
			$order->save();

			// Set 30-second deduplication lock for this exact order submission
			set_transient( $lock_key, $order_id, 30 );

			// Reload order object for clean data extraction
			$fresh_order = wc_get_order( $order_id );

			// 1. Reduce WooCommerce stock levels for ordered items
			if ( function_exists( 'wc_reduce_stock_levels' ) ) {
				wc_reduce_stock_levels( $order_id );
			}

			// 2. Trigger Post-Sale Background Cron Product Sync to reflect stock/sales in Product Google Sheet
			$sold_product_ids = [];
			$order_items_obj  = $fresh_order ? $fresh_order->get_items() : $order->get_items();
			foreach ( $order_items_obj as $item ) {
				if ( method_exists( $item, 'get_product_id' ) && $item->get_product_id() ) {
					$sold_product_ids[] = intval( $item->get_product_id() );
				}
				if ( method_exists( $item, 'get_variation_id' ) && $item->get_variation_id() ) {
					$sold_product_ids[] = intval( $item->get_variation_id() );
				}
			}
			$sold_product_ids = array_unique( array_filter( $sold_product_ids ) );
			if ( ! empty( $sold_product_ids ) ) {
				if ( function_exists( 'wp_schedule_single_event' ) ) {
					wp_schedule_single_event( time(), 'revsheet_sync_sold_products_cron', [ $sold_product_ids ] );
				}
				// Also dispatch cross-sheet sync if reflection across sheets is active
				if ( function_exists( 'revsheet_dispatch_cross_sheet_sync' ) ) {
					revsheet_dispatch_cross_sheet_sync( 'product', $sold_product_ids );
				}
			}

			// Format row data for Google Sheets
			$sheet_headers = [];
			if ( ! empty( $params['headers'] ) && is_array( $params['headers'] ) ) {
				$sheet_headers = array_map( 'sanitize_text_field', $params['headers'] );
			} elseif ( class_exists( '\Revsheet\Column' ) ) {
				$sheet_headers = \Revsheet\Column::get_column_names( 'order' );
			}

			$row_data  = [];
			$field_map = [];
			if ( class_exists( '\Revsheet\Column' ) && $fresh_order ) {
				$row_data  = \Revsheet\Column::extract_order_row_data( $fresh_order, $sheet_headers );
				$field_map = \Revsheet\Column::get_order_field_map( $fresh_order );
			}

			// Log sync
			if ( function_exists( 'revsheet_log_sync' ) ) {
				revsheet_log_sync(
					0,
					'create_order',
					'sheet_to_wp',
					'success',
					1,
					/* translators: 1: order ID, 2: order status */
					sprintf( __( 'Order #%1$d [%2$s] created from Google Sheets UX.', 'revboost-store-data-sync' ), $order_id, $clean_status )
				);
			}

			$order_discount = method_exists( $fresh_order ?: $order, 'get_discount_total' ) ? (string) ( ( $fresh_order ?: $order )->get_discount_total() ) : '0.00';
			if ( (float) $order_discount <= 0 && $discount_amount > 0 ) {
				$order_discount = (string) $discount_amount;
			}

			// Dispatch real-time cross-sheet sync for this newly created order to other connected Order sheets
			$this->dispatch_cross_sheet_sync( 'order', [ $order_id ], $request );

			return $this->response( true, [
				'order_id'       => $order_id,
				'order_number'   => (string) ( $order->get_order_number() ?: $order_id ),
				'status'         => $order->get_status(),
				'order_total'    => (string) $order->get_total(),
				'discount_total' => $order_discount,
				'coupon_code'    => $coupon_code,
				'currency'       => $order->get_currency(),
				'item_count'     => $order->get_item_count(),
				'customer_name'  => trim( $order->get_formatted_billing_full_name() ),
				'edit_url'       => admin_url( 'post.php?post=' . $order_id . '&action=edit' ),
				'row_data'       => $row_data,
				'field_map'      => $field_map,
				/* translators: %d: order ID */
			], sprintf( __( 'Order #%d created successfully in WooCommerce!', 'revboost-store-data-sync' ), $order_id ) );
		}

		/**
		 * Dedicated Handler for Post/Page Creation from Google Sheets UX Box.
		 * Supports post title, content, excerpt, post status, post type, taxonomies, and featured image.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_create_post( $request ) {
			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}

			$params = $request->get_params();
			$data   = isset( $params['post'] ) && is_array( $params['post'] ) ? $params['post'] : $params;

			$title = sanitize_text_field( $data['title'] ?? ( $data['post_title'] ?? '' ) );
			if ( empty( $title ) ) {
				return $this->response( false, null, __( 'Post title is required.', 'revboost-store-data-sync' ) );
			}

			$post_type = sanitize_key( $data['post_type'] ?? 'post' );
			$allowed_types = get_post_types( [ 'public' => true ] );
			if ( ! isset( $allowed_types[ $post_type ] ) && 'post' !== $post_type && 'page' !== $post_type ) {
				$post_type = 'post';
			}

			$post_status = sanitize_key( $data['post_status'] ?? ( $data['status'] ?? 'publish' ) );
			if ( ! in_array( $post_status, [ 'publish', 'draft', 'pending', 'private', 'future' ], true ) ) {
				$post_status = 'publish';
			}

			$content = isset( $data['content'] ) ? wp_kses_post( $data['content'] ) : ( isset( $data['post_content'] ) ? wp_kses_post( $data['post_content'] ) : '' );
			$excerpt = isset( $data['excerpt'] ) ? sanitize_textarea_field( $data['excerpt'] ) : ( isset( $data['post_excerpt'] ) ? sanitize_textarea_field( $data['post_excerpt'] ) : '' );
			$author_id = isset( $data['author'] ) ? absint( $data['author'] ) : ( isset( $data['post_author'] ) ? absint( $data['post_author'] ) : get_current_user_id() );
			if ( ! $author_id ) {
				$author_id = 1;
			}

			$post_arr = [
				'post_title'   => $title,
				'post_content' => $content,
				'post_excerpt' => $excerpt,
				'post_status'  => $post_status,
				'post_type'    => $post_type,
				'post_author'  => $author_id,
			];

			$slug = sanitize_title( $data['slug'] ?? ( $data['post_name'] ?? '' ) );
			if ( ! empty( $slug ) ) {
				$post_arr['post_name'] = $slug;
			}

			$post_id = wp_insert_post( $post_arr, true );
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				$msg = is_wp_error( $post_id ) ? $post_id->get_error_message() : __( 'Failed to create post.', 'revboost-store-data-sync' );
				return $this->response( false, null, $msg );
			}

			// Taxonomies
			$categories = $data['categories'] ?? ( $data['category'] ?? '' );
			if ( ! empty( $categories ) ) {
				$cat_tax = ( 'post' === $post_type ) ? 'category' : '';
				if ( $cat_tax ) {
					self::assign_terms( $post_id, $categories, $cat_tax );
				}
			}

			$tags = $data['tags'] ?? ( $data['tag'] ?? '' );
			if ( ! empty( $tags ) ) {
				$tag_tax = ( 'post' === $post_type ) ? 'post_tag' : '';
				if ( $tag_tax ) {
					self::assign_terms( $post_id, $tags, $tag_tax );
				}
			}

			// Featured Image
			$image_url = esc_url_raw( $data['image_url'] ?? ( $data['featured_image'] ?? '' ) );
			if ( ! empty( $image_url ) ) {
				self::attach_featured_image( $post_id, $image_url );
			}

			// Reload fresh post object for sheet row extraction
			$fresh_post = get_post( $post_id );
			$sheet_headers = [];
			if ( ! empty( $params['headers'] ) && is_array( $params['headers'] ) ) {
				$sheet_headers = array_map( 'sanitize_text_field', $params['headers'] );
			} elseif ( class_exists( '\Revsheet\Column' ) ) {
				$sheet_headers = \Revsheet\Column::get_column_names( 'post' );
			}

			$row_data  = [];
			$field_map = [];
			if ( class_exists( '\Revsheet\Column' ) && $fresh_post ) {
				$row_data  = \Revsheet\Column::extract_post_row_data( $fresh_post, $sheet_headers );
				$field_map = \Revsheet\Column::get_post_field_map( $fresh_post );
			}

			// Log sync
			if ( function_exists( 'revsheet_log_sync' ) ) {
				revsheet_log_sync(
					0,
					'create_post',
					'sheet_to_wp',
					'success',
					1,
					/* translators: 1: post title, 2: post ID, 3: post type */
					sprintf( __( 'Post "%1$s" (#%2$d) [%3$s] created from Google Sheets UX.', 'revboost-store-data-sync' ), $title, $post_id, $post_type )
				);
			}

			// Dispatch real-time cross-sheet sync to any OTHER connected Google Sheets
			$this->dispatch_cross_sheet_sync( 'post', [ $post_id ], $request );

			return $this->response( true, [
				'post_id'     => $post_id,
				'post_title'  => $title,
				'post_type'   => $post_type,
				'post_status' => $post_status,
				'edit_url'    => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
				'permalink'   => get_permalink( $post_id ),
				'row_data'    => $row_data,
				'field_map'   => $field_map,
				/* translators: %s: post title */
			], sprintf( __( 'Post "%s" created successfully in WordPress!', 'revboost-store-data-sync' ), $title ) );
		}

		/**
		 * Dedicated Handler for User Creation from Google Sheets UX Box.
		 * Supports username, email, password, role, first name, last name, and display name.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_create_user( $request ) {
			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}

			$params = $request->get_params();
			$data   = isset( $params['user'] ) && is_array( $params['user'] ) ? $params['user'] : $params;

			$username = sanitize_user( $data['username'] ?? ( $data['user_login'] ?? '' ) );
			$email    = sanitize_email( $data['email'] ?? ( $data['user_email'] ?? '' ) );

			if ( empty( $username ) ) {
				return $this->response( false, null, __( 'Username is required.', 'revboost-store-data-sync' ) );
			}

			if ( empty( $email ) || ! is_email( $email ) ) {
				return $this->response( false, null, __( 'A valid email address is required.', 'revboost-store-data-sync' ) );
			}

			if ( username_exists( $username ) ) {
				/* translators: %s: username */
				return $this->response( false, null, sprintf( __( 'Username "%s" already exists.', 'revboost-store-data-sync' ), $username ) );
			}

			if ( email_exists( $email ) ) {
				/* translators: %s: email address */
				return $this->response( false, null, sprintf( __( 'Email address "%s" is already registered.', 'revboost-store-data-sync' ), $email ) );
			}

			$password = ! empty( $data['password'] ) ? $data['password'] : wp_generate_password( 12, true );
			$role     = sanitize_key( $data['role'] ?? 'customer' );
			$editable_roles = wp_roles()->get_names();
			if ( ! isset( $editable_roles[ $role ] ) ) {
				$role = function_exists( 'WC' ) ? 'customer' : 'subscriber';
			}

			$first_name   = sanitize_text_field( $data['first_name'] ?? '' );
			$last_name    = sanitize_text_field( $data['last_name'] ?? '' );
			$display_name = sanitize_text_field( $data['display_name'] ?? ( $first_name . ' ' . $last_name ) );
			if ( empty( trim( $display_name ) ) ) {
				$display_name = $username;
			}

			$user_arr = [
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'role'         => $role,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => trim( $display_name ),
				'user_url'     => esc_url_raw( $data['website'] ?? ( $data['user_url'] ?? '' ) ),
				'description'  => sanitize_textarea_field( $data['description'] ?? ( $data['bio'] ?? '' ) ),
			];

			$user_id = wp_insert_user( $user_arr );
			if ( is_wp_error( $user_id ) || ! $user_id ) {
				$msg = is_wp_error( $user_id ) ? $user_id->get_error_message() : __( 'Failed to create user.', 'revboost-store-data-sync' );
				return $this->response( false, null, $msg );
			}

			// Format row data for Google Sheets
			$fresh_user = get_user_by( 'id', $user_id );
			$sheet_headers = [];
			if ( ! empty( $params['headers'] ) && is_array( $params['headers'] ) ) {
				$sheet_headers = array_map( 'sanitize_text_field', $params['headers'] );
			} elseif ( class_exists( '\Revsheet\Column' ) ) {
				$sheet_headers = \Revsheet\Column::get_column_names( 'user' );
			}

			$row_data  = [];
			$field_map = [];
			if ( class_exists( '\Revsheet\Column' ) && $fresh_user ) {
				$row_data  = \Revsheet\Column::extract_user_row_data( $fresh_user, $sheet_headers );
				$field_map = \Revsheet\Column::get_user_field_map( $fresh_user );
			}

			// Log sync
			if ( function_exists( 'revsheet_log_sync' ) ) {
				revsheet_log_sync(
					0,
					'create_user',
					'sheet_to_wp',
					'success',
					1,
					/* translators: 1: username, 2: user ID, 3: user role */
					sprintf( __( 'User "%1$s" (#%2$d) [%3$s] created from Google Sheets UX.', 'revboost-store-data-sync' ), $username, $user_id, $role )
				);
			}

			// Dispatch real-time cross-sheet sync to any OTHER connected Google Sheets
			$this->dispatch_cross_sheet_sync( 'user', [ $user_id ], $request );

			return $this->response( true, [
				'user_id'      => $user_id,
				'username'     => $username,
				'email'        => $email,
				'display_name' => trim( $display_name ),
				'role'         => $role,
				'edit_url'     => admin_url( 'user-edit.php?user_id=' . $user_id ),
				'row_data'     => $row_data,
				'field_map'    => $field_map,
				/* translators: %s: username */
			], sprintf( __( 'User "%s" created successfully in WordPress!', 'revboost-store-data-sync' ), $username ) );
		}

		/**
		 * Handle realtime cell edit from Google Apps Script onEdit.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_cell_edit( $request ) {
			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}
			$mode      = sanitize_key( $request->get_param( 'mode' ) ?: 'product' );
			$action    = sanitize_text_field( $request->get_param( 'action' ) );
			$field     = sanitize_text_field( $request->get_param( 'field' ) );
			$header    = sanitize_text_field( $request->get_param( 'header' ) );
			$new_value = $request->get_param( 'newValue' );
			$row_data  = $request->get_param( 'rowData' );

			// If bulk push action, redirect to update_api_callback
			if ( 'bulk_push' === $action ) {
				return $this->update_api_callback( $request );
			}

			$allowed_check = $this->ensure_incoming_task_allowed( $mode, $request );
			if ( true !== $allowed_check ) {
				return $allowed_check;
			}

			if ( empty( $row_data ) || ! is_array( $row_data ) ) {
				$row_data = $request->get_param( 'item' ) ?: ( $request->get_param( 'row_data' ) ?: ( $request->get_param( 'row' ) ?: [] ) );
				if ( ! is_array( $row_data ) ) {
					$row_data = [];
				}
			}

			// If row_data was passed as a list of rows, extract the targeted row
			if ( ! empty( $row_data ) && isset( $row_data[0] ) && is_array( $row_data[0] ) ) {
				$row_data = $row_data[0];
			}

			// 1. Editability Validation
			$is_editable = Column::is_field_editable( $mode, $field ) && ( empty( $header ) || Column::is_field_editable( $mode, $header ) );

			if ( ! $is_editable ) {
				return new \WP_REST_Response( [
					'success' => false,
					'error'   => 'not_editable',
					'revert'  => true,
					'message' => sprintf(
						/* translators: %s: field or header name */
						__( 'Field "%s" is read-only and cannot be edited from Google Sheets. Changes reverted.', 'revboost-store-data-sync' ),
						! empty( $header ) ? $header : $field
					),
				], 200 );
			}

			// 2. Resolve Canonical Field Key
			$target_field    = sanitize_key( $field );
			$header_to_match = ! empty( $header ) ? $header : $field;
			$clean_header    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], (string) $header_to_match ) ) );
			$clean_header    = trim( $clean_header, '_' );

			$columns = Column::get_columns( $mode );
			foreach ( $columns as $k => $col_def ) {
				$norm_k     = strtolower( trim( (string) $k ) );
				$norm_f     = strtolower( trim( (string) ( $col_def['field'] ?? '' ) ) );
				$norm_label = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], (string) ( $col_def['label'] ?? '' ) ) ) );
				$norm_label = trim( $norm_label, '_' );

				if ( $clean_header === $norm_k || $clean_header === $norm_f || $clean_header === $norm_label || $target_field === $norm_k || $target_field === $norm_f ) {
					$target_field = $norm_f ?: $norm_k;
					break;
				}
			}

			// 2b. Create Request Check: If ID is missing from the sheet row, treat as a Create Request
			$record_id = 0;
			$id_keys   = [ 'Log ID', 'log_id', 'Request ID', 'request_id', 'id', 'ID', 'Product ID', 'product_id', 'order_id', 'order_Id', 'Order ID', 'Order #', 'post_id', 'Post ID', 'user_id', 'User ID' ];
			foreach ( $id_keys as $id_k ) {
				if ( isset( $row_data[ $id_k ] ) && '' !== trim( (string) $row_data[ $id_k ] ) && intval( $row_data[ $id_k ] ) > 0 ) {
					$record_id = intval( $row_data[ $id_k ] );
					break;
				}
			}
			if ( ! $record_id ) {
				foreach ( $id_keys as $id_k ) {
					$param_id = $request->get_param( $id_k );
					if ( null !== $param_id && '' !== trim( (string) $param_id ) && intval( $param_id ) > 0 ) {
						$record_id = intval( $param_id );
						break;
					}
				}
			}

			if ( ! $record_id ) {
				if ( 'order' !== $mode && 'product' !== $mode ) {
					$create_response = apply_filters(
						'revsheet_rest_handle_create_cell_edit',
						null,
						$mode,
						$row_data,
						$target_field,
						$new_value,
						$header,
						$field,
						$request
					);

					if ( $create_response instanceof \WP_REST_Response ) {
						return $create_response;
					}
				}

				$entity_label = 'order' === $mode
					? __( 'orders', 'revboost-store-data-sync' )
					: ( 'product' === $mode ? __( 'products', 'revboost-store-data-sync' ) : __( 'records', 'revboost-store-data-sync' ) );

				return new \WP_REST_Response( [
					'success'        => false,
					'error'          => 'create_not_allowed',
					'create_request' => true,
					'revert'         => true,
					'message'        => sprintf(
						/* translators: %s: entity type (products/orders/records) */
						__( 'Create request blocked: Creating new %s from Google Sheets is not allowed (Missing ID). Only existing items with a valid ID can be updated.', 'revboost-store-data-sync' ),
						$entity_label
					),
				], 200 );
			}

			// 3. Process Single Cell Update in WordPress
			$updated = false;
			$msg     = '';

			switch ( $mode ) {
				case 'product':
					$product_id = $record_id;

					if ( $product_id && function_exists( 'wc_get_product' ) ) {
						$product = wc_get_product( $product_id );
						if ( ! $product ) {
							return new \WP_REST_Response( [
								'success'        => false,
								'error'          => 'create_not_allowed',
								'create_request' => true,
								'revert'         => true,
								'message'        => sprintf(
									/* translators: %d: product ID */
									__( 'Create request blocked: Product #%d does not exist in store. Creating new products from Google Sheets is not allowed.', 'revboost-store-data-sync' ),
									$product_id
								),
							], 200 );
						}
						if ( $product ) {
							if ( $product->is_type( 'variable' ) && in_array( $target_field, [ 'regular_price', 'sale_price' ], true ) ) {
								return new \WP_REST_Response( [
									'success' => false,
									'error'   => 'not_editable',
									'revert'  => true,
									'message' => __( 'Variable parent product prices are calculated from variations and cannot be edited directly. Please edit the variation rows instead.', 'revboost-store-data-sync' ),
								], 200 );
							}

							switch ( $target_field ) {
								case 'name':
								case 'title':
									$old_val = $product->get_name();
									$new_val = sanitize_text_field( $new_value );
									$product->set_name( $new_val );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_val !== $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $old_val,
											'item_type'   => 'product',
											'field_name'  => 'name',
											'field_label' => __( 'Product Name', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;
								case 'regular_price':
									$old_val = $product->get_regular_price();
									$new_val = '' === $new_value ? '' : wc_format_decimal( $new_value );
									$product->set_regular_price( $new_val );
									if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_val !== (string) $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'regular_price',
											'field_label' => __( 'Regular Price', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;
								case 'sale_price':
									$old_val = $product->get_sale_price();
									$new_val = '' === $new_value ? '' : wc_format_decimal( $new_value );
									$product->set_sale_price( $new_val );
									if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_val !== (string) $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'sale_price',
											'field_label' => __( 'Sale Price', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;
								case 'stock':
								case 'stock_quantity':
								case 'stock_qty':
								case 'stock_status':
									$stock_res = self::apply_merged_stock_to_product( $product, $new_value );
									if ( function_exists( 'revsheet_record_change_log' ) && (string) $stock_res['old'] !== (string) $stock_res['new'] ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'stock',
											'field_label' => __( 'Stock', 'revboost-store-data-sync' ),
											'old_value'   => $stock_res['old'],
											'new_value'   => $stock_res['new'],
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;
								case 'categories':
								case 'category':
								case 'product_cat':
								case 'product_categories':
									$old_cats = wp_strip_all_tags( wc_get_product_category_list( $product_id, ', ' ) );
									self::assign_terms( $product_id, $new_value, 'product_cat' );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_cats !== (string) $new_value ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'categories',
											'field_label' => __( 'Product Categories', 'revboost-store-data-sync' ),
											'old_value'   => $old_cats,
											'new_value'   => (string) $new_value,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;

								case 'tags':
								case 'tag':
								case 'product_tag':
								case 'product_tags':
									$old_tags = wp_strip_all_tags( wc_get_product_tag_list( $product_id, ', ' ) );
									self::assign_terms( $product_id, $new_value, 'product_tag' );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_tags !== (string) $new_value ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'tags',
											'field_label' => __( 'Product Tags', 'revboost-store-data-sync' ),
											'old_value'   => $old_tags,
											'new_value'   => (string) $new_value,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;

								case 'image_url':
								case 'featured_image':
								case 'image':
									if ( '' === trim( (string) $new_value ) ) {
										delete_post_thumbnail( $product_id );
									} else {
										self::attach_featured_image( $product_id, $new_value );
									}
									break;

								case 'sku':
									$old_val = $product->get_sku();
									$new_val = sanitize_text_field( $new_value );
									try {
										$product->set_sku( $new_val );
									} catch ( \WC_Data_Exception $e ) {
										return $this->response( false, [ 'revert' => true, 'old_value' => $old_val ], $e->getMessage() );
									}
									if ( function_exists( 'revsheet_record_change_log' ) && $old_val !== $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'sku',
											'field_label' => __( 'SKU', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;

								case 'status':
								case 'post_status':
								case 'product_status':
									$old_val = $product->get_status();
									$new_val = sanitize_key( $new_value );
									$product->set_status( $new_val );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_val !== $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'status',
											'field_label' => __( 'Product Status', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;

								case 'description':
								case 'product_description':
								case 'post_content':
									$old_val = $product->get_description();
									$new_val = wp_kses_post( $new_value );
									$product->set_description( $new_val );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_val !== $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'description',
											'field_label' => __( 'Description', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;

								case 'short_description':
								case 'product_short_description':
								case 'post_excerpt':
									$old_val = $product->get_short_description();
									$new_val = wp_kses_post( $new_value );
									$product->set_short_description( $new_val );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_val !== $new_val ) {
										revsheet_record_change_log( [
											'item_id'     => $product_id,
											'item_title'  => $product->get_name(),
											'item_type'   => 'product',
											'field_name'  => 'short_description',
											'field_label' => __( 'Short Description', 'revboost-store-data-sync' ),
											'old_value'   => $old_val,
											'new_value'   => $new_val,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;

								default:
									$handled = (bool) apply_filters( 'revsheet_rest_cell_edit_product_field', false, $product, $product_id, $target_field, $new_value, $row_data );
									if ( ! $handled ) {
										$handled = (bool) apply_filters( 'revsheet_rest_cell_edit_custom_meta', false, $product_id, $target_field, $new_value, 'product' );
									}
									// Direct Custom Product Meta Handling:
									if ( ! $handled && ! empty( $target_field ) ) {
										$old_meta = get_post_meta( $product_id, $target_field, true );
										update_post_meta( $product_id, $target_field, sanitize_text_field( $new_value ) );
										if ( method_exists( $product, 'update_meta_data' ) ) {
											$product->update_meta_data( $target_field, sanitize_text_field( $new_value ) );
										}
										$handled = true;
										if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_meta !== (string) $new_value ) {
											revsheet_record_change_log( [
												'item_id'     => $product_id,
												'item_title'  => $product->get_name(),
												'item_type'   => 'product',
												'field_name'  => $target_field,
												'field_label' => ucfirst( str_replace( '_', ' ', $target_field ) ),
												'old_value'   => (string) $old_meta,
												'new_value'   => (string) $new_value,
												'source'      => 'Google Sheet (onEdit)',
											] );
										}
									}
									if ( ! $handled ) {
										return new \WP_REST_Response( [
											'success' => false,
											'error'   => 'not_editable',
											'revert'  => true,
											'message' => sprintf(
												/* translators: %s: field or header name */
												__( 'Field "%s" is read-only. Changes reverted.', 'revboost-store-data-sync' ),
												! empty( $header ) ? $header : $field
											),
										], 200 );
									}
									break;
							}
							$product->save();
							if ( $product->is_type( 'variation' ) && $product->get_parent_id() && class_exists( '\WC_Product_Variable' ) ) {
								\WC_Product_Variable::sync( $product->get_parent_id() );
							}
							$updated = true;
							/* translators: 1: product ID, 2: field or header name */
							$msg     = sprintf( __( 'Product #%1$d "%2$s" updated successfully.', 'revboost-store-data-sync' ), $product_id, $header ?: $field );
						}
					}
					break;

				case 'order':
					$order_id = $record_id;

					if ( $order_id && function_exists( 'wc_get_order' ) ) {
						$order = wc_get_order( $order_id );
						if ( ! $order ) {
							return new \WP_REST_Response( [
								'success'        => false,
								'error'          => 'create_not_allowed',
								'create_request' => true,
								'revert'         => true,
								'message'        => sprintf(
									/* translators: %d: order ID */
									__( 'Create request blocked: Order #%d does not exist in store. Creating new orders from Google Sheets is not allowed.', 'revboost-store-data-sync' ),
									$order_id
								),
							], 200 );
						}
						if ( $order ) {
							switch ( $target_field ) {
								case 'status':
								case 'order_status':
									$old_status   = $order->get_status();
									$clean_status = sanitize_text_field( (string) $new_value );
									$clean_status = preg_replace( '/^wc-/', '', $clean_status );
									$order->update_status( $clean_status, __( 'Updated from Google Sheet via SheetSync.', 'revboost-store-data-sync' ) );
									if ( function_exists( 'revsheet_record_change_log' ) && $old_status !== $clean_status ) {
										revsheet_record_change_log( [
											'item_id'     => $order_id,
											/* translators: %d: order ID */
											'item_title'  => sprintf( __( 'Order #%d', 'revboost-store-data-sync' ), $order_id ),
											'item_type'   => 'order',
											'field_name'  => 'status',
											'field_label' => __( 'Order Status', 'revboost-store-data-sync' ),
											'old_value'   => $old_status,
											'new_value'   => $clean_status,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
									break;
								default:
									$handled = (bool) apply_filters( 'revsheet_rest_cell_edit_order_field', false, $order, $order_id, $target_field, $new_value, $row_data );
									if ( ! $handled ) {
										$handled = (bool) apply_filters( 'revsheet_rest_cell_edit_custom_meta', false, $order_id, $target_field, $new_value, 'order' );
									}
									if ( ! $handled ) {
										return new \WP_REST_Response( [
											'success' => false,
											'error'   => 'not_editable',
											'revert'  => true,
											'message' => sprintf(
												/* translators: %s: field or header name */
												__( 'Field "%s" is read-only or requires Pro. Changes reverted.', 'revboost-store-data-sync' ),
												! empty( $header ) ? $header : $field
											),
										], 200 );
									}
									break;
							}
							$updated = true;
							/* translators: 1: order ID, 2: field or header name */
							$msg     = sprintf( __( 'Order #%1$d "%2$s" updated successfully.', 'revboost-store-data-sync' ), $order_id, $header ?: $field );
						}
					}
					break;

				case 'user':
					$user_id = $record_id;
					$user    = get_user_by( 'id', $user_id );
					if ( ! $user ) {
						return new \WP_REST_Response( [
							'success'        => false,
							'error'          => 'user_not_found',
							'create_request' => false,
							'revert'         => true,
							/* translators: %d: user ID */
							'message'        => sprintf( __( 'User #%d does not exist in store. Changes reverted.', 'revboost-store-data-sync' ), $user_id ),
						], 200 );
					}

					// 1. Username cannot be modified from Google Sheets
					if ( in_array( $target_field, [ 'user_login', 'username' ], true ) ) {
						return new \WP_REST_Response( [
							'success' => false,
							'error'   => 'not_editable',
							'revert'  => true,
							'message' => __( 'Username cannot be modified from Google Sheets. Changes reverted.', 'revboost-store-data-sync' ),
						], 200 );
					}

					// 2. Role, Registered Date, and User ID are read-only
					if ( in_array( $target_field, [ 'role', 'user_role', 'userrole', 'registered_date', 'user_registered', 'id', 'user_id', 'orders_count', 'total_spent' ], true ) ) {
						return new \WP_REST_Response( [
							'success' => false,
							'error'   => 'not_editable',
							'revert'  => true,
							'message' => __( 'User role, registration date, and stats are read-only and cannot be edited from Google Sheets. Changes reverted.', 'revboost-store-data-sync' ),
						], 200 );
					}

					// 3. Email update
					if ( in_array( $target_field, [ 'user_email', 'email' ], true ) ) {
						$new_email = sanitize_email( $new_value );
						if ( ! is_email( $new_email ) ) {
							return new \WP_REST_Response( [
								'success' => false,
								'error'   => 'invalid_email',
								'revert'  => true,
								'message' => __( 'Invalid email address provided. Changes reverted.', 'revboost-store-data-sync' ),
							], 200 );
						}
						$existing_user = email_exists( $new_email );
						if ( $existing_user && (int) $existing_user !== (int) $user_id ) {
							return new \WP_REST_Response( [
								'success' => false,
								'error'   => 'email_exists',
								'revert'  => true,
								'message' => __( 'Email address already in use by another user account. Changes reverted.', 'revboost-store-data-sync' ),
							], 200 );
						}

						$old_email  = $user->user_email;
						$update_res = wp_update_user( [
							'ID'         => $user_id,
							'user_email' => $new_email,
						] );

						if ( ! is_wp_error( $update_res ) ) {
							$updated = true;
							$msg     = __( 'User email updated successfully!', 'revboost-store-data-sync' );
							if ( function_exists( 'revsheet_record_change_log' ) && $old_email !== $new_email ) {
								revsheet_record_change_log( [
									'item_id'     => $user_id,
									'item_title'  => $user->display_name,
									'item_type'   => 'user',
									'field_name'  => 'user_email',
									'field_label' => __( 'Email', 'revboost-store-data-sync' ),
									'old_value'   => $old_email,
									'new_value'   => $new_email,
									'source'      => 'Google Sheet (onEdit)',
								] );
							}
						}
						break;
					}

					// 4. Display Name / Full Name update
					if ( in_array( $target_field, [ 'display_name', 'full_name', 'name' ], true ) ) {
						$old_name   = $user->display_name;
						$new_name   = sanitize_text_field( $new_value );
						$update_res = wp_update_user( [
							'ID'           => $user_id,
							'display_name' => $new_name,
						] );

						if ( ! is_wp_error( $update_res ) ) {
							$updated = true;
							$msg     = __( 'User display name updated successfully!', 'revboost-store-data-sync' );
							if ( function_exists( 'revsheet_record_change_log' ) && $old_name !== $new_name ) {
								revsheet_record_change_log( [
									'item_id'     => $user_id,
									'item_title'  => $old_name,
									'item_type'   => 'user',
									'field_name'  => 'display_name',
									'field_label' => __( 'Display Name', 'revboost-store-data-sync' ),
									'old_value'   => $old_name,
									'new_value'   => $new_name,
									'source'      => 'Google Sheet (onEdit)',
								] );
							}
						}
						break;
					}

					// 5. First Name / Last Name (User Meta)
					if ( in_array( $target_field, [ 'first_name', 'last_name', 'nickname' ], true ) ) {
						$old_val = get_user_meta( $user_id, $target_field, true );
						$new_val = sanitize_text_field( $new_value );
						update_user_meta( $user_id, $target_field, $new_val );
						$updated = true;
						/* translators: %s: user field name */
						$msg     = sprintf( __( 'User %s updated successfully!', 'revboost-store-data-sync' ), ucfirst( str_replace( '_', ' ', $target_field ) ) );
						if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_val !== (string) $new_val ) {
							revsheet_record_change_log( [
								'item_id'     => $user_id,
								'item_title'  => $user->display_name,
								'item_type'   => 'user',
								'field_name'  => $target_field,
								'field_label' => ucfirst( str_replace( '_', ' ', $target_field ) ),
								'old_value'   => $old_val,
								'new_value'   => $new_val,
								'source'      => 'Google Sheet (onEdit)',
							] );
						}
						break;
					}

					// 4.5 Phone / Billing Phone update (also refreshes WhatsApp Chat link in Sheet)
					if ( in_array( $target_field, [ 'billing_phone', 'phone', 'user_phone' ], true ) ) {
						$old_phone = (string) get_user_meta( $user_id, 'billing_phone', true );
						$new_phone = sanitize_text_field( (string) $new_value );
						update_user_meta( $user_id, 'billing_phone', $new_phone );
						update_user_meta( $user_id, 'phone', $new_phone );
						$updated = true;
						$msg     = __( 'User phone number updated and WhatsApp link synced!', 'revboost-store-data-sync' );
						if ( function_exists( 'revsheet_record_change_log' ) && $old_phone !== $new_phone ) {
							revsheet_record_change_log( [
								'item_id'     => $user_id,
								'item_title'  => $user->display_name,
								'item_type'   => 'user',
								'field_name'  => 'billing_phone',
								'field_label' => __( 'Phone', 'revboost-store-data-sync' ),
								'old_value'   => $old_phone,
								'new_value'   => $new_phone,
								'source'      => 'Google Sheet (onEdit)',
							] );
						}
						// Refresh user row (including newly generated WhatsApp Chat link) back to connected sheets
						$this->dispatch_cross_sheet_sync( 'user', [ $user_id ], null );
						break;
					}

					// 6. Custom User Meta Fields (Handled via Pro Filter)
					$custom_handled = apply_filters( 'revsheet_rest_cell_edit_custom_meta', false, $user_id, $target_field, $new_value, 'user' );
					if ( $custom_handled ) {
						$updated = true;
						$msg     = __( 'User custom field updated successfully!', 'revboost-store-data-sync' );
						break;
					}

					// Default: field not editable
					return new \WP_REST_Response( [
						'success' => false,
						'error'   => 'not_editable',
						'revert'  => true,
						'message' => sprintf(
							/* translators: %s: field or header name */
							__( 'Field "%s" is read-only or requires Premium to edit from Google Sheets. Changes reverted.', 'revboost-store-data-sync' ),
							! empty( $header ) ? $header : $field
						),
					], 200 );

				case 'post':
					$post_id = $record_id;

					if ( ! get_post( $post_id ) ) {
						return new \WP_REST_Response( [
							'success'        => false,
							'error'          => 'create_not_allowed',
							'create_request' => true,
							'revert'         => true,
							'message'        => sprintf(
								/* translators: %d: post ID */
								__( 'Create request blocked: Post #%d does not exist in store. Creating new posts from Google Sheets is not allowed.', 'revboost-store-data-sync' ),
								$post_id
							),
						], 200 );
					}

					if ( $post_id ) {
						$post_args = [ 'ID' => $post_id ];
						switch ( $target_field ) {
							case 'post_title':
							case 'title':
								$post_args['post_title'] = sanitize_text_field( $new_value );
								break;
							case 'post_status':
							case 'status':
								$post_args['post_status'] = sanitize_key( $new_value );
								break;
							case 'post_excerpt':
							case 'excerpt':
								$post_args['post_excerpt'] = sanitize_textarea_field( $new_value );
								break;
							case 'post_content':
							case 'content':
							case 'description':
							case 'body':
								$post_args['post_content'] = wp_kses_post( $new_value );
								break;
							case 'tags':
							case 'tag':
							case 'post_tag':
							case 'post_tags':
								$old_tags = wp_strip_all_tags( get_the_tag_list( '', ', ', '', $post_id ) );
								self::assign_terms( $post_id, $new_value, 'post_tag' );
								$updated  = true;
								if ( function_exists( 'revsheet_record_change_log' ) && $old_tags !== (string) $new_value ) {
									revsheet_record_change_log( [
										'item_id'     => $post_id,
										'item_title'  => get_the_title( $post_id ),
										'item_type'   => 'post',
										'field_name'  => 'tags',
										'field_label' => __( 'Tags', 'revboost-store-data-sync' ),
										'old_value'   => (string) $old_tags,
										'new_value'   => (string) $new_value,
										'source'      => 'Google Sheet (onEdit)',
									] );
								}
								break;
							case 'categories':
							case 'category':
							case 'post_category':
							case 'post_categories':
								$old_cats = wp_strip_all_tags( get_the_category_list( ', ', '', $post_id ) );
								self::assign_terms( $post_id, $new_value, 'category' );
								$updated  = true;
								if ( function_exists( 'revsheet_record_change_log' ) && $old_cats !== (string) $new_value ) {
									revsheet_record_change_log( [
										'item_id'     => $post_id,
										'item_title'  => get_the_title( $post_id ),
										'item_type'   => 'post',
										'field_name'  => 'categories',
										'field_label' => __( 'Categories', 'revboost-store-data-sync' ),
										'old_value'   => (string) $old_cats,
										'new_value'   => (string) $new_value,
										'source'      => 'Google Sheet (onEdit)',
									] );
								}
								break;
							case 'image_url':
							case 'featured_image':
							case 'image':
								if ( '' === trim( (string) $new_value ) ) {
									delete_post_thumbnail( $post_id );
								} else {
									self::attach_featured_image( $post_id, $new_value );
								}
								$updated = true;
								break;
							default:
								$handled = (bool) apply_filters( 'revsheet_rest_cell_edit_custom_meta', false, $post_id, $target_field, $new_value, 'post' );
								if ( ! $handled && ! empty( $target_field ) ) {
									$old_meta = get_post_meta( $post_id, $target_field, true );
									update_post_meta( $post_id, $target_field, sanitize_text_field( $new_value ) );
									$handled = true;
									$updated = true;
									if ( function_exists( 'revsheet_record_change_log' ) && (string) $old_meta !== (string) $new_value ) {
										revsheet_record_change_log( [
											'item_id'     => $post_id,
											'item_title'  => get_the_title( $post_id ),
											'item_type'   => 'post',
											'field_name'  => $target_field,
											'field_label' => ucfirst( str_replace( '_', ' ', $target_field ) ),
											'old_value'   => (string) $old_meta,
											'new_value'   => (string) $new_value,
											'source'      => 'Google Sheet (onEdit)',
										] );
									}
								}
								if ( ! $handled ) {
									return new \WP_REST_Response( [
										'success' => false,
										'error'   => 'not_editable',
										'revert'  => true,
										'message' => sprintf(
											/* translators: %s: field or header name */
											__( 'Field "%s" is read-only. Changes reverted.', 'revboost-store-data-sync' ),
											! empty( $header ) ? $header : $field
										),
									], 200 );
								}
								$updated = true;
								break;
						}
						if ( count( $post_args ) > 1 ) {
							wp_update_post( $post_args );
							$updated = true;
						}
						if ( $updated ) {
							/* translators: 1: post ID, 2: field or header name */
							$msg = sprintf( __( 'Post #%1$d "%2$s" updated successfully.', 'revboost-store-data-sync' ), $post_id, $header ?: $field );
						}
					}
					break;

				case 'stock_request':
					global $wpdb;
					$sr_table = $wpdb->prefix . 'revsheet_stock_requests';
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$existing_req = $wpdb->get_row(
						$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}revsheet_stock_requests WHERE id = %d LIMIT 1", $record_id ),
						ARRAY_A
					);
					if ( ! empty( $existing_req ) && in_array( $target_field, [ 'status', 'stock_status', 'request_status' ], true ) ) {
						$allowed_statuses = [ 'pending', 'back_in_stock', 'completed' ];
						$new_status       = sanitize_key( (string) $new_value );
						if ( ! in_array( $new_status, $allowed_statuses, true ) ) {
							return new \WP_REST_Response( [
								'success' => false,
								'error'   => 'invalid_status',
								'revert'  => true,
								'message' => __( 'Invalid Stock Request status. Allowed values: pending, back_in_stock, completed.', 'revboost-store-data-sync' ),
							], 200 );
						}

						$old_status = (string) ( $existing_req['status'] ?? '' );
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$wpdb->update(
							$sr_table,
							[
								'status'     => $new_status,
								'updated_at' => current_time( 'mysql' ),
							],
							[ 'id' => $record_id ],
							[ '%s', '%s' ],
							[ '%d' ]
						);

						// If marked completed, remove this Log ID from the product's pending meta
						if ( 'completed' === $new_status ) {
							$meta_targets = array_unique( array_filter( [ intval( $existing_req['variation_id'] ?? 0 ), intval( $existing_req['product_id'] ?? 0 ) ] ) );
							foreach ( $meta_targets as $m_prod_id ) {
								$pending_ids = get_post_meta( $m_prod_id, '_revsheet_pending_stock_request_ids', true );
								if ( is_array( $pending_ids ) && ! empty( $pending_ids ) ) {
									$filtered = array_values( array_diff( array_map( 'intval', $pending_ids ), [ $record_id ] ) );
									if ( empty( $filtered ) ) {
										delete_post_meta( $m_prod_id, '_revsheet_pending_stock_request_ids' );
									} else {
										update_post_meta( $m_prod_id, '_revsheet_pending_stock_request_ids', $filtered );
									}
								}
							}
						}

						if ( function_exists( 'revsheet_record_change_log' ) && $old_status !== $new_status ) {
							revsheet_record_change_log( [
								'item_id'     => $record_id,
								'item_title'  => (string) ( $existing_req['product_title'] ?? ( 'Stock Request #' . $record_id ) ),
								'item_type'   => 'stock_request',
								'field_name'  => 'status',
								'field_label' => __( 'Status', 'revboost-store-data-sync' ),
								'old_value'   => $old_status,
								'new_value'   => $new_status,
								'source'      => 'Google Sheet (onEdit)',
							] );
						}

						$updated = true;
						/* translators: 1: request ID, 2: new status */
						$msg = sprintf( __( 'Stock Request #%1$d status updated to "%2$s".', 'revboost-store-data-sync' ), $record_id, $new_status );
					}
					break;
			}

			if ( $updated ) {
				$this->dispatch_cross_sheet_sync( $mode, [ $record_id ], $request );
				return new \WP_REST_Response( [
					'success' => true,
					'message' => $msg ?: __( 'Updated successfully in WordPress.', 'revboost-store-data-sync' ),
				], 200 );
			}

			return new \WP_REST_Response( [
				'success' => false,
				'message' => __( 'No matching record found to update.', 'revboost-store-data-sync' ),
			], 200 );
		}

		/**
		 * Fetch data rows from WordPress based on mode for Google Apps Script pull action.
		 *
		 * @param \WP_REST_Request $request
		 * @param string           $mode
		 * @return \WP_REST_Response
		 */
		public function handle_fetch_data( $request, $mode = 'product' ) {
			$offset = max( 0, (int) $request->get_param( 'offset' ) );
			$limit  = max( 1, min( 500, (int) ( $request->get_param( 'limit' ) ?: 200 ) ) );

			// Return rows batch
			$headers = Column::get_column_names( $mode );
			$rows    = [];
			$total   = 0;

			switch ( $mode ) {
				case 'product':
					if ( function_exists( 'wc_get_products' ) ) {
						$counts   = wp_count_posts( 'product' );
						$total    = (int) ( $counts->publish ?? 0 );
						$products = wc_get_products( [ 'limit' => $limit, 'offset' => $offset, 'status' => 'publish' ] );
						foreach ( $products as $prod ) {
							$rows[] = Column::extract_product_row_data( $prod, $headers );
						}
					}
					break;

				case 'order':
					if ( function_exists( 'wc_get_orders' ) ) {
						$total  = (int) wc_orders_count( 'all' );
						$orders = wc_get_orders( [ 'limit' => $limit, 'offset' => $offset ] );
						foreach ( $orders as $ord ) {
							$rows[] = Column::extract_order_row_data( $ord, $headers );
						}
					}
					break;

				case 'user':
					$count_users = count_users();
					$total       = (int) ( $count_users['total_users'] ?? 0 );
					$users       = get_users( [ 'number' => $limit, 'offset' => $offset ] );
					foreach ( $users as $u ) {
						$rows[] = Column::extract_user_row_data( $u, $headers );
					}
					break;

				case 'post':
					$counts = wp_count_posts( 'post' );
					$total  = (int) ( $counts->publish ?? 0 );
					$posts  = get_posts( [ 'numberposts' => $limit, 'offset' => $offset, 'post_status' => 'publish' ] );
					foreach ( $posts as $p ) {
						$rows[] = Column::extract_post_row_data( $p, $headers );
					}
					break;
			}

			return new \WP_REST_Response( [
				'success' => true,
				'mode'    => $mode,
				'total'   => $total,
				'count'   => count( $rows ),
				'offset'  => $offset,
				'limit'   => $limit,
				'rows'    => $rows,
				'data'    => [
					'total' => $total,
					'rows'  => $rows,
				],
			], 200 );
		}

		/**
		 * Return total count of items for specified mode.
		 *
		 * @param string $mode
		 * @return \WP_REST_Response
		 */
		public function handle_count( $mode = 'product' ) {
			$total = 0;
			switch ( $mode ) {
				case 'product':
					if ( function_exists( 'wc_get_products' ) ) {
						$counts = wp_count_posts( 'product' );
						$total  = (int) ( $counts->publish ?? 0 );
					}
					break;

				case 'order':
					if ( function_exists( 'wc_orders_count' ) ) {
						$total = (int) wc_orders_count( 'all' );
					}
					break;

				case 'user':
					$count_users = count_users();
					$total       = (int) ( $count_users['total_users'] ?? 0 );
					break;

				case 'post':
					$counts = wp_count_posts( 'post' );
					$total  = (int) ( $counts->publish ?? 0 );
					break;
			}

			return new \WP_REST_Response( [
				'success' => true,
				'mode'    => $mode,
				'total'   => $total,
				'data'    => [
					'total' => $total,
				],
			], 200 );
		}

		/**
		 * Handle fetch data GET request for Google Apps Script pull action.
		 *
		 * @param \WP_REST_Request $request
		 * @return \WP_REST_Response
		 */
		public function handle_fetch( $request ) {
			$mode   = sanitize_key( $request->get_param( 'mode' ) ?: 'product' );
			$action = sanitize_text_field( $request->get_param( 'action' ) );

			if ( 'count' === $action ) {
				return $this->handle_count( $mode );
			}

			return $this->handle_fetch_data( $request, $mode );
		}

		/**
		 * Apply merged Stock value (numeric quantity or status string) to a WC_Product.
		 *
		 * @param \WC_Product $product       WooCommerce Product instance.
		 * @param mixed       $raw_stock_val Raw value from Google Sheet cell.
		 * @return array{old: string, new: string}
		 */
		public static function apply_merged_stock_to_product( $product, $raw_stock_val ) {
			$old_qty   = $product->get_stock_quantity();
			$old_stock = ( $product->managing_stock() && null !== $old_qty && '' !== $old_qty )
				? (string) $old_qty
				: (string) $product->get_stock_status();

			$clean_val = trim( (string) $raw_stock_val );

			if ( '' !== $clean_val && is_numeric( $clean_val ) ) {
				$qty = intval( $clean_val );
				$product->set_manage_stock( true );
				$product->set_stock_quantity( $qty );
				$product->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
				$new_stock = (string) $qty;
			} else {
				$status_key = strtolower( str_replace( [ ' ', '-', '_' ], '', $clean_val ) );
				$status_map = [
					'instock'     => 'instock',
					'outofstock'  => 'outofstock',
					'onbackorder' => 'onbackorder',
					'backorder'   => 'onbackorder',
				];
				$resolved_status = isset( $status_map[ $status_key ] )
					? $status_map[ $status_key ]
					: ( '' === $clean_val ? 'instock' : (string) $product->get_stock_status() );

				$product->set_manage_stock( false );
				$product->set_stock_quantity( '' );
				$product->set_stock_status( $resolved_status );
				$new_stock = $resolved_status;
			}

			return [
				'old' => $old_stock,
				'new' => $new_stock,
			];
		}

		/**
		 * Attach image URL as featured thumbnail using WordPress native functions.
		 *
		 * @param int    $post_id   Post or Product ID.
		 * @param string $image_url Image URL.
		 * @return int|bool Attachment ID on success, false otherwise.
		 */
		public static function attach_featured_image( $post_id, $image_url ) {
			$image_url = esc_url_raw( trim( (string) $image_url ) );
			if ( empty( $image_url ) || ! filter_var( $image_url, FILTER_VALIDATE_URL ) ) {
				return false;
			}

			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$attachment_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_source_url' AND meta_value = %s LIMIT 1", $image_url ) );

			if ( ! $attachment_id ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';

				$attachment_id = media_sideload_image( $image_url, $post_id, null, 'id' );
				if ( ! is_wp_error( $attachment_id ) && $attachment_id ) {
					update_post_meta( $attachment_id, '_source_url', $image_url );
				}
			}

			if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $post_id, (int) $attachment_id );
				return (int) $attachment_id;
			}

			return false;
		}

		/**
		 * Assign taxonomy terms to product or post.
		 * Automatically creates terms if they do not already exist.
		 *
		 * @param int    $object_id Object (post/product) ID.
		 * @param string $terms_raw Comma-separated term names or single term name.
		 * @param string $taxonomy  Taxonomy name ('product_cat', 'category', 'product_tag', 'post_tag').
		 */
		/**
		 * Assign taxonomy terms to product or post.
		 * Automatically resolves existing terms by SLUG or NAME,
		 * or CREATES new terms if they do not exist yet.
		 * Supports comma-separated term names or slugs.
		 *
		 * @param int    $object_id Object (post/product) ID.
		 * @param string $terms_raw Comma-separated term names/slugs or empty string to clear.
		 * @param string $taxonomy  Taxonomy name ('product_cat', 'category', 'product_tag', 'post_tag').
		 * @return array List of assigned term IDs.
		 */
		public static function assign_terms( $object_id, $terms_raw, $taxonomy = 'product_cat' ) {
			if ( ! $object_id || ! taxonomy_exists( $taxonomy ) ) {
				return [];
			}

			// If empty cell, remove all assigned terms for this taxonomy
			if ( '' === trim( (string) $terms_raw ) ) {
				wp_set_object_terms( $object_id, [], $taxonomy, false );
				return [];
			}

			$raw_items = array_map( 'trim', explode( ',', (string) $terms_raw ) );
			$term_ids  = [];

			foreach ( $raw_items as $item_text ) {
				if ( '' === $item_text ) {
					continue;
				}

				$term = null;

				// 1. Check if matches by SLUG first
				$clean_slug = sanitize_title( $item_text );
				if ( ! empty( $clean_slug ) ) {
					$term = get_term_by( 'slug', $clean_slug, $taxonomy );
				}

				// 2. Check if matches by NAME
				if ( ! $term ) {
					$term = get_term_by( 'name', $item_text, $taxonomy );
				}

				// 3. Check if input is a numeric Term ID
				if ( ! $term && is_numeric( $item_text ) ) {
					$term = get_term_by( 'id', intval( $item_text ), $taxonomy );
				}

				// If term already exists, collect ID
				if ( $term && ! is_wp_error( $term ) && ! empty( $term->term_id ) ) {
					$term_ids[] = (int) $term->term_id;
				} else {
					// 4. Term does NOT exist: Automatically CREATE it!
					$insert_args = [];
					if ( ! empty( $clean_slug ) ) {
						$insert_args['slug'] = $clean_slug;
					}
					$new_term = wp_insert_term( $item_text, $taxonomy, $insert_args );
					if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
						$term_ids[] = (int) $new_term['term_id'];
					} elseif ( is_wp_error( $new_term ) && ! empty( $new_term->get_error_data() ) ) {
						$term_ids[] = (int) $new_term->get_error_data();
					}
				}
			}

			$term_ids = array_values( array_unique( array_filter( $term_ids ) ) );
			wp_set_object_terms( $object_id, $term_ids, $taxonomy, false );

			// Invalidate WooCommerce product transients if product taxonomy
			if ( 'product_cat' === $taxonomy || 'product_tag' === $taxonomy ) {
				if ( function_exists( 'wc_delete_product_transients' ) ) {
					wc_delete_product_transients( $object_id );
				}
			}

			return $term_ids;
		}

		/**
		 * Dispatches an asynchronous cross-sheet sync via transient and single-event background WP-Cron.
		 *
		 * @param string                $mode     Entity mode ('product', 'order', 'post', 'user').
		 * @param array                 $item_ids List of updated item IDs.
		 * @param \WP_REST_Request|null $request  Incoming REST request object.
		 * @return void
		 */
		public function dispatch_cross_sheet_sync( $mode, $item_ids, $request = null ) {
			$origin_sheet_id = '';
			$origin_tab_name = '';

			if ( $request instanceof \WP_REST_Request ) {
				$origin_sheet_id = $request->get_header( 'x_revsheet_spreadsheet_id' );
				if ( ! $origin_sheet_id ) {
					$origin_sheet_id = $request->get_param( 'spreadsheet_id' ) ?: ( $request->get_param( 'spreadsheetId' ) ?: ( $request->get_param( 'sheet_id' ) ?: '' ) );
				}
				$origin_tab_name = $request->get_header( 'x_revsheet_sheet_tab' );
				if ( ! $origin_tab_name ) {
					$origin_tab_name = $request->get_param( 'sheet_tab' ) ?: ( $request->get_param( 'sheetTab' ) ?: ( $request->get_param( 'tab_name' ) ?: ( $request->get_param( 'sheet_name' ) ?: '' ) ) );
				}
			}

			if ( ! $origin_sheet_id && isset( $_SERVER['HTTP_X_REVSHEET_SPREADSHEET_ID'] ) ) {
				$origin_sheet_id = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REVSHEET_SPREADSHEET_ID'] ) );
			}
			if ( ! $origin_tab_name && isset( $_SERVER['HTTP_X_REVSHEET_SHEET_TAB'] ) ) {
				$origin_tab_name = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REVSHEET_SHEET_TAB'] ) );
			}

			// Fallback: deduce origin sheet by matching incoming headers against active task mappings
			if ( empty( $origin_sheet_id ) && $request instanceof \WP_REST_Request ) {
				$req_headers = $request->get_param( 'headers' );
				if ( ! empty( $req_headers ) && is_array( $req_headers ) ) {
					$all_tasks = function_exists( 'revsheet_get_tasks' ) ? revsheet_get_tasks() : [];
					foreach ( $all_tasks as $t ) {
						if ( empty( $t['status'] ) || 'active' !== $t['status'] || empty( $t['source'] ) || $t['source'] !== $mode ) {
							continue;
						}
						if ( ! empty( $t['mapping'] ) && is_array( $t['mapping'] ) ) {
							$t_headers = array_column( $t['mapping'], 'header' );
							if ( ! empty( $t_headers ) && count( array_intersect( $req_headers, $t_headers ) ) >= count( $t_headers ) * 0.7 ) {
								$origin_sheet_id = $t['spreadsheet_id'];
								$origin_tab_name = $t['tab_name'] ?? 'Sheet1';
								break;
							}
						}
					}
				}
			}

			if ( function_exists( 'revsheet_dispatch_cross_sheet_sync' ) ) {
				revsheet_dispatch_cross_sheet_sync( $mode, $item_ids, $origin_sheet_id, $origin_tab_name );
			}
		}
	}

	class_alias( '\Revsheet\Rest_Handler', '\Revsheet\RestHandler' );
	class_alias( '\Revsheet\Rest_Handler', '\RevBoostSheetSync\Rest_Handler' );
	class_alias( '\Revsheet\Rest_Handler', '\RevBoostSheetSync\RestHandler' );

	new Rest_Handler();
}
