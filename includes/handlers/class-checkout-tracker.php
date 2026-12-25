<?php
/**
 * Abandoned Cart & Checkout Draft Lead Recovery Tracker
 *
 * Captures partially filled checkout fields (Name, Phone, Email, Cart Items, Total)
 * in real-time before the customer abandons the order.
 * Automatically synchronizes checkout draft leads to Google Sheets with live clickable
 * WhatsApp Direct Chat buttons for instant customer recovery.
 *
 * @package RevBoostStoreDataSync
 * @since   1.2.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Revsheet\CheckoutTracker' ) ) {

	/**
	 * Class CheckoutTracker
	 */
	class CheckoutTracker {

		/**
		 * Constructor
		 */
		public function __construct() {
			// Hook into checkout page footer to inject lead capture listener
			add_action( 'wp_footer', [ $this, 'inject_checkout_script' ], 999 );

			// AJAX endpoints for debounced checkout draft capturing (logged in & guests)
			add_action( 'wp_ajax_revsheet_capture_checkout_draft', [ $this, 'handle_capture_checkout_draft' ] );
			add_action( 'wp_ajax_nopriv_revsheet_capture_checkout_draft', [ $this, 'handle_capture_checkout_draft' ] );

			// Mark lead completed in DB on order placement (fast SQL only, no slow API call during checkout)
			add_action( 'woocommerce_checkout_order_processed', [ $this, 'handle_order_completed' ], 10, 3 );
			add_action( 'woocommerce_store_api_checkout_order_processed', [ $this, 'handle_store_api_order_completed' ], 10, 1 );

			// Sync completed status to Google Sheet safely on Thank You page (same pattern as Orders sync)
			add_action( 'woocommerce_thankyou', [ $this, 'handle_thankyou_sync' ], 20, 1 );

			// Register 5-minute cron interval and schedule abandoned cart processor
			add_filter( 'cron_schedules', [ $this, 'add_five_minute_cron_schedule' ] );
			add_action( 'revsheet_process_abandoned_carts_cron', [ $this, 'cron_process_abandoned_leads' ] );
			$current_schedule = wp_get_schedule( 'revsheet_process_abandoned_carts_cron' );
			if ( ! $current_schedule ) {
				wp_schedule_event( time() + 300, 'revsheet_five_minutes', 'revsheet_process_abandoned_carts_cron' );
			} elseif ( 'revsheet_five_minutes' !== $current_schedule ) {
				wp_clear_scheduled_hook( 'revsheet_process_abandoned_carts_cron' );
				wp_schedule_event( time() + 300, 'revsheet_five_minutes', 'revsheet_process_abandoned_carts_cron' );
			}
		}

		/**
		 * Add a 5-minute interval to WordPress cron schedules.
		 *
		 * @param array $schedules Existing cron schedules.
		 * @return array
		 */
		public function add_five_minute_cron_schedule( $schedules ) {
			if ( ! isset( $schedules['revsheet_five_minutes'] ) ) {
				$schedules['revsheet_five_minutes'] = [
					'interval' => 300,
					'display'  => __( 'Every 5 Minutes (RevSheet Abandoned Cart)', 'revboost-store-data-sync' ),
				];
			}
			return $schedules;
		}

		/**
		 * Check whether Abandoned Cart collection is enabled in Settings and has an active connected Sheet task.
		 *
		 * @return bool
		 */
		public static function is_tracking_enabled() {
			return function_exists( 'revsheet_can_collect_and_sync' )
				? revsheet_can_collect_and_sync( 'abandoned_cart', 'enable_abandoned_cart_sync' )
				: false;
		}

		/**
		 * Inject lightweight frontend checkout capture script on WooCommerce Checkout.
		 *
		 * @return void
		 */
		public function inject_checkout_script() {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
				return;
			}

			// Ensure cart has items
			if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->is_empty() ) {
				return;
			}

			$ajax_url      = admin_url( 'admin-ajax.php' );
			$nonce         = wp_create_nonce( 'revsheet_checkout_draft_nonce' );
			$delay_minutes = 60;
			if ( function_exists( 'revsheet_get_tasks' ) ) {
				foreach ( revsheet_get_tasks() as $t ) {
					if ( ! empty( $t['status'] ) && 'active' === $t['status'] && ( $t['source'] ?? '' ) === 'abandoned_cart' ) {
						if ( isset( $t['filters']['abandoned_delay'] ) && '' !== (string) $t['filters']['abandoned_delay'] ) {
							$delay_minutes = max( 0, intval( $t['filters']['abandoned_delay'] ) );
						}
						break;
					}
				}
			}
			?>
			<script type="text/javascript" id="revsheet-checkout-draft-tracker">
			(function($) {
				'use strict';
				if (window.revsheetCheckoutTrackerLoaded) return;
				window.revsheetCheckoutTrackerLoaded = true;

				var delayMinutes      = <?php echo intval( $delay_minutes ); ?>;
				var inactivityTimer   = null;
				var isSubmittingOrder = false;
				var sessionKey = 'revsheet_ck_lead_session';
				var sessionId  = '';
				try {
					sessionId = sessionStorage.getItem(sessionKey);
				} catch(e) {}

				if (!sessionId) {
					sessionId = 'lead_' + Math.random().toString(36).substring(2, 9) + '_' + Date.now();
					try {
						sessionStorage.setItem(sessionKey, sessionId);
					} catch(e) {}
				}

				var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
				var nonce   = <?php echo wp_json_encode( $nonce ); ?>;
				var timer   = null;
				var lastSent = '';

				function firstFieldVal(selectors) {
					for (var i = 0; i < selectors.length; i++) {
						var $el = $(selectors[i]).first();
						if ($el.length && $el.val() && String($el.val()).trim() !== '') {
							return String($el.val()).trim();
						}
					}
					return '';
				}

				function captureLead() {
					var firstName = firstFieldVal(['input[name="billing_first_name"]', '#billing-first_name', '#shipping-first_name', 'input[id$="-first_name"]']);
					var lastName  = firstFieldVal(['input[name="billing_last_name"]', '#billing-last_name', '#shipping-last_name', 'input[id$="-last_name"]']);
					var phone     = firstFieldVal(['input[name="billing_phone"]', '#billing-phone', '#shipping-phone', 'input[id$="-phone"]', 'input[type="tel"]']);
					var email     = firstFieldVal(['input[name="billing_email"]', '#email', '#billing-email', 'input[type="email"]']);
					var city      = firstFieldVal(['input[name="billing_city"]', '#billing-city', '#shipping-city', 'input[id$="-city"]']);
					var address   = firstFieldVal(['input[name="billing_address_1"]', '#billing-address_1', '#shipping-address_1', 'input[id$="-address_1"]']);

					var cleanPhone = phone.replace(/[^0-9]/g, '');
					var hasValidPhone = cleanPhone.length >= 6;
					var hasValidEmail = email.indexOf('@') !== -1 && email.length >= 6;

					// Only capture once customer has entered a valid phone number or email
					if (!hasValidPhone && !hasValidEmail) {
						return;
					}

					var payloadStr = firstName + '|' + lastName + '|' + phone + '|' + email + '|' + city + '|' + address;
					if (payloadStr === lastSent) {
						return; // Avoid duplicate network calls if unchanged
					}
					lastSent = payloadStr;

					var postData = {
						action: 'revsheet_capture_checkout_draft',
						nonce: nonce,
						session_id: sessionId,
						first_name: firstName,
						last_name: lastName,
						phone: phone,
						email: email,
						city: city,
						address: address,
						sync_now: (delayMinutes === 0) ? 1 : 0
					};

					$.ajax({
						url: ajaxUrl,
						type: 'POST',
						data: postData,
						dataType: 'json',
						timeout: 5000
					});

					scheduleInactivitySync();
				}

				function sendSyncNow(useBeacon) {
					if (isSubmittingOrder) return;
					var firstName = firstFieldVal(['input[name="billing_first_name"]', '#billing-first_name', '#shipping-first_name', 'input[id$="-first_name"]']);
					var lastName  = firstFieldVal(['input[name="billing_last_name"]', '#billing-last_name', '#shipping-last_name', 'input[id$="-last_name"]']);
					var phone     = firstFieldVal(['input[name="billing_phone"]', '#billing-phone', '#shipping-phone', 'input[id$="-phone"]', 'input[type="tel"]']);
					var email     = firstFieldVal(['input[name="billing_email"]', '#email', '#billing-email', 'input[type="email"]']);
					var city      = firstFieldVal(['input[name="billing_city"]', '#billing-city', '#shipping-city', 'input[id$="-city"]']);
					var address   = firstFieldVal(['input[name="billing_address_1"]', '#billing-address_1', '#shipping-address_1', 'input[id$="-address_1"]']);

					var cleanPhone = phone.replace(/[^0-9]/g, '');
					var hasValidPhone = cleanPhone.length >= 6;
					var hasValidEmail = email.indexOf('@') !== -1 && email.length >= 6;
					if (!hasValidPhone && !hasValidEmail) {
						return;
					}

					if (useBeacon && navigator.sendBeacon) {
						var fd = new FormData();
						fd.append('action', 'revsheet_capture_checkout_draft');
						fd.append('nonce', nonce);
						fd.append('session_id', sessionId);
						fd.append('first_name', firstName);
						fd.append('last_name', lastName);
						fd.append('phone', phone);
						fd.append('email', email);
						fd.append('city', city);
						fd.append('address', address);
						fd.append('sync_now', '1');
						navigator.sendBeacon(ajaxUrl, fd);
						return;
					}

					$.ajax({
						url: ajaxUrl,
						type: 'POST',
						data: {
							action: 'revsheet_capture_checkout_draft',
							nonce: nonce,
							session_id: sessionId,
							first_name: firstName,
							last_name: lastName,
							phone: phone,
							email: email,
							city: city,
							address: address,
							sync_now: 1
						},
						dataType: 'json',
						timeout: 8000
					});
				}

				function scheduleInactivitySync() {
					clearTimeout(inactivityTimer);
					if (delayMinutes > 0 && !isSubmittingOrder) {
						inactivityTimer = setTimeout(function() {
							sendSyncNow(false);
						}, delayMinutes * 60 * 1000);
					}
				}

				// Mark order submission so leaving/reloading for thank-you page does not trigger abandoned sync
				$(document).on('submit', 'form.checkout', function() {
					isSubmittingOrder = true;
					clearTimeout(inactivityTimer);
					try { sessionStorage.removeItem(sessionKey); } catch(e) {}
				});
				$(document).on('click', '.wc-block-components-checkout-place-order-button, #place_order', function() {
					isSubmittingOrder = true;
					clearTimeout(inactivityTimer);
					try { sessionStorage.removeItem(sessionKey); } catch(e) {}
				});

				// Debounced capture when customer types into Classic OR Block Checkout fields
				var fieldSelectors = [
					'input[name="billing_phone"]', 'input[name="billing_first_name"]', 'input[name="billing_last_name"]',
					'input[name="billing_email"]', 'input[name="billing_city"]', 'input[name="billing_address_1"]',
					'#billing-phone', '#shipping-phone', '#email', '#billing-email',
					'#billing-first_name', '#shipping-first_name', '#billing-last_name', '#shipping-last_name',
					'#billing-city', '#shipping-city', '#billing-address_1', '#shipping-address_1',
					'.wc-block-checkout input[type="tel"]', '.wc-block-checkout input[type="email"]', '.wc-block-checkout input[type="text"]'
				].join(', ');

				$(document).on('input change blur', fieldSelectors, function() {
					clearTimeout(timer);
					clearTimeout(inactivityTimer);
					timer = setTimeout(captureLead, 800);
				});

				// Capture pre-filled checkout fields after page/block render
				setTimeout(captureLead, 1500);

				// Flush directly to Sheet if customer closes/leaves checkout without ordering
				window.addEventListener('pagehide', function() {
					if (!isSubmittingOrder) {
						sendSyncNow(true);
					}
				});
			})(jQuery);
			</script>
			<?php
		}

		/**
		 * AJAX handler for capturing and saving checkout draft leads.
		 * Automatically streams the lead into active Google Sheets.
		 *
		 * @return void
		 */
		public function handle_capture_checkout_draft() {
			check_ajax_referer( 'revsheet_checkout_draft_nonce', 'nonce' );

			if ( ! self::is_tracking_enabled() ) {
				wp_send_json_error( [ 'message' => __( 'Abandoned checkout tracking is currently disabled.', 'revboost-store-data-sync' ) ] );
			}

			$session_id = isset( $_POST['session_id'] ) ? sanitize_text_field( wp_unslash( $_POST['session_id'] ) ) : '';
			if ( empty( $session_id ) ) {
				wp_send_json_error( [ 'message' => 'Missing session ID.' ] );
			}

			$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
			$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
			$cust_name  = trim( $first_name . ' ' . $last_name );
			$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
			$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
			$city       = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
			$address    = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';

			$clean_phone_digits = preg_replace( '/[^0-9]/', '', $phone );
			$has_valid_phone    = strlen( $clean_phone_digits ) >= 6;
			$has_valid_email    = ! empty( $email ) && is_email( $email );

			// Do not save any checkout draft until a valid phone number or email is provided
			if ( ! $has_valid_phone && ! $has_valid_email ) {
				wp_send_json_error( [ 'message' => 'Phone number or email is required before saving checkout draft.' ] );
			}

			// Extract cart details
			$cart_items_arr = [];
			$cart_total     = '0.00';
			$items_count    = 0;

			if ( function_exists( 'WC' ) && WC()->cart ) {
				$cart_total  = html_entity_decode( wp_strip_all_tags( wc_price( WC()->cart->get_total( 'edit' ) ) ) );
				$items_count = WC()->cart->get_cart_contents_count();

				foreach ( WC()->cart->get_cart() as $cart_item ) {
					$prod = $cart_item['data'] ?? null;
					if ( $prod && is_a( $prod, 'WC_Product' ) ) {
						$cart_items_arr[] = $prod->get_name() . ' x ' . $cart_item['quantity'];
					}
				}
			}
			$cart_items_str = implode( ', ', $cart_items_arr );

			global $wpdb;
			$table = $wpdb->prefix . 'revsheet_abandoned_checkouts';

			// Ensure table exists
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				if ( function_exists( 'revsheet_create_database_tables' ) ) {
					revsheet_create_database_tables();
				}
			}

			$now = current_time( 'mysql' );

			// Only reuse a draft for the same session if it is still active (not already completed)
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE session_id = %s AND status IN ('in_progress', 'abandoned') LIMIT 1",
					$session_id
				),
				ARRAY_A
			);

			// Deduplicate across tabs/sessions by active Phone or Email
			if ( ! $existing && ( $has_valid_phone || $has_valid_email ) ) {
				if ( $has_valid_phone && $has_valid_email ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$existing = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE (phone = %s OR email = %s) AND status IN ('in_progress', 'abandoned') ORDER BY id DESC LIMIT 1",
							$phone,
							$email
						),
						ARRAY_A
					);
				} elseif ( $has_valid_phone ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$existing = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE phone = %s AND status IN ('in_progress', 'abandoned') ORDER BY id DESC LIMIT 1",
							$phone
						),
						ARRAY_A
					);
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$existing = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE email = %s AND status IN ('in_progress', 'abandoned') ORDER BY id DESC LIMIT 1",
							$email
						),
						ARRAY_A
					);
				}
			}

			$lead_id = 0;
			if ( $existing ) {
				$lead_id = intval( $existing['id'] );
				// Update existing lead record
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table,
					[
						'customer_name' => $cust_name ?: $existing['customer_name'],
						'phone'         => $phone ?: $existing['phone'],
						'email'         => $email ?: $existing['email'],
						'city'          => $city ?: $existing['city'],
						'address'       => $address ?: $existing['address'],
						'cart_items'    => $cart_items_str ?: $existing['cart_items'],
						'cart_total'    => $cart_total ?: $existing['cart_total'],
						'items_count'   => $items_count ?: $existing['items_count'],
						'updated_at'    => $now,
					],
					[ 'id' => $lead_id ],
					[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ],
					[ '%d' ]
				);
			} else {
				// If this session_id already belongs to a completed order, generate a fresh unique session_id
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$completed_exists = $wpdb->get_var(
					$wpdb->prepare( "SELECT id FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE session_id = %s LIMIT 1", $session_id )
				);
				if ( $completed_exists ) {
					$session_id = $session_id . '_' . time() . '_' . wp_rand( 100, 999 );
				}

				// Insert new lead record
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->insert(
					$table,
					[
						'session_id'    => $session_id,
						'customer_name' => $cust_name,
						'phone'         => $phone,
						'email'         => $email,
						'city'          => $city,
						'address'       => $address,
						'cart_items'    => $cart_items_str,
						'cart_total'    => $cart_total,
						'items_count'   => $items_count,
						'status'        => 'in_progress',
						'order_id'      => 0,
						'created_at'    => $now,
						'updated_at'    => $now,
					],
					[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s' ]
				);
				$lead_id = intval( $wpdb->insert_id );
			}

			$sync_now_req = ! empty( $_POST['sync_now'] );

			// Check if any active abandoned_cart task is configured for Instant ("0") or browser triggered sync_now
			$should_sync_sheet = false;
			if ( function_exists( 'revsheet_get_tasks' ) ) {
				foreach ( revsheet_get_tasks() as $t ) {
					if ( ! empty( $t['status'] ) && 'active' === $t['status'] && ( $t['source'] ?? '' ) === 'abandoned_cart' ) {
						$task_delay = $t['filters']['abandoned_delay'] ?? '60';
						$phone_req  = $t['filters']['abandoned_phone_required'] ?? 'yes';
						$phone_ok   = ( 'yes' !== $phone_req || ! empty( $phone ) );
						if ( $phone_ok && ( '0' === (string) $task_delay || $sync_now_req ) ) {
							$should_sync_sheet = true;
						}
						break;
					}
				}
			}

			if ( $should_sync_sheet && $lead_id > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table,
					[ 'status' => 'abandoned', 'updated_at' => $now ],
					[ 'id' => $lead_id ],
					[ '%s', '%s' ],
					[ '%d' ]
				);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$lead_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE id = %d LIMIT 1", $lead_id ), ARRAY_A );
				if ( ! empty( $lead_row ) ) {
					$this->sync_lead_to_active_sheets( $lead_row );
				}
				wp_send_json_success( [ 'lead_id' => $lead_id, 'status' => 'abandoned' ] );
			}

			wp_send_json_success( [ 'lead_id' => $lead_id, 'status' => 'in_progress' ] );
		}

		/**
		 * Cron job to process and push abandoned leads after configured inactivity threshold.
		 *
		 * @return void
		 */
		public function cron_process_abandoned_leads() {
			$delay_minutes = 60;
			if ( function_exists( 'revsheet_get_tasks' ) ) {
				foreach ( revsheet_get_tasks() as $t ) {
					if ( ! empty( $t['status'] ) && 'active' === $t['status'] && ( $t['source'] ?? '' ) === 'abandoned_cart' ) {
						if ( isset( $t['filters']['abandoned_delay'] ) && '' !== (string) $t['filters']['abandoned_delay'] ) {
							$delay_minutes = intval( $t['filters']['abandoned_delay'] );
						}
						break;
					}
				}
			}
			self::process_abandoned_leads_sync( $delay_minutes );
		}

		/**
		 * Process in-progress checkout drafts into abandoned cart leads after delay (default 1 hour),
		 * and synchronize them into active Google Sheets.
		 *
		 * @param int $delay_minutes Minutes of inactivity before marking abandoned (0 = immediate).
		 * @return int Number of leads processed.
		 */
		public static function process_abandoned_leads_sync( $delay_minutes = 60 ) {
			if ( ! self::is_tracking_enabled() ) {
				return 0;
			}

			global $wpdb;

			// Cutoff time based on delay (0 = instant / immediate).
			$delay_seconds = max( 0, intval( $delay_minutes ) ) * 60;
			$cutoff        = function_exists( 'wp_date' ) ? wp_date( 'Y-m-d H:i:s', time() - $delay_seconds ) : gmdate( 'Y-m-d H:i:s', time() - $delay_seconds );

			// Find only in_progress leads that have crossed the inactivity cutoff.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$newly_abandoned_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE status = 'in_progress' AND updated_at <= %s ORDER BY id DESC LIMIT 500",
					$cutoff
				)
			);

			if ( empty( $newly_abandoned_ids ) ) {
				return 0;
			}

			$clean_ids    = array_map( 'intval', $newly_abandoned_ids );
			$placeholders = implode( ',', array_fill( 0, count( $clean_ids ), '%d' ) );

			// Mark only those newly expired drafts as abandoned.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}revsheet_abandoned_checkouts SET status = 'abandoned' WHERE id IN ({$placeholders})",
					$clean_ids
				)
			);

			// Query only the newly abandoned leads to sync (avoids re-syncing old leads every 5 mins).
			$abandoned_leads = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE id IN ({$placeholders}) ORDER BY id DESC",
					$clean_ids
				),
				ARRAY_A
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

			$instance = new self();
			$count    = 0;
			if ( ! empty( $abandoned_leads ) ) {
				foreach ( $abandoned_leads as $lead ) {
					$instance->sync_lead_to_active_sheets( $lead );
					$count++;
				}
			}

			return $count;
		}

		/**
		 * Realtime streaming of an abandoned checkout lead to all active Google Sheets.
		 *
		 * @param array $lead
		 * @return void
		 */
		protected function sync_lead_to_active_sheets( $lead ) {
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
				if ( ( $task['source'] ?? '' ) !== 'abandoned_cart' ) {
					continue;
				}

				$spreadsheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : ( $task['spreadsheet_id'] ?? '' ) );
				if ( empty( $spreadsheet_id ) ) {
					continue;
				}

				$tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Abandoned Leads';
				$cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

				// Check task filters
				$filters = ! empty( $task['filters'] ) ? ( is_array( $task['filters'] ) ? $task['filters'] : json_decode( $task['filters'], true ) ) : [];
				if ( ! empty( $filters['abandoned_require_phone'] ) && 'with_phone' === $filters['abandoned_require_phone'] ) {
					$clean_p = preg_replace( '/[^0-9]/', '', (string) ( $lead['phone'] ?? '' ) );
					if ( empty( $clean_p ) ) {
						continue; // Skip lead without phone if filter is strictly with_phone
					}
				}

				try {
					$sheet = new Sheet( $spreadsheet_id, $tab_name, $cred_id );
					$sheet->setSource( 'abandoned_cart' );

					// Get task mapping headers
					$headers = [];
					if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
						foreach ( $task['mapping'] as $m ) {
							if ( ! empty( $m['header'] ) ) {
								$headers[] = $m['header'];
							}
						}
					}
					if ( empty( $headers ) ) {
						$headers = Column::get_column_names( 'abandoned_cart' );
					}

					// Determine expected Lead ID column letter from task mapping (usually Column A)
					$expected_id_col = 'A';
					if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
						foreach ( array_values( $task['mapping'] ) as $col_idx => $m ) {
							$m_key = strtolower( trim( (string) ( $m['key'] ?? '' ) ) );
							$m_hdr = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) ( $m['header'] ?? ( $m['label'] ?? '' ) ) ) ) );
							if ( in_array( $m_key, [ 'id', 'lead_id' ], true ) || in_array( $m_hdr, [ 'id', 'lead_id' ], true ) ) {
								$expected_id_col = Sheet::get_column_letter( $col_idx + 1 );
								break;
							}
						}
					}

					// Check persistent Header & Row Index cache first (0 GET calls on cache hit!)
					$lead_id_val  = ! empty( $lead['id'] ) ? strval( $lead['id'] ) : '';
					$live_headers = $sheet->get_cached_headers();
					$row_number   = ( '' !== $lead_id_val ) ? $sheet->get_cached_row_index( $lead_id_val ) : false;

					if ( empty( $live_headers ) || ! $row_number ) {
						// Cache miss or new lead: fetch Row 1 headers + Lead ID column in ONE single batchGet call
						$batch        = $sheet->fetch_headers_and_id_column( $expected_id_col );
						$live_headers = $batch['headers'] ?? [];
						if ( empty( $live_headers ) ) {
							$sheet->sync_sheet_headers( $headers, false, 'abandoned_cart' );
						}
						$sheet_index = ( ! empty( $batch['id_values'] ) && function_exists( 'revsheet_format_index_number' ) ) ? revsheet_format_index_number( $batch['id_values'] ) : [];
						$row_number  = ( '' !== $lead_id_val && ! empty( $sheet_index ) && function_exists( 'revsheet_get_index_number_option' ) ) ? revsheet_get_index_number_option( $lead_id_val, $sheet_index ) : false;
					}

					$row_values = Column::extract_abandoned_cart_row_data( $lead, ! empty( $live_headers ) ? $live_headers : $headers );

					if ( $row_number ) {
						// Update existing lead row in place (never removes previous users' rows)
						$sheet->update_single_row_values( $row_number, [ $row_values ] );
					} else {
						// Append new row at bottom for this new lead and invalidate index cache
						$sheet->append_new_row( $row_values );
						$sheet->invalidate_sheet_cache();
					}

					if ( function_exists( 'revsheet_log_sync' ) ) {
						revsheet_log_sync(
							$task['id'],
							'realtime_abandoned_lead',
							'wp_to_sheet',
							'success',
							1,
							sprintf( 'Captured checkout draft for %s (WhatsApp: %s)', $lead['customer_name'] ?: 'Guest', $lead['phone'] ?: 'N/A' )
						);
					}
				} catch ( \Throwable $e ) {
					// Non-blocking catch
				}
			}
		}

		/**
		 * Hook when customer completes Block Checkout (Store API) to mark draft lead as completed.
		 *
		 * @param \WC_Order $order
		 * @return void
		 */
		public function handle_store_api_order_completed( $order ) {
			if ( $order && is_a( $order, 'WC_Order' ) ) {
				$this->handle_order_completed( $order->get_id(), [], $order );
			}
		}

		/**
		 * Hook when customer completes checkout to mark draft lead as completed.
		 *
		 * @param int       $order_id
		 * @param array     $posted_data
		 * @param \WC_Order $order
		 * @return void
		 */
		public function handle_order_completed( $order_id, $posted_data = [], $order = null ) {
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
			}
			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				return;
			}

			$phone = trim( (string) $order->get_billing_phone() );
			$email = trim( (string) $order->get_billing_email() );

			if ( empty( $phone ) && empty( $email ) ) {
				return;
			}

			global $wpdb;
			$table = $wpdb->prefix . 'revsheet_abandoned_checkouts';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				return;
			}

			$now = current_time( 'mysql' );

			// Find matching lead(s) in_progress or abandoned and mark completed
			if ( ! empty( $phone ) && ! empty( $email ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$matching_id = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE (phone = %s OR email = %s) AND status IN ('in_progress', 'abandoned') ORDER BY id DESC LIMIT 1",
						$phone,
						$email
					)
				);
				if ( $matching_id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->prefix}revsheet_abandoned_checkouts SET status = 'completed', order_id = %d, updated_at = %s WHERE (phone = %s OR email = %s) AND status IN ('in_progress', 'abandoned')",
							intval( $order_id ),
							$now,
							$phone,
							$email
						)
					);
				}
			} elseif ( ! empty( $phone ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$matching_id = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE phone = %s AND status IN ('in_progress', 'abandoned') ORDER BY id DESC LIMIT 1",
						$phone
					)
				);
				if ( $matching_id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->prefix}revsheet_abandoned_checkouts SET status = 'completed', order_id = %d, updated_at = %s WHERE phone = %s AND status IN ('in_progress', 'abandoned')",
							intval( $order_id ),
							$now,
							$phone
						)
					);
				}
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$matching_id = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE email = %s AND status IN ('in_progress', 'abandoned') ORDER BY id DESC LIMIT 1",
						$email
					)
				);
				if ( $matching_id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->prefix}revsheet_abandoned_checkouts SET status = 'completed', order_id = %d, updated_at = %s WHERE email = %s AND status IN ('in_progress', 'abandoned')",
							intval( $order_id ),
							$now,
							$email
						)
					);
				}
			}
		}

		/**
		 * Sync the completed lead status to Google Sheets on the WooCommerce Thank You page.
		 * Ensures checkout Place Order is never delayed or missed.
		 *
		 * @param int $order_id WooCommerce Order ID.
		 * @return void
		 */
		public function handle_thankyou_sync( $order_id ) {
			if ( ! $order_id || ! self::is_tracking_enabled() ) {
				return;
			}

			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				return;
			}

			if ( $order->get_meta( '_revsheet_abandoned_thankyou_synced', true ) ) {
				return;
			}

			// Ensure DB lead is marked completed if checkout hook hadn't run yet
			$this->handle_order_completed( $order_id, [], $order );

			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$completed_lead = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE order_id = %d AND status = 'completed' ORDER BY id DESC LIMIT 1",
					intval( $order_id )
				),
				ARRAY_A
			);

			if ( ! empty( $completed_lead ) ) {
				$this->sync_lead_to_active_sheets( $completed_lead );
				$order->update_meta_data( '_revsheet_abandoned_thankyou_synced', '1' );
				$order->save_meta_data();
			}
		}
	}

	new CheckoutTracker();
}
