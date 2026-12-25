<?php
/**
 * Out of Stock / Back in Stock WhatsApp Alert Tracker
 *
 * Automatically displays a clean, responsive "Request Stock via WhatsApp" form
 * on WooCommerce single product pages and variations whenever an item is Out of Stock.
 * Collects the customer's WhatsApp phone number, saves the request, and instantly
 * synchronizes to Google Sheets with 1-click clickable WhatsApp notification buttons.
 *
 * @package RevBoostStoreDataSync
 * @since   1.3.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Revsheet\StockAlertTracker' ) ) {

	/**
	 * Class StockAlertTracker
	 */
	class StockAlertTracker {

		/**
		 * Constructor
		 */
		public function __construct() {
			// Hook into single product page to display stock request form
			add_action( 'woocommerce_single_product_summary', [ $this, 'render_stock_alert_form' ], 35 );

			// Enqueue lightweight frontend CSS and JS
			add_action( 'wp_footer', [ $this, 'render_stock_alert_script' ], 999 );

			// AJAX handlers for customer phone submissions (both guests & logged in)
			add_action( 'wp_ajax_revsheet_submit_stock_request', [ $this, 'handle_submit_stock_request' ] );
			add_action( 'wp_ajax_nopriv_revsheet_submit_stock_request', [ $this, 'handle_submit_stock_request' ] );

			// Hook when product is restocked in WooCommerce
			add_action( 'woocommerce_product_set_stock', [ $this, 'handle_product_restocked' ], 10, 1 );
			add_action( 'woocommerce_product_set_stock_status', [ $this, 'handle_product_stock_status_changed' ], 10, 3 );
			add_action( 'woocommerce_variation_set_stock_status', [ $this, 'handle_product_stock_status_changed' ], 10, 3 );
			add_action( 'woocommerce_after_product_object_save', [ $this, 'handle_product_object_saved' ], 10, 2 );
		}

		/**
		 * Check whether Stock Request collection is enabled in Settings and has an active connected Sheet task.
		 *
		 * @return bool
		 */
		public static function is_tracking_enabled() {
			return function_exists( 'revsheet_can_collect_and_sync' )
				? revsheet_can_collect_and_sync( 'stock_request', 'enable_stock_request_sync' )
				: false;
		}

		/**
		 * Render the Out-of-Stock WhatsApp alert box on single product pages.
		 *
		 * @return void
		 */
		public function render_stock_alert_form() {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			global $product;
			if ( ! is_a( $product, 'WC_Product' ) ) {
				return;
			}

			$is_variable    = $product->is_type( 'variable' );
			$is_out_of_stock = ! $product->is_in_stock();

			// For simple products, only display if out of stock. For variable, render container (JS toggles on variation switch)
			if ( ! $is_variable && ! $is_out_of_stock ) {
				return;
			}

			$product_id   = $product->get_id();
			$initial_disp = ( ! $is_variable && $is_out_of_stock ) ? 'block' : 'none';

			$sa_title       = self::get_custom_text( 'stock_alert_title', __( 'Out of Stock? Get notified on WhatsApp when back in stock!', 'revboost-store-data-sync' ) );
			$sa_subtitle    = self::get_custom_text( 'stock_alert_subtitle', __( 'Enter your WhatsApp number below. We will send you a direct message as soon as this product is back in stock.', 'revboost-store-data-sync' ) );
			$sa_placeholder = self::get_custom_text( 'stock_alert_placeholder', __( 'WhatsApp number (e.g. 5551234567)...', 'revboost-store-data-sync' ) );
			$sa_button      = self::get_custom_text( 'stock_alert_button_text', __( 'Notify Me on WhatsApp', 'revboost-store-data-sync' ) );
			?>
			<div class="revsheet-stock-alert-wrapper" id="revsheet-stock-alert-wrap-<?php echo esc_attr( $product_id ); ?>" style="display: <?php echo esc_attr( $initial_disp ); ?>; margin: 18px 0; padding: 16px 18px; background: #f0fdf4; border: 1.5px solid #bbf7d0; border-left: 4px solid #16a34a; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);" data-product-id="<?php echo esc_attr( $product_id ); ?>">
				<div style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px;">
					<span class="dashicons dashicons-bell" style="color: #16a34a; font-size: 22px; width: 22px; height: 22px; margin-top: 2px;"></span>
					<div>
						<h4 style="margin: 0 0 4px; font-size: 15px; font-weight: 700; color: #166534;">
							<?php echo esc_html( $sa_title ); ?>
						</h4>
						<p style="margin: 0; font-size: 13px; color: #374151; line-height: 1.4;">
							<?php echo esc_html( $sa_subtitle ); ?>
						</p>
					</div>
				</div>

				<div class="revsheet-stock-alert-form" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; align-items: center;">
					<?php
					$countries       = function_exists( 'revsheet_get_whatsapp_country_codes' ) ? revsheet_get_whatsapp_country_codes() : [ 'US' => [ 'dial' => '+1', 'short' => '🇺🇸 US (+1)', 'label' => '🇺🇸 United States (+1)' ] ];
					$default_country = function_exists( 'revsheet_get_default_whatsapp_country' ) ? revsheet_get_default_whatsapp_country() : 'US';
					?>
					<select class="revsheet-stock-country-code" aria-label="<?php esc_attr_e( 'Country Code', 'revboost-store-data-sync' ); ?>" style="height: 40px; padding: 0 10px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13.5px; background: #ffffff; color: #1e293b; outline: none; min-width: 118px;">
						<?php foreach ( $countries as $iso_code => $country_info ) : ?>
							<option value="<?php echo esc_attr( $iso_code ); ?>" data-dial="<?php echo esc_attr( $country_info['dial'] ); ?>" <?php selected( $default_country, $iso_code ); ?>>
								<?php echo esc_html( $country_info['short'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<input type="tel" class="revsheet-stock-phone-input" placeholder="<?php echo esc_attr( $sa_placeholder ); ?>" style="flex: 1; min-width: 180px; height: 40px; padding: 0 12px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13.5px; background: #ffffff; color: #1e293b; outline: none;">
					<button type="button" class="revsheet-stock-alert-btn button alt" style="height: 40px; padding: 0 18px; background: #16a34a; color: #ffffff; border: none; border-radius: 6px; font-weight: 600; font-size: 13.5px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
						<span class="dashicons dashicons-whatsapp" style="font-size: 17px; width: 17px; height: 17px;"></span>
						<span><?php echo esc_html( $sa_button ); ?></span>
					</button>
				</div>
				<div class="revsheet-stock-alert-msg" style="display: none; margin-top: 8px; font-size: 13px; font-weight: 600;"></div>
			</div>
			<?php
		}

		/**
		 * Retrieve customizable stock alert text from settings with English default fallback.
		 *
		 * @param string $key     Setting key.
		 * @param string $default Default English string.
		 * @return string
		 */
		protected static function get_custom_text( $key, $default = '' ) {
			if ( function_exists( 'revsheet_get_setting' ) ) {
				$val = revsheet_get_setting( $key, '' );
				if ( '' !== trim( (string) $val ) ) {
					return (string) $val;
				}
			}
			return $default;
		}

		/**
		 * Inject frontend JavaScript for handling stock request submission and variable product detection.
		 *
		 * @return void
		 */
		public function render_stock_alert_script() {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			if ( ! function_exists( 'is_product' ) || ! is_product() ) {
				return;
			}

			$ajax_url          = admin_url( 'admin-ajax.php' );
			$nonce             = wp_create_nonce( 'revsheet_stock_alert_nonce' );
			$msg_invalid_phone = self::get_custom_text( 'stock_alert_invalid_phone_msg', __( 'Please enter a valid phone / WhatsApp number.', 'revboost-store-data-sync' ) );
			$msg_success       = self::get_custom_text( 'stock_alert_success_msg', __( 'Thank you! We will message you on WhatsApp as soon as this product is back in stock.', 'revboost-store-data-sync' ) );
			$msg_error         = self::get_custom_text( 'stock_alert_error_msg', __( 'Something went wrong. Please try again.', 'revboost-store-data-sync' ) );
			$msg_server_error  = self::get_custom_text( 'stock_alert_server_error_msg', __( 'Server error. Please try again in a moment.', 'revboost-store-data-sync' ) );
			?>
			<script type="text/javascript" id="revsheet-stock-alert-js">
			(function($) {
				'use strict';

				var revsheetStockAlertMsgs = {
					invalidPhone: <?php echo wp_json_encode( $msg_invalid_phone ); ?>,
					success: <?php echo wp_json_encode( $msg_success ); ?>,
					error: <?php echo wp_json_encode( $msg_error ); ?>,
					serverError: <?php echo wp_json_encode( $msg_server_error ); ?>
				};

				// Handle WooCommerce variable product variation change
				$(document).on('show_variation', function(event, variation) {
					var $wrap = $('.revsheet-stock-alert-wrapper');
					if (!$wrap.length) return;

					if (variation && variation.is_in_stock === false) {
						$wrap.attr('data-variation-id', variation.variation_id).slideDown(200);
					} else {
						$wrap.slideUp(200);
					}
				});

				$(document).on('hide_variation', function() {
					$('.revsheet-stock-alert-wrapper[data-variation-id]').slideUp(200);
				});

				// Submit stock request phone number via AJAX
				$(document).on('click', '.revsheet-stock-alert-btn', function(e) {
					e.preventDefault();
					var $btn = $(this);
					var $wrap = $btn.closest('.revsheet-stock-alert-wrapper');
					var $country = $wrap.find('.revsheet-stock-country-code');
					var $input = $wrap.find('.revsheet-stock-phone-input');
					var $msg = $wrap.find('.revsheet-stock-alert-msg');
					var countryCode = $country.length ? ($country.find('option:selected').data('dial') || $country.val() || '+1') : '+1';
					var phone = $input.val().trim();
					var productId = $wrap.data('variation-id') || $wrap.data('product-id');

					var cleanPhone = phone.replace(/[^0-9]/g, '');
					if (cleanPhone.length < 7) {
						$msg.css('color', '#dc2626').text(revsheetStockAlertMsgs.invalidPhone).slideDown(150);
						$input.focus();
						return;
					}

					$btn.prop('disabled', true).css('opacity', '0.7');
					$msg.slideUp(100);

					$.ajax({
						url: <?php echo wp_json_encode( $ajax_url ); ?>,
						type: 'POST',
						data: {
							action: 'revsheet_submit_stock_request',
							nonce: <?php echo wp_json_encode( $nonce ); ?>,
							product_id: productId,
							country_code: countryCode,
							phone: phone
						},
						dataType: 'json',
						success: function(res) {
							if (res && res.success) {
								$input.val('');
								$msg.css('color', '#166534').text(res.data && res.data.message ? res.data.message : revsheetStockAlertMsgs.success).slideDown(200);
								$btn.hide();
								$input.hide();
								$country.hide();
							} else {
								var err = (res && res.data && res.data.message) ? res.data.message : revsheetStockAlertMsgs.error;
								$msg.css('color', '#dc2626').text(err).slideDown(200);
								$btn.prop('disabled', false).css('opacity', '1');
							}
						},
						error: function() {
							$msg.css('color', '#dc2626').text(revsheetStockAlertMsgs.serverError).slideDown(200);
							$btn.prop('disabled', false).css('opacity', '1');
						}
					});
				});
			})(jQuery);
			</script>
			<?php
		}

		/**
		 * AJAX handler for customer stock alert request submission.
		 *
		 * @return void
		 */
		public function handle_submit_stock_request() {
			check_ajax_referer( 'revsheet_stock_alert_nonce', 'nonce' );

			if ( ! self::is_tracking_enabled() ) {
				wp_send_json_error( [ 'message' => __( 'Stock request collection is currently disabled.', 'revboost-store-data-sync' ) ] );
			}

			$product_id   = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
			$country_code = isset( $_POST['country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['country_code'] ) ) : '+1';
			$phone        = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

			if ( empty( $product_id ) || empty( $phone ) ) {
				wp_send_json_error( [ 'message' => __( 'Product ID and Phone Number are required.', 'revboost-store-data-sync' ) ] );
			}

			// Normalize country code (default +1 USA) and combine with phone number
			$cc_digits = preg_replace( '/[^0-9]/', '', $country_code );
			if ( empty( $cc_digits ) ) {
				$cc_digits = '1';
			}
			$trimmed_phone = trim( $phone );
			if ( 0 === strpos( $trimmed_phone, '+' ) ) {
				$phone = '+' . preg_replace( '/[^0-9]/', '', $trimmed_phone );
			} else {
				$local_digits = ltrim( preg_replace( '/[^0-9]/', '', $trimmed_phone ), '0' );
				$phone        = '+' . $cc_digits . $local_digits;
			}

			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				wp_send_json_error( [ 'message' => __( 'Product not found.', 'revboost-store-data-sync' ) ] );
			}

			$title        = $product->get_name();
			$sku          = $product->get_sku();
			$product_url  = get_permalink( $product->get_id() );
			$variation_id = $product->is_type( 'variation' ) ? $product->get_id() : 0;
			$parent_id    = $variation_id ? $product->get_parent_id() : $product->get_id();

			global $wpdb;
			$table = $wpdb->prefix . 'revsheet_stock_requests';

			// Ensure table exists
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				if ( function_exists( 'revsheet_create_database_tables' ) ) {
					revsheet_create_database_tables();
				}
			}

			$now = current_time( 'mysql' );

			// Check if an active (pending or back_in_stock) request already exists for this phone and product/variation
			// Once the handler marks it 'completed', the same phone can request again if it goes out of stock.
			if ( $variation_id > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing_id = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$wpdb->prefix}revsheet_stock_requests WHERE variation_id = %d AND phone = %s AND status IN ('pending', 'back_in_stock') LIMIT 1",
						$variation_id,
						$phone
					)
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing_id = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$wpdb->prefix}revsheet_stock_requests WHERE product_id = %d AND variation_id = 0 AND phone = %s AND status IN ('pending', 'back_in_stock') LIMIT 1",
						$parent_id,
						$phone
					)
				);
			}

			if ( $existing_id ) {
				wp_send_json_error( [
					'message'    => self::get_custom_text( 'stock_alert_duplicate_msg', __( 'You have already requested a stock alert for this product. We will message you on WhatsApp as soon as it is back in stock!', 'revboost-store-data-sync' ) ),
					'request_id' => intval( $existing_id ),
				] );
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert(
				$table,
				[
					'product_id'    => $parent_id,
					'variation_id'  => $variation_id,
					'product_title' => $title,
					'product_sku'   => $sku,
					'product_url'   => $product_url,
					'phone'         => $phone,
					'status'        => 'pending',
					'created_at'    => $now,
					'updated_at'    => $now,
				],
				[ '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
			);

			$request_id = intval( $wpdb->insert_id );

			// Store pending Log ID in the product's post meta for fast index lookup on restock
			if ( $request_id > 0 ) {
				$pending_meta_ids = get_post_meta( $product_id, '_revsheet_pending_stock_request_ids', true );
				if ( ! is_array( $pending_meta_ids ) ) {
					$pending_meta_ids = [];
				}
				if ( ! in_array( $request_id, $pending_meta_ids, true ) ) {
					$pending_meta_ids[] = $request_id;
					update_post_meta( $product_id, '_revsheet_pending_stock_request_ids', $pending_meta_ids );
				}
			}

			// Fetch full record and stream to active Google Sheets
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$record = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}revsheet_stock_requests WHERE id = %d LIMIT 1", $request_id ), ARRAY_A );

			if ( ! empty( $record ) ) {
				$this->sync_request_to_active_sheets( $record );
			}

			wp_send_json_success( [
				'message'    => self::get_custom_text( 'stock_alert_success_msg', __( 'Thank you! We will message you on WhatsApp as soon as this product is back in stock.', 'revboost-store-data-sync' ) ),
				'request_id' => $request_id,
			] );
		}

		/**
		 * Stream new stock request into all active Google Sheets tasks for 'stock_request'.
		 *
		 * @param array $record
		 * @return void
		 */
		protected function sync_request_to_active_sheets( $record ) {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			if ( ! function_exists( 'revsheet_get_tasks' ) || ! class_exists( '\Revsheet\Sheet' ) || ! class_exists( '\Revsheet\Column' ) ) {
				return;
			}

			$tasks = revsheet_get_tasks();
			if ( empty( $tasks ) ) {
				return;
			}

			foreach ( $tasks as $task ) {
				if ( empty( $task['status'] ) || 'active' !== $task['status'] ) {
					continue;
				}
				if ( ( $task['source'] ?? '' ) !== 'stock_request' ) {
					continue;
				}

				$spreadsheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : ( $task['spreadsheet_id'] ?? '' ) );
				if ( empty( $spreadsheet_id ) ) {
					continue;
				}

				$tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Stock Requests';
				$cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

				try {
					$sheet = new Sheet( $spreadsheet_id, $tab_name, $cred_id );
					$sheet->setSource( 'stock_request' );

					$headers = [];
					if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
						foreach ( $task['mapping'] as $m ) {
							if ( ! empty( $m['header'] ) ) {
								$headers[] = $m['header'];
							}
						}
					}
					if ( empty( $headers ) ) {
						$headers = Column::get_column_names( 'stock_request' );
					}

					$existing_headers = $sheet->fetch_sheet_header();
					if ( empty( $existing_headers ) ) {
						$sheet->sync_sheet_headers( $headers, false, 'stock_request' );
					}
					$row_data = Column::extract_stock_request_row_data( $record, $headers );

					// Append row to sheet
					$sheet->append_new_row( $row_data );

					if ( function_exists( 'revsheet_log_sync' ) ) {
						revsheet_log_sync(
							$task['id'],
							'realtime_stock_request',
							'wp_to_sheet',
							'success',
							1,
							sprintf( 'Stock alert request for %s (WhatsApp: %s)', $record['product_title'] ?? 'Product', $record['phone'] ?? 'N/A' )
						);
					}

				} catch ( \Throwable $e ) {
					// Log error if needed
				}
			}
		}

		/**
		 * Callback when product stock changes in WooCommerce.
		 * If restocked, update status in database.
		 *
		 * @param \WC_Product|int $product_or_id
		 * @return void
		 */
		public function handle_product_restocked( $product_or_id ) {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			$product = is_object( $product_or_id ) ? $product_or_id : wc_get_product( $product_or_id );
			if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
				return;
			}

			if ( $product->is_in_stock() ) {
				$this->mark_requests_as_restocked( $product->get_id() );
			}
		}

		/**
		 * Callback when product/variation stock status changes directly in WooCommerce.
		 *
		 * @param int         $product_id   Product or variation ID.
		 * @param string      $stock_status New stock status ('instock', 'outofstock', 'onbackorder').
		 * @param \WC_Product $product      Product object.
		 * @return void
		 */
		public function handle_product_stock_status_changed( $product_id, $stock_status, $product = null ) {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			if ( 'instock' === $stock_status ) {
				$this->mark_requests_as_restocked( intval( $product_id ) );
			}
		}

		/**
		 * Callback when product object is saved in WooCommerce.
		 *
		 * @param \WC_Product $product
		 * @param \WC_Data_Store_WP $data_store
		 * @return void
		 */
		public function handle_product_object_saved( $product, $data_store = null ) {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			if ( ! is_a( $product, 'WC_Product' ) ) {
				return;
			}

			if ( $product->is_in_stock() ) {
				$this->mark_requests_as_restocked( $product->get_id() );
			}
		}

		/**
		 * Mark pending stock requests for a product as 'back_in_stock' when restocked,
		 * search Google Sheet rows by saved Log IDs from product meta, update Status cell,
		 * and clear the product meta.
		 *
		 * @param int $prod_id
		 * @return void
		 */
		protected function mark_requests_as_restocked( $prod_id ) {
			global $wpdb;
			$now = current_time( 'mysql' );

			// 1. Gather pending Log IDs from product meta + DB fallback
			$meta_ids = get_post_meta( $prod_id, '_revsheet_pending_stock_request_ids', true );
			$meta_ids = is_array( $meta_ids ) ? array_filter( array_map( 'intval', $meta_ids ) ) : [];

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_pending_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$wpdb->prefix}revsheet_stock_requests WHERE ( (product_id = %d AND variation_id = 0) OR variation_id = %d ) AND status = 'pending'",
					$prod_id,
					$prod_id
				)
			);
			$db_pending_ids = is_array( $db_pending_ids ) ? array_filter( array_map( 'intval', $db_pending_ids ) ) : [];

			$target_ids = array_values( array_unique( array_merge( $meta_ids, $db_pending_ids ) ) );
			if ( empty( $target_ids ) ) {
				return;
			}

			// 2. Update those exact Log IDs in DB to 'back_in_stock'
			$placeholders = implode( ',', array_fill( 0, count( $target_ids ), '%d' ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$updated_count = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}revsheet_stock_requests SET status = 'back_in_stock', updated_at = %s WHERE id IN ({$placeholders}) AND status = 'pending'",
					array_merge( [ $now ], $target_ids )
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

			// Clear saved pending Log IDs meta on this product
			delete_post_meta( $prod_id, '_revsheet_pending_stock_request_ids' );

			if ( empty( $updated_count ) ) {
				return;
			}

			// 3. Search each active 'stock_request' Google Sheet by Log ID and update only the Status cell
			if ( ! function_exists( 'revsheet_get_tasks' ) || ! class_exists( '\Revsheet\Sheet' ) ) {
				return;
			}

			$tasks = revsheet_get_tasks();
			if ( empty( $tasks ) ) {
				return;
			}

			foreach ( $tasks as $task ) {
				if ( empty( $task['status'] ) || 'active' !== $task['status'] ) {
					continue;
				}
				if ( ( $task['source'] ?? '' ) !== 'stock_request' ) {
					continue;
				}

				$spreadsheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : ( $task['spreadsheet_id'] ?? '' ) );
				if ( empty( $spreadsheet_id ) ) {
					continue;
				}

				$tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Stock Requests';
				$cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

				try {
					$sheet = new Sheet( $spreadsheet_id, $tab_name, $cred_id );
					$sheet->setSource( 'stock_request' );

					// Determine expected Log ID column letter from task mapping (usually Column A)
					$expected_id_col = 'A';
					if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
						foreach ( array_values( $task['mapping'] ) as $col_idx => $m ) {
							$m_key = strtolower( trim( (string) ( $m['key'] ?? '' ) ) );
							$m_hdr = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) ( $m['header'] ?? ( $m['label'] ?? '' ) ) ) ) );
							if ( in_array( $m_key, [ 'request_id', 'log_id', 'id' ], true ) || in_array( $m_hdr, [ 'request_id', 'log_id', 'id' ], true ) ) {
								$expected_id_col = Sheet::get_column_letter( $col_idx + 1 );
								break;
							}
						}
					}

					// Fetch Row 1 headers + Log ID column in ONE single batchGet call
					$batch       = $sheet->fetch_headers_and_id_column( $expected_id_col );
					$headers     = $batch['headers'] ?? [];
					$id_values   = $batch['id_values'] ?? [];
					$sheet_index = function_exists( 'revsheet_format_index_number' ) ? revsheet_format_index_number( $id_values ) : [];

					// Find Status column letter from Row 1 headers
					$status_col_letter = '';
					foreach ( $headers as $col_idx => $h ) {
						$norm = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) $h ) ) );
						if ( in_array( $norm, [ 'status', 'stock_status', 'request_status' ], true ) ) {
							$status_col_letter = Sheet::get_column_letter( $col_idx + 1 );
							break;
						}
					}

					if ( empty( $status_col_letter ) || empty( $sheet_index ) ) {
						continue;
					}

					$cells_updated = 0;
					foreach ( $target_ids as $req_id ) {
						$row_number = function_exists( 'revsheet_get_index_number_option' ) ? revsheet_get_index_number_option( $req_id, $sheet_index ) : false;
						if ( $row_number ) {
							$ok = $sheet->update_row_values( "{$status_col_letter}{$row_number}", [ [ 'back_in_stock' ] ] );
							if ( $ok ) {
								++$cells_updated;
							}
						}
					}

					if ( $cells_updated > 0 && function_exists( 'revsheet_log_sync' ) ) {
						revsheet_log_sync(
							$task['id'],
							'restock_status_update',
							'wp_to_sheet',
							'success',
							$cells_updated,
							sprintf( 'Product ID %d is back in stock: %d request(s) marked back_in_stock by Log ID', $prod_id, $cells_updated )
						);
					}
				} catch ( \Throwable $e ) {
					// Continue syncing other tasks if one fails
				}
			}
		}
	}

	new StockAlertTracker();
}
