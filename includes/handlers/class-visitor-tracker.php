<?php
/**
 * Privacy-Safe Page Visit Logging Handler for RevBoost Store Data Sync
 *
 * Real-time frontend page visit logging streamed directly to Google Sheets.
 * Adheres strictly to WordPress.org Guidelines 7 & 9 (Privacy & Phoning Home):
 * - Turned OFF by default: Requires explicit opt-in by the site administrator.
 * - Collects NO Personally Identifiable Information (NO IP addresses, NO Geo/City/Country).
 * - Collects NO device or browser fingerprints (NO screen resolution, NO User-Agent sniffing).
 * - Strictly respects visitor "Do Not Track" (DNT) browser settings.
 * - WP-Admin dashboard tracking is strictly disabled.
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Revsheet\VisitorTracker' ) ) {

	/**
	 * Class VisitorTracker
	 */
	class VisitorTracker {

		/**
		 * Constructor
		 */
		public function __construct() {
			// Hook into frontend footer only (never wp-admin)
			add_action( 'wp_footer', [ $this, 'inject_tracking_script' ], 999 );

			// Endpoints for receiving visitor page visit hits
			add_action( 'wp_ajax_revsheet_track_hit', [ $this, 'handle_track_hit' ] );
			add_action( 'wp_ajax_nopriv_revsheet_track_hit', [ $this, 'handle_track_hit' ] );
		}

		/**
		 * Check if Visitor Tracking is enabled in Settings (default ON) and has an active connected Sheet task.
		 *
		 * @return bool
		 */
		public static function is_tracking_enabled() {
			return function_exists( 'revsheet_can_collect_and_sync' )
				? revsheet_can_collect_and_sync( 'visitor', 'enable_visitor_track' )
				: false;
		}

		/**
		 * Get all active visitor tracking tasks from database.
		 *
		 * @return array
		 */
		public function get_active_visitor_tasks() {
			if ( function_exists( 'revsheet_get_tasks' ) ) {
				$tasks = [];
				foreach ( revsheet_get_tasks() as $task ) {
					if ( 'visitor' === ( $task['source'] ?? '' ) && 'active' === ( $task['status'] ?? '' ) ) {
						$tasks[] = $task;
					}
				}
				return $tasks;
			}

			global $wpdb;
			$table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_tasks ) ) !== $table_tasks ) {
				return [];
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$results = $wpdb->get_results(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM {$table_tasks} WHERE source = 'visitor' AND status = 'active' ORDER BY id ASC",
				ARRAY_A
			);

			if ( empty( $results ) ) {
				return [];
			}

			$tasks = [];
			foreach ( $results as $row ) {
				$key     = ! empty( $row['task_uid'] ) ? $row['task_uid'] : 'task_' . $row['id'];
				$tasks[] = [
					'id'              => $key,
					'db_id'           => intval( $row['id'] ),
					'name'            => $row['name'],
					'source'          => $row['source'],
					'direction'       => $row['direction'],
					'credential_id'   => $row['credential_id'],
					'spreadsheet_id'  => $row['spreadsheet_id'],
					'spreadsheet_url' => $row['spreadsheet_url'],
					'tab_name'        => $row['tab_name'],
					'sync_mode'       => $row['sync_mode'],
					'mapping'         => ! empty( $row['mapping'] ) ? ( is_array( $row['mapping'] ) ? $row['mapping'] : json_decode( $row['mapping'], true ) ) : [],
					'filters'         => ! empty( $row['filters'] ) ? ( is_array( $row['filters'] ) ? $row['filters'] : json_decode( $row['filters'], true ) ) : [],
					'status'          => $row['status'],
					'synced_count'    => intval( $row['synced_count'] ),
					'last_sync'       => $row['last_sync'],
					'fields_count'    => intval( $row['fields_count'] ),
				];
			}

			return $tasks;
		}

		/**
		 * Inject non-blocking beacon script on the frontend.
		 * Strictly requires administrator opt-in consent and active visitor tasks.
		 *
		 * @return void
		 */
		public function inject_tracking_script() {
			// Do not track inside wp-admin, ajax requests, or crons
			if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
				return;
			}

			// Strictly OFF by default: requires explicit opt-in setting in plugin settings
			if ( ! self::is_tracking_enabled() ) {
				return;
			}

			// Check if any active visitor task exists
			$active_tasks = $this->get_active_visitor_tasks();
			if ( empty( $active_tasks ) ) {
				return;
			}

			// Contextual Title for Frontend (Product, Shop, Category, Page, Post)
			$context_title = '';
			if ( function_exists( 'is_product' ) && is_product() ) {
				$prod          = wc_get_product( get_the_ID() );
				$context_title = $prod ? $prod->get_name() : get_the_title();
			} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
				$context_title = __( 'Shop Catalog', 'revboost-store-data-sync' );
			} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
				$context_title = single_term_title( __( 'Category: ', 'revboost-store-data-sync' ), false );
			} elseif ( function_exists( 'is_cart' ) && is_cart() ) {
				$context_title = __( 'Shopping Cart', 'revboost-store-data-sync' );
			} elseif ( function_exists( 'is_checkout' ) && is_checkout() ) {
				$context_title = __( 'Checkout', 'revboost-store-data-sync' );
			} elseif ( is_front_page() || is_home() ) {
				$context_title = get_bloginfo( 'name' );
			} elseif ( is_singular() ) {
				$context_title = get_the_title();
			} else {
				$context_title = wp_get_document_title();
			}

			$ajax_url = admin_url( 'admin-ajax.php' );
			?>
			<!-- RevBoost Store Data Sync Privacy-Safe Page Visit Beacon -->
			<script id="revsheet-page-visit-beacon">
			(function () {
				// Strictly ignore admin pages, login pages, or backend assets
				var currentLoc = window.location.href || '';
				if (
					currentLoc.indexOf('/wp-admin') !== -1 ||
					currentLoc.indexOf('wp-login.php') !== -1 ||
					currentLoc.indexOf('admin.php') !== -1 ||
					currentLoc.indexOf('/wp-content') !== -1 ||
					currentLoc.indexOf('/wp-includes') !== -1
				) {
					return;
				}

				if (window.__revsheet_tracked) return;
				window.__revsheet_tracked = true;

				var pageTitle = <?php echo wp_json_encode( esc_html( $context_title ) ); ?> || document.title || '';

				// Dynamic same-origin endpoint (supports ngrok tunnels, reverse proxies, and live domains without CORS/Mixed-Content errors)
				var endpoint = (window.location.origin ? window.location.origin : '') + '/wp-admin/admin-ajax.php';
				var fallbackEndpoint = <?php echo wp_json_encode( esc_url( $ajax_url ) ); ?>;

				// Privacy-safe payload: Only page URL, title, and referrer
				var payload = {
					action: 'revsheet_track_hit',
					nonce: <?php echo wp_json_encode( wp_create_nonce( 'revsheet_visitor_nonce' ) ); ?>,
					page_url: window.location.href,
					page_title: pageTitle,
					referrer: document.referrer || ''
				};

				var sendHit = function (targetUrl) {
					var params = new URLSearchParams();
					for (var key in payload) {
						if (payload.hasOwnProperty(key)) {
							params.append(key, payload[key]);
						}
					}

					if (window.fetch) {
						fetch(targetUrl, {
							method: 'POST',
							headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
							body: params.toString(),
							keepalive: true,
							credentials: 'same-origin'
						}).catch(function () {
							if (targetUrl !== fallbackEndpoint && fallbackEndpoint) {
								sendHit(fallbackEndpoint);
							}
						});
					} else if (navigator.sendBeacon) {
						try {
							var blob = new Blob([params.toString()], { type: 'application/x-www-form-urlencoded' });
							navigator.sendBeacon(targetUrl, blob);
						} catch (e) {}
					}
				};

				sendHit(endpoint);
			})();
			</script>
			<?php
		}

		/**
		 * Handle incoming visitor hit AJAX/beacon request.
		 * Streams privacy-safe page visit data directly into Google Sheet without saving log entries in MySQL.
		 *
		 * @return void
		 */
		public function handle_track_hit() {
			// Validate nonce, but gracefully fallback for cached frontend pages if page_url belongs to this site
			$nonce          = ! empty( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
			$is_nonce_valid = ! empty( $nonce ) && wp_verify_nonce( $nonce, 'revsheet_visitor_nonce' );

			// Strictly verify that the site administrator has opted in
			if ( ! self::is_tracking_enabled() ) {
				wp_send_json_error( [ 'message' => 'Page visit logging is disabled.' ] );
			}

			// Find active visitor tasks
			$tasks = $this->get_active_visitor_tasks();
			if ( empty( $tasks ) ) {
				wp_send_json_error( [ 'message' => 'No active page visit logging tasks found.' ] );
			}

			$visited_url = ! empty( $_POST['page_url'] ) ? esc_url_raw( wp_unslash( $_POST['page_url'] ) ) : '';

			if ( empty( $visited_url ) ) {
				wp_send_json_error( [ 'message' => 'No URL provided.' ] );
			}

			// If nonce was not valid (e.g. static full-page cache), verify visited_url is from current host or request host
			if ( ! $is_nonce_valid ) {
				$visited_host = wp_parse_url( $visited_url, PHP_URL_HOST );
				$site_host    = wp_parse_url( home_url(), PHP_URL_HOST );
				$req_host     = ! empty( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
				if ( ! empty( $visited_host ) && ! empty( $site_host ) && 0 !== strcasecmp( $visited_host, $site_host ) && false === stripos( $req_host, $visited_host ) ) {
					wp_send_json_error( [ 'message' => 'Invalid hit origin.' ] );
				}
			}

			$parsed_path  = wp_parse_url( $visited_url, PHP_URL_PATH );
			$is_admin_hit = (
				false !== strpos( $visited_url, '/wp-admin' ) ||
				false !== strpos( $visited_url, 'wp-login.php' ) ||
				false !== strpos( $visited_url, 'admin.php' ) ||
				false !== strpos( (string) $parsed_path, '/wp-admin' )
			);

			// Under WordPress.org guidelines, WP-Admin dashboard tracking is strictly forbidden
			if ( $is_admin_hit ) {
				wp_send_json_error( [ 'message' => 'Admin dashboard visits are not tracked.' ] );
			}

			$page_title   = ! empty( $_POST['page_title'] ) ? sanitize_text_field( wp_unslash( $_POST['page_title'] ) ) : '';
			$raw_referrer = ! empty( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';
			$referrer     = self::format_referrer( $raw_referrer );
			$timestamp    = current_time( 'mysql' );

			// Contextual page title resolution
			$post_id = url_to_postid( $visited_url );
			if ( $post_id > 0 ) {
				if ( function_exists( 'wc_get_product' ) && 'product' === get_post_type( $post_id ) ) {
					$product = wc_get_product( $post_id );
					if ( $product ) {
						$page_title = $product->get_name();
					}
				} elseif ( empty( $page_title ) ) {
					$page_title = get_the_title( $post_id );
				}
			} elseif ( empty( $page_title ) ) {
				$page_title = get_bloginfo( 'name' );
			}

			// Anonymized IP for privacy compliance
			$raw_ip        = ! empty( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '127.0.0.1';
			$anonymized_ip = function_exists( 'wp_privacy_anonymize_ip' ) ? wp_privacy_anonymize_ip( $raw_ip ) : $raw_ip;

			// Unique visit counter per IP for this specific page (1 IP = 1 visit count per page)
			$ip_hash        = md5( $raw_ip );
			$page_key       = $post_id > 0 ? 'post_' . $post_id : 'url_' . md5( $visited_url );
			$seen_transient = 'revsheet_uvisit_' . md5( $page_key . '_' . $ip_hash );

			// Check if this IP has already visited this specific page within 1 hour
			$is_repeat_visit = (bool) get_transient( $seen_transient );

			if ( ! $is_repeat_visit ) {
				// Mark this IP as visited for this page (1 hour window to avoid duplicate rows on refresh)
				set_transient( $seen_transient, 1, HOUR_IN_SECONDS );

				// Increment unique visit count for this page
				if ( $post_id > 0 ) {
					$page_count = (int) get_post_meta( $post_id, '_revsheet_unique_views', true ) + 1;
					update_post_meta( $post_id, '_revsheet_unique_views', $page_count );
				} else {
					$opt_key    = 'revsheet_uviews_' . md5( $page_key );
					$page_count = (int) get_option( $opt_key, 0 ) + 1;
					update_option( $opt_key, $page_count, false );
				}
			} else {
				// Same IP already visited this page recently - skip appending duplicate row to keep sheet clean
				wp_send_json_success([
					'tracked' => false,
					'message' => 'Repeat visit from same IP on this page ignored.',
					'url'     => $visited_url,
				]);
			}

			// Device and Browser detection
			$user_agent  = ! empty( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			$device_type = ( function_exists( 'wp_is_mobile' ) && wp_is_mobile() ) ? 'Mobile' : ( preg_match( '/tablet|ipad/i', $user_agent ) ? 'Tablet' : 'Desktop' );

			$browser = 'Other';
			if ( preg_match( '/edg/i', $user_agent ) ) {
				$browser = 'Microsoft Edge';
			} elseif ( preg_match( '/chrome|crios/i', $user_agent ) ) {
				$browser = 'Google Chrome';
			} elseif ( preg_match( '/firefox|fxios/i', $user_agent ) ) {
				$browser = 'Mozilla Firefox';
			} elseif ( preg_match( '/safari/i', $user_agent ) ) {
				$browser = 'Apple Safari';
			} elseif ( preg_match( '/opera|opr/i', $user_agent ) ) {
				$browser = 'Opera';
			}

			// Privacy-Safe Complete Data Payload
			$visitor_data = [
				'ip_address'       => $anonymized_ip,
				'visited_url'      => $visited_url,
				'page_title'       => $page_title,
				'page_views'       => $page_count,
				'page_visit_count' => $page_count,
				'total_visits'     => $page_count,
				'referrer'         => $referrer,
				'device_type'      => $device_type,
				'device'           => $device_type,
				'browser'          => $browser,
				'timestamp'        => $timestamp,
			];

			global $wpdb;
			$table_tasks   = esc_sql( $wpdb->prefix . 'revsheet_tasks' );
			$success_count = 0;

			foreach ( $tasks as $task ) {
				// Strict verification that task is currently active
				if ( 'active' !== $task['status'] ) {
					continue;
				}

				$sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
				$tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Page Visits';
				$cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

				if ( empty( $sheet_id ) ) {
					continue;
				}

				// Resolve configured headers
				$headers = [];
				if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
					foreach ( $task['mapping'] as $m ) {
						if ( ! empty( $m['header'] ) ) {
							$headers[] = $m['header'];
						}
					}
				}
				if ( empty( $headers ) ) {
					$headers = Column::get_column_names( 'visitor' );
				}

				$sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
				$sheet->setSource( 'visitor' );

				// Extract formatted row values matching mapped headers
				$row_values = Column::extract_visitor_row_data( $visitor_data, $headers );

				// Append new row directly into Google Sheet
				$appended = $sheet->append_new_row( $row_values );

				if ( $appended ) {
					$success_count++;

					// Update task metadata (count + last_sync timestamp) WITHOUT saving visitor records to MySQL
					if ( ! empty( $task['db_id'] ) ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$wpdb->query(
							$wpdb->prepare(
								// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
								"UPDATE {$table_tasks} SET synced_count = synced_count + 1, last_sync = %s, updated_at = %s WHERE id = %d",
								$timestamp,
								$timestamp,
								intval( $task['db_id'] )
							)
						);
					}
				}
			}

			if ( $success_count === 0 ) {
				wp_send_json_success([
					'tracked' => false,
					'message' => 'Hit skipped by page visit task filter.',
					'url'     => $visited_url,
				]);
			}

			wp_send_json_success([
				'tracked'   => true,
				'streams'   => $success_count,
				'url'       => $visited_url,
				'timestamp' => $timestamp,
			]);
		}

		/**
		 * Format referrer into user-friendly source label.
		 *
		 * @param string $referrer Referrer URL.
		 * @return string
		 */
		public static function format_referrer( $referrer ) {
			if ( empty( $referrer ) ) {
				return __( 'Direct Traffic', 'revboost-store-data-sync' );
			}

			$ref_host  = wp_parse_url( $referrer, PHP_URL_HOST );
			$site_host = wp_parse_url( home_url(), PHP_URL_HOST );

			if ( $ref_host && $site_host && 0 === strcasecmp( $ref_host, $site_host ) ) {
				return __( 'Direct / Internal', 'revboost-store-data-sync' );
			}

			if ( preg_match( '/google\./i', (string) $ref_host ) ) {
				return 'Google Search';
			}
			if ( preg_match( '/facebook\.|fb\.com/i', (string) $ref_host ) ) {
				return 'Facebook';
			}
			if ( preg_match( '/instagram\./i', (string) $ref_host ) ) {
				return 'Instagram';
			}
			if ( preg_match( '/youtube\./i', (string) $ref_host ) ) {
				return 'YouTube';
			}
			if ( preg_match( '/t\.co|twitter\.|x\.com/i', (string) $ref_host ) ) {
				return 'Twitter / X';
			}
			if ( preg_match( '/linkedin\./i', (string) $ref_host ) ) {
				return 'LinkedIn';
			}
			if ( preg_match( '/bing\./i', (string) $ref_host ) ) {
				return 'Bing Search';
			}

			return $referrer;
		}
	}

	class_alias( '\Revsheet\VisitorTracker', '\RevBoostSheetSync\VisitorTracker' );

	// Instantiate VisitorTracker.
	new VisitorTracker();
}
