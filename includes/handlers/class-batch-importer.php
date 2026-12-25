<?php
/**
 * Universal Importer & Exporter for RevBoost Store Data Sync
 *
 * Imports data from ANY Google Sheet into WordPress Products, Orders, Users, and Posts.
 * Uses WordPress native functions for retrieval/export, and custom high-speed functions
 * for fast database updates.
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );

if ( ! class_exists( '\Revsheet\Importer' ) ) {

	/**
	 * Class Importer
	 */
	class Importer {

		/**
		 * Constructor
		 */
		public function __construct() {
			// Hook AJAX endpoints
			add_action( 'wp_ajax_revsheet_import_preview', [ $this, 'ajax_preview_sheet' ] );
			add_action( 'wp_ajax_revsheet_import_batch', [ $this, 'ajax_import_batch' ] );
			add_action( 'wp_ajax_revsheet_export_data', [ $this, 'ajax_export_data' ] );
			add_action( 'wp_ajax_revsheet_batch_export_orders', [ $this, 'ajax_batch_export_orders' ] );
			add_action( 'wp_ajax_revsheet_batch_export_products', [ $this, 'ajax_batch_export_products' ] );
			add_action( 'wp_ajax_revsheet_batch_export_users', [ $this, 'ajax_batch_export_users' ] );
			add_action( 'wp_ajax_revsheet_batch_export_posts', [ $this, 'ajax_batch_export_posts' ] );
		}

		/**
		 * AJAX: Fetch sheet headers and first 4 rows to preview and auto-map
		 * Scaled for 100,000+ rows: fetches ONLY sample rows (A1:ZZ5) and row count without loading entire dataset into memory.
		 */
		public function ajax_preview_sheet() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			$url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
			$tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Sheet1';
			$source    = isset( $_POST['sync_source'] ) ? sanitize_key( $_POST['sync_source'] ) : 'product';
			$cred_id   = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';

			if ( empty( $url_or_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Please enter a valid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
			}

			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			if ( empty( $sheet_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Could not extract a valid Google Spreadsheet ID from the URL.', 'revboost-store-data-sync' ) ] );
			}

			// 1. Fetch lightweight preview (headers + 4 sample rows) and total row count (No memory overload)
			$preview_data = self::fetch_sheet_preview_data( $url_or_id, $tab_name, $cred_id );

			if ( empty( $preview_data ) || ! is_array( $preview_data ) || empty( $preview_data['headers'] ) ) {
				wp_send_json_error( [
					'message'    => __( 'Unable to access sheet. Please verify your Google Sheet is shared with "Anyone with the link can view", or select a valid Google Service Account if using a private sheet.', 'revboost-store-data-sync' ),
					'error_code' => 'AUTH_FAILED',
				] );
			}

			$headers     = $preview_data['headers'];
			$sample_rows = $preview_data['sample_rows'];
			$total_rows  = max( count( $sample_rows ), (int) ( $preview_data['total_rows'] ?? count( $sample_rows ) ) );

			// Get target fields for this source from Column model
			$target_fields = Column::get_columns( $source );

			// Compute intelligent auto-mapping
			$mapping_suggestions = [];
			foreach ( $headers as $index => $header_text ) {
				$matched_field = self::auto_match_field( $header_text, $target_fields, $source );
				$mapping_suggestions[ $index ] = $matched_field;
			}

			// Reset transient caches for a fresh import session
			delete_transient( 'revsheet_parent_map_' . md5( $sheet_id ) );
			delete_transient( 'revsheet_pending_vars_' . md5( $sheet_id ) );

			// Cache ONLY metadata (lightweight, ~500 bytes instead of 100,000 rows in RAM!)
			set_transient( 'revsheet_import_meta_' . md5( $sheet_id . '_' . $tab_name ), [
				'headers'             => $headers,
				'total_rows'          => $total_rows,
				'mapping_suggestions' => $mapping_suggestions,
				'source'              => $source,
				'tab_name'            => $tab_name,
				'spreadsheet_id'      => $sheet_id,
			], 3600 );

			/* translators: 1: total rows count, 2: columns count, 3: tab name */
			$message = sprintf( __( 'Connected successfully! Found %1$d data rows and %2$d columns in tab "%3$s".', 'revboost-store-data-sync' ), $total_rows, count( $headers ), esc_html( $tab_name ) );

			wp_send_json_success( [
				'message'             => $message,
				'spreadsheet_id'      => $sheet_id,
				'tab_name'            => $tab_name,
				'headers'             => $headers,
				'sample_rows'         => $sample_rows,
				'total_rows'          => $total_rows,
				'parent_count'        => $total_rows,
				'variation_count'     => 0,
				'target_fields'       => $target_fields,
				'mapping_suggestions' => $mapping_suggestions,
				'available_tabs'      => [ $tab_name ],
			] );
		}

		/**
		 * Parse raw CSV body string into rows array using in-memory stream.
		 *
		 * @param string $csv_body Raw CSV response body.
		 * @return array
		 */
		public static function parse_csv_stream( $csv_body ) {
			$rows = [];
			if ( empty( $csv_body ) ) {
				return $rows;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Using in-memory php://memory stream for CSV parsing.
			$handle = fopen( 'php://memory', 'r+' );
			if ( false !== $handle ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writing in-memory stream.
				fwrite( $handle, $csv_body );
				rewind( $handle );
				while ( ( $row = fgetcsv( $handle ) ) !== false ) {
					while ( ! empty( $row ) && '' === end( $row ) ) {
						array_pop( $row );
					}
					if ( ! empty( $row ) ) {
						$rows[] = $row;
					}
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing in-memory stream.
				fclose( $handle );
			}

			return $rows;
		}

		/**
		 * Fetch sheet preview sample rows (A1:ZZ5) and total row count without loading entire dataset into memory.
		 * Designed to handle 100,000+ rows effortlessly with near-zero memory footprint.
		 *
		 * @param string $url_or_id Google Sheet URL or ID.
		 * @param string $tab_name  Tab name.
		 * @param string $cred_id   Optional credential ID for private sheets.
		 * @return array|false Preview data array or false on failure.
		 */
		public static function fetch_sheet_preview_data( $url_or_id, $tab_name = 'Sheet1', $cred_id = '' ) {
			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			if ( empty( $sheet_id ) ) {
				return false;
			}

			$clean_tab = ! empty( $tab_name ) ? trim( $tab_name ) : 'Sheet1';

			// 1. Primary Public Google Sheet CSV slice by exact tab name via GViz (headers=1 preserves all header names even on numeric columns)
			$gviz_url = "https://docs.google.com/spreadsheets/d/{$sheet_id}/gviz/tq?tqx=out:csv&headers=1&sheet=" . rawurlencode( $clean_tab ) . '&range=A1:ZZ5';
			$gviz_res = wp_remote_get( $gviz_url, [
				'timeout'     => 15,
				'redirection' => 5,
				'sslverify'   => false,
				'headers'     => [
					'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)',
				],
			] );

			$preview_rows = [];
			if ( ! is_wp_error( $gviz_res ) && 200 === wp_remote_retrieve_response_code( $gviz_res ) ) {
				$body = wp_remote_retrieve_body( $gviz_res );
				if ( ! empty( $body ) && false === stripos( $body, '<!DOCTYPE html>' ) && false === stripos( $body, 'accounts.google.com' ) ) {
					$preview_rows = self::parse_csv_stream( $body );
				}
			}

			// Fallback: Direct CSV export when gid is explicitly present in URL
			if ( empty( $preview_rows ) && preg_match( '/[#?&]gid=([0-9]+)/', $url_or_id, $gid_matches ) ) {
				$preview_url = "https://docs.google.com/spreadsheets/d/{$sheet_id}/export?format=csv&gid=" . $gid_matches[1] . '&range=A1:ZZ5';
				$response    = wp_remote_get( $preview_url, [
					'timeout'     => 15,
					'redirection' => 5,
					'sslverify'   => false,
					'headers'     => [
						'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)',
					],
				] );
				if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
					$body = wp_remote_retrieve_body( $response );
					if ( ! empty( $body ) && false === stripos( $body, '<!DOCTYPE html>' ) && false === stripos( $body, 'accounts.google.com' ) ) {
						$preview_rows = self::parse_csv_stream( $body );
					}
				}
			}

			// Fallback: Private sheet via Google Service Account API v4
			if ( empty( $preview_rows ) && ! empty( $cred_id ) ) {
				try {
					$sheet    = new Sheet( $sheet_id, $clean_tab, $cred_id );
					$api_rows = $sheet->get_values( 'A1:ZZ5', 'ROWS', $clean_tab );
					if ( is_array( $api_rows ) && ! empty( $api_rows ) ) {
						$preview_rows = $api_rows;
					}
				} catch ( \Throwable $e ) {
					// Fallback failed
				}
			}

			if ( empty( $preview_rows ) ) {
				return false;
			}

			$headers     = isset( $preview_rows[0] ) ? $preview_rows[0] : [];
			$sample_rows = array_slice( $preview_rows, 1 );

			// 2. Fetch Total Row Count fast via GViz Query API (select count(A))
			$total_rows = 0;
			$count_url  = "https://docs.google.com/spreadsheets/d/{$sheet_id}/gviz/tq?tqx=out:csv&sheet=" . rawurlencode( $clean_tab ) . '&tq=' . rawurlencode( 'select count(A)' );
			$count_res  = wp_remote_get( $count_url, [
				'timeout'     => 15,
				'redirection' => 5,
				'sslverify'   => false,
				'headers'     => [
					'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)',
				],
			] );

			if ( ! is_wp_error( $count_res ) && 200 === wp_remote_retrieve_response_code( $count_res ) ) {
				$c_body = trim( (string) wp_remote_retrieve_body( $count_res ) );
				$lines  = preg_split( '/[\r\n]+/', $c_body );
				foreach ( $lines as $line ) {
					$clean_line = trim( trim( $line ), '"' );
					if ( is_numeric( $clean_line ) ) {
						$total_rows = (int) $clean_line;
						break;
					}
				}
			}

			// Fallback: Check Service Account API if available
			if ( $total_rows <= 0 && ! empty( $cred_id ) ) {
				try {
					$sheet = new Sheet( $sheet_id, $clean_tab, $cred_id );
					$col_a = $sheet->get_values( 'A:A', 'ROWS', $clean_tab );
					if ( is_array( $col_a ) ) {
						$total_rows = max( 0, count( $col_a ) - 1 );
					}
				} catch ( \Throwable $e ) {
					//
				}
			}

			if ( $total_rows <= 0 ) {
				$total_rows = count( $sample_rows );
			}

			return [
				'headers'     => $headers,
				'sample_rows' => $sample_rows,
				'total_rows'  => $total_rows,
			];
		}

		/**
		 * Fetch a single batch of rows directly from Google Sheet range A{start}:ZZ{end}.
		 * Loads ONLY the requested slice into memory, guaranteeing no PHP memory exhaustion even with 100,000+ rows.
		 *
		 * @param string $url_or_id  Google Sheet URL or ID.
		 * @param string $tab_name   Tab name.
		 * @param int    $start_row  Starting row number (1-based, e.g. 2 for first data row).
		 * @param int    $batch_size Number of rows to fetch (e.g. 200).
		 * @param string $cred_id    Optional credential ID.
		 * @return array Array of row arrays.
		 */
		public static function fetch_sheet_batch_rows( $url_or_id, $tab_name = 'Sheet1', $start_row = 2, $batch_size = 200, $cred_id = '' ) {
			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			if ( empty( $sheet_id ) ) {
				return [];
			}

			$clean_tab  = ! empty( $tab_name ) ? trim( $tab_name ) : 'Sheet1';
			$start_row  = max( 2, (int) $start_row );
			$batch_size = max( 5, min( 500, (int) $batch_size ) );
			$end_row    = $start_row + $batch_size - 1;
			$range      = "A{$start_row}:ZZ{$end_row}";

			// 1. Primary Public Google Sheet CSV slice by exact tab name via GViz query (headers=1 + limit/offset preserves mixed-type columns)
			$gviz_offset = max( 0, $start_row - 2 );
			$tq_query    = "limit {$batch_size} offset {$gviz_offset}";
			$gviz_url    = "https://docs.google.com/spreadsheets/d/{$sheet_id}/gviz/tq?tqx=out:csv&headers=1&sheet=" . rawurlencode( $clean_tab ) . '&tq=' . rawurlencode( $tq_query );
			$gviz_res = wp_remote_get( $gviz_url, [
				'timeout'     => 25,
				'redirection' => 5,
				'sslverify'   => false,
				'headers'     => [
					'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)',
				],
			] );

			$rows = [];
			if ( ! is_wp_error( $gviz_res ) && 200 === wp_remote_retrieve_response_code( $gviz_res ) ) {
				$body = wp_remote_retrieve_body( $gviz_res );
				if ( ! empty( $body ) && false === stripos( $body, '<!DOCTYPE html>' ) && false === stripos( $body, 'accounts.google.com' ) ) {
					$parsed = self::parse_csv_stream( $body );
					if ( ! empty( $parsed ) ) {
						// First row returned by GViz headers=1 is always the header row; drop it to return pure data rows
						array_shift( $parsed );
						$rows = $parsed;
					}
				}
			}

			// Fallback: Direct CSV export when gid is explicitly present in URL
			if ( empty( $rows ) && preg_match( '/[#?&]gid=([0-9]+)/', $url_or_id, $gid_matches ) ) {
				$batch_url = "https://docs.google.com/spreadsheets/d/{$sheet_id}/export?format=csv&gid=" . $gid_matches[1] . '&range=' . $range;
				$response  = wp_remote_get( $batch_url, [
					'timeout'     => 25,
					'redirection' => 5,
					'sslverify'   => false,
					'headers'     => [
						'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)',
					],
				] );
				if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
					$body = wp_remote_retrieve_body( $response );
					if ( ! empty( $body ) && false === stripos( $body, '<!DOCTYPE html>' ) && false === stripos( $body, 'accounts.google.com' ) ) {
						$rows = self::parse_csv_stream( $body );
					}
				}
			}

			// Fallback: Private sheet via Google Service Account API v4
			if ( empty( $rows ) && ! empty( $cred_id ) ) {
				try {
					$sheet    = new Sheet( $sheet_id, $clean_tab, $cred_id );
					$api_rows = $sheet->get_values( $range, 'ROWS', $clean_tab );
					if ( is_array( $api_rows ) && ! empty( $api_rows ) ) {
						$rows = $api_rows;
					}
				} catch ( \Throwable $e ) {
					// Fallback failed
				}
			}

			return $rows;
		}

		/**
		 * Fetch sheet data rows from Google Sheet CSV export stream
		 * Uses a single, direct, high-speed HTTP request (No double GET).
		 *
		 * @param string $url_or_id Google Sheet URL or ID.
		 * @param string $tab_name  Tab name.
		 * @param string $cred_id   Optional credential ID.
		 * @return array|false Array of row arrays on success, false on failure.
		 */
		public static function fetch_sheet_data_rows( $url_or_id, $tab_name = 'Sheet1', $cred_id = '' ) {
			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			if ( empty( $sheet_id ) ) {
				return false;
			}

			// 1. Direct single Google Sheet Export URL
			if ( false !== stripos( $url_or_id, '/export?format=csv' ) ) {
				$export_url = $url_or_id;
				if ( ! empty( $tab_name ) && false === stripos( $export_url, 'sheet=' ) ) {
					$export_url .= '&sheet=' . rawurlencode( $tab_name );
				}
			} else {
				$export_url = "https://docs.google.com/spreadsheets/d/{$sheet_id}/export?format=csv";
				if ( ! empty( $tab_name ) ) {
					$export_url .= '&sheet=' . rawurlencode( $tab_name );
				} elseif ( preg_match( '/[#?&]gid=([0-9]+)/', $url_or_id, $gid_matches ) ) {
					$export_url .= '&gid=' . $gid_matches[1];
				}
			}

			// Single fast HTTP request
			$response = wp_remote_get( $export_url, [
				'timeout'     => 25,
				'redirection' => 5,
				'sslverify'   => false,
				'headers'     => [
					'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)',
				],
			] );

			if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
				$body = wp_remote_retrieve_body( $response );
				if ( ! empty( $body ) && false === stripos( $body, '<!DOCTYPE html>' ) && false === stripos( $body, 'accounts.google.com' ) ) {
					$rows   = [];
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Using memory stream for CSV parsing.
					$handle = fopen( 'php://memory', 'r+' );
					if ( false !== $handle ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
						fwrite( $handle, $body );
						rewind( $handle );
						while ( ( $row = fgetcsv( $handle ) ) !== false ) {
							while ( ! empty( $row ) && '' === end( $row ) ) {
								array_pop( $row );
							}
							if ( ! empty( $row ) ) {
								$rows[] = $row;
							}
						}
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
						fclose( $handle );
					}

					if ( ! empty( $rows ) ) {
						return $rows;
					}
				}
			}

			// 2. Fallback: Only if private sheet and Service Account credentials are provided
			if ( ! empty( $cred_id ) ) {
				try {
					$sheet = new Sheet( $sheet_id, ( ! empty( $tab_name ) ? $tab_name : 'Sheet1' ), $cred_id );
					$test  = $sheet->test_connection();
					if ( ! empty( $test['success'] ) ) {
						$api_rows = $sheet->get_values( 'A1:ZZ10000', 'ROWS', $tab_name );
						if ( is_array( $api_rows ) && ! empty( $api_rows ) ) {
							return $api_rows;
						}
					}
				} catch ( \Throwable $e ) {
					// Fallback failed
				}
			}

			return false;
		}

		/**
		 * Helper to auto-match a sheet header string with WordPress/WooCommerce field keys
		 *
		 * @param string $header_text Raw header text from sheet row 1.
		 * @param array  $fields      Available target fields.
		 * @param string $source      Data source.
		 * @return string|null Matched field key or null.
		 */
		protected static function auto_match_field( $header_text, $fields, $source = 'product' ) {
			$clean = strtolower( trim( preg_replace( '/[^a-zA-Z0-9]/', '', (string) $header_text ) ) );

			// Direct key match
			foreach ( $fields as $field_key => $field_info ) {
				$field_clean = strtolower( trim( preg_replace( '/[^a-zA-Z0-9]/', '', $field_key ) ) );
				$label_clean = strtolower( trim( preg_replace( '/[^a-zA-Z0-9]/', '', $field_info['label'] ) ) );

				if ( $clean === $field_clean || $clean === $label_clean ) {
					return $field_key;
				}
			}

			// Comprehensive synonyms across all entity types
			$synonyms = [
				// Product fields
				'sku'            => [ 'sku', 'skucode', 'barcode', 'productsku', 'itemsku' ],
				'id'             => [ 'id', 'productid', 'orderid', 'userid', 'postid' ],
				'title'          => [ 'title', 'name', 'productname', 'itemname', 'articletitle', 'posttitle', 'heading' ],
				'regular_price'  => [ 'price', 'regularprice', 'cost', 'retailprice', 'priceusd', 'mrp', 'baseprice' ],
				'sale_price'     => [ 'saleprice', 'discountprice', 'specialprice', 'offerprice' ],
				'stock'          => [ 'stock', 'qty', 'quantity', 'stockqty', 'inventory', 'stockamount', 'units', 'stockstatus', 'instock', 'availability', 'instockstatus' ],
				'stock_quantity' => [ 'stock', 'qty', 'quantity', 'stockqty', 'inventory', 'stockamount', 'units' ],
				'stock_status'   => [ 'stockstatus', 'instock', 'availability', 'instockstatus' ],
				'post_status'    => [ 'status', 'poststatus', 'productstatus', 'publicationstatus', 'state' ],
				'categories'     => [ 'category', 'categories', 'cat', 'cats', 'taxonomy' ],
				'tags'           => [ 'tag', 'tags', 'producttags', 'keywords' ],
				'image_url'      => [ 'image', 'imageurl', 'featuredimage', 'photo', 'picture', 'thumbnail', 'img' ],
				// Order fields
				'order_id'       => [ 'orderid', 'id' ],
				'order_number'   => [ 'ordernumber', 'orderno', 'order' ],
				'status'         => [ 'status', 'orderstatus', 'poststatus', 'state' ],
				'customer_name'  => [ 'customer', 'customername', 'fullname', 'name', 'billingname', 'client' ],
				'customer_email' => [ 'email', 'customeremail', 'useremail', 'billingemail' ],
				'customer_phone' => [ 'phone', 'telephone', 'mobile', 'cell', 'billingphone', 'contact' ],
				'payment_method' => [ 'payment', 'paymentmethod', 'gateway', 'paymentgateway' ],
				'total_amount'   => [ 'total', 'totalamount', 'orderprice', 'ordertotal', 'grandtotal', 'amount' ],
				// User fields
				'user_id'        => [ 'userid', 'id' ],
				'user_login'     => [ 'username', 'login', 'userlogin', 'user' ],
				'user_email'     => [ 'email', 'useremail', 'customeremail' ],
				'display_name'   => [ 'displayname', 'fullname', 'name' ],
				'first_name'     => [ 'firstname', 'fname' ],
				'last_name'      => [ 'lastname', 'lname' ],
				'role'           => [ 'role', 'userrole', 'group' ],
				// Post fields
				'post_id'        => [ 'postid', 'id' ],
				'post_title'     => [ 'title', 'posttitle', 'heading', 'name' ],
				'post_content'   => [ 'content', 'description', 'body', 'postcontent' ],
				'post_excerpt'   => [ 'excerpt', 'postexcerpt', 'summary', 'shortdescription' ],
				'post_status'    => [ 'status', 'poststatus' ],
				'tags'           => [ 'tags', 'tag', 'posttags', 'posttag', 'producttag', 'producttags' ],
				'product_type'   => [ 'producttype', 'type', 'kind' ],
				'type'           => [ 'producttype', 'type', 'kind' ],
				'parent_id'      => [ 'parentid', 'parent_id', 'parent', 'parentproductid', 'parentsku', 'parent_sku' ],
				'parent_sku'     => [ 'parentsku', 'parent_sku' ],
			];

			foreach ( $synonyms as $target_key => $terms ) {
				if ( in_array( $clean, $terms, true ) && isset( $fields[ $target_key ] ) ) {
					return $target_key;
				}
			}

			return '';
		}

		/**
		 * AJAX: Process a batch of rows to import
		 */
		public function ajax_import_batch() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			// Suppress real-time Google Sheet sync during batch import; user triggers manual Sync afterwards
			if ( ! defined( 'REVSHEET_IS_INCOMING_SYNC' ) ) {
				define( 'REVSHEET_IS_INCOMING_SYNC', true );
			}

			$url_or_id   = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
			$tab_name    = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Sheet1';
			$source      = isset( $_POST['sync_source'] ) ? sanitize_key( $_POST['sync_source'] ) : 'product';
			$cred_id     = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
			$start_row   = isset( $_POST['start_row'] ) ? max( 2, (int) $_POST['start_row'] ) : 2;
			$batch_size  = isset( $_POST['batch_size'] ) ? max( 5, min( 500, (int) $_POST['batch_size'] ) ) : 200;
			$mapping_raw = isset( $_POST['mapping'] ) ? (array) map_deep( wp_unslash( $_POST['mapping'] ), 'sanitize_text_field' ) : [];
			$match_by         = isset( $_POST['match_by'] ) ? sanitize_key( $_POST['match_by'] ) : 'sku';
			$action_rule      = isset( $_POST['action_rule'] ) ? sanitize_key( $_POST['action_rule'] ) : 'update_and_create';
			$target_post_type = isset( $_POST['target_post_type'] ) ? sanitize_key( $_POST['target_post_type'] ) : 'auto';
			$fast_mode   = isset( $_POST['fast_mode'] ) ? ( '1' === (string) sanitize_text_field( wp_unslash( $_POST['fast_mode'] ) ) || true === $_POST['fast_mode'] ) : true;

			// Sanitize mapping
			$mapping = [];
			foreach ( $mapping_raw as $col_idx => $target_field ) {
				if ( ! empty( $target_field ) ) {
					$mapping[ (int) $col_idx ] = sanitize_key( $target_field );
				}
			}

			// Auto-detect mapping from sheet preview metadata if not explicitly passed
			if ( empty( $mapping ) ) {
				$detected_sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
				$meta              = get_transient( 'revsheet_import_meta_' . md5( $detected_sheet_id . '_' . $tab_name ) );
				if ( ! empty( $meta['mapping_suggestions'] ) && is_array( $meta['mapping_suggestions'] ) ) {
					$mapping = $meta['mapping_suggestions'];
				} elseif ( ! empty( $meta['headers'] ) && is_array( $meta['headers'] ) ) {
					$target_fields = Column::get_columns( $source );
					foreach ( $meta['headers'] as $col_idx => $header_text ) {
						$matched = self::auto_match_field( $header_text, $target_fields, $source );
						if ( ! empty( $matched ) ) {
							$mapping[ (int) $col_idx ] = $matched;
						}
					}
				}
			}

			if ( empty( $mapping ) ) {
				wp_send_json_error( [ 'message' => __( 'No column mapping provided. Please check your sheet headers.', 'revboost-store-data-sync' ) ] );
			}

			$end_row  = $start_row + $batch_size - 1;
			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );

			// Fetch ONLY this batch of rows directly from Google Sheet (No memory exhaustion)
			$rows = self::fetch_sheet_batch_rows( $url_or_id, $tab_name, $start_row, $batch_size, $cred_id );

			if ( empty( $rows ) ) {
				if ( 'product' === $source ) {
					self::reconcile_pending_variations( $sheet_id );
				}
				delete_transient( 'revsheet_import_meta_' . md5( $sheet_id . '_' . $tab_name ) );
				delete_transient( 'revsheet_parent_map_' . md5( $sheet_id ) );
				delete_transient( 'revsheet_pending_vars_' . md5( $sheet_id ) );

				wp_send_json_success( [
					'done'      => true,
					'has_more'  => false,
					'message'   => __( 'All rows processed successfully!', 'revboost-store-data-sync' ),
					'created'   => 0,
					'updated'   => 0,
					'skipped'   => 0,
					'errors'    => 0,
					'processed' => 0,
				] );
			}

			$stats = [
				'created'   => 0,
				'updated'   => 0,
				'skipped'   => 0,
				'errors'    => 0,
				'processed' => count( $rows ),
			];

			// Process each row in this batch
			foreach ( $rows as $row_offset => $row_data ) {
				$current_sheet_row = $start_row + $row_offset;

				// Map row columns to field values
				$item_data = [];
				foreach ( $mapping as $col_idx => $field_key ) {
					$item_data[ $field_key ] = isset( $row_data[ $col_idx ] ) ? trim( (string) $row_data[ $col_idx ] ) : '';
				}

				// Skip completely empty rows
				if ( empty( array_filter( $item_data ) ) ) {
					$stats['skipped']++;
					continue;
				}

				// Normalize canonical column aliases so Product Name / Category / Price / Status never fall back to defaults
				if ( 'product' === $source ) {
					if ( empty( $item_data['title'] ) ) {
						$item_data['title'] = $item_data['name'] ?? ( $item_data['product_name'] ?? ( $item_data['post_title'] ?? '' ) );
					}
					if ( empty( $item_data['categories'] ) && ! empty( $item_data['category'] ) ) {
						$item_data['categories'] = $item_data['category'];
					}
					if ( empty( $item_data['tags'] ) && ! empty( $item_data['tag'] ) ) {
						$item_data['tags'] = $item_data['tag'];
					}
					if ( empty( $item_data['regular_price'] ) && isset( $item_data['price'] ) && '' !== $item_data['price'] ) {
						$item_data['regular_price'] = $item_data['price'];
					}
					if ( empty( $item_data['status'] ) ) {
						$item_data['status'] = $item_data['post_status'] ?? ( $item_data['product_status'] ?? '' );
					}
					if ( empty( $item_data['product_type'] ) && ! empty( $item_data['type'] ) ) {
						$item_data['product_type'] = $item_data['type'];
					}
					if ( empty( $item_data['id'] ) && ! empty( $item_data['product_id'] ) ) {
						$item_data['id'] = $item_data['product_id'];
					}
				}

				// Dispatch to source processor using WordPress and WooCommerce core functions
				switch ( $source ) {
					case 'product':
						$res = self::import_product_row( $item_data, $match_by, $action_rule, $sheet_id );
						break;
					case 'order':
						$res = self::import_order_row( $item_data, $match_by, $action_rule );
						break;
					case 'user':
						$res = self::import_user_row( $item_data, $match_by, $action_rule );
						break;
					case 'post':
					default:
						$res = self::import_post_row( $item_data, $match_by, $action_rule, $target_post_type );
						break;
				}

				if ( 'created' === $res ) {
					$stats['created']++;
				} elseif ( 'updated' === $res ) {
					$stats['updated']++;
				} elseif ( 'skipped' === $res ) {
					$stats['skipped']++;
				} else {
					$stats['errors']++;
				}
			}

			// Reconcile any variations whose parent product was processed during this batch
			if ( 'product' === $source ) {
				self::reconcile_pending_variations( $sheet_id );
			}

			$next_start_row = $end_row + 1;
			$has_more       = ( count( $rows ) >= $batch_size );

			// Track newly imported/updated items so Sync Tasks can show a "New import — Sync" badge
			$imported_in_batch = intval( $stats['created'] ) + intval( $stats['updated'] );
			if ( $imported_in_batch > 0 ) {
				$pending_imports = get_option( 'revsheet_pending_import_sync', [] );
				if ( ! is_array( $pending_imports ) ) {
					$pending_imports = [];
				}
				$pending_imports[ $source ] = intval( $pending_imports[ $source ] ?? 0 ) + $imported_in_batch;
				update_option( 'revsheet_pending_import_sync', $pending_imports );
			}

			if ( ! $has_more ) {
				if ( 'product' === $source ) {
					self::reconcile_pending_variations( $sheet_id );
				}
				delete_transient( 'revsheet_import_meta_' . md5( $sheet_id . '_' . $tab_name ) );
				delete_transient( 'revsheet_parent_map_' . md5( $sheet_id ) );
				delete_transient( 'revsheet_pending_vars_' . md5( $sheet_id ) );
			}

			wp_send_json_success( [
				'done'           => ! $has_more,
				'has_more'       => $has_more,
				'next_start_row' => $next_start_row,
				'batch_size'     => $batch_size,
				'created'        => $stats['created'],
				'updated'        => $stats['updated'],
				'skipped'        => $stats['skipped'],
				'errors'         => $stats['errors'],
				'processed'      => $stats['processed'],
				/* translators: %d: number of processed rows */
				'message'        => sprintf( __( 'Processed %d rows in this batch.', 'revboost-store-data-sync' ), $stats['processed'] ),
			] );
		}

		/**
		 * Retrieve persistent Knowledge Map of parent products for a sheet import.
		 * Maps parent SKU (lowercase), parent ID (string), and parent title slug to the WooCommerce Parent Product ID.
		 *
		 * @param string $sheet_id Spreadsheet ID.
		 * @return array
		 */
		protected static function get_parent_knowledge_map( $sheet_id ) {
			if ( empty( $sheet_id ) ) {
				return [];
			}
			$cache_key = 'revsheet_parent_map_' . md5( (string) $sheet_id );
			$map       = get_transient( $cache_key );
			return ( is_array( $map ) ) ? $map : [];
		}

		/**
		 * Register a parent product in the persistent Knowledge Map.
		 *
		 * @param string $sheet_id   Spreadsheet ID.
		 * @param int    $product_id WooCommerce Parent Product ID.
		 * @param string $sku        Optional SKU.
		 * @param string $title      Optional title.
		 */
		protected static function register_parent_in_map( $sheet_id, $product_id, $sku = '', $title = '' ) {
			if ( empty( $sheet_id ) || empty( $product_id ) ) {
				return;
			}
			$cache_key = 'revsheet_parent_map_' . md5( (string) $sheet_id );
			$map       = self::get_parent_knowledge_map( $sheet_id );

			// Map numeric ID
			$map[ (string) $product_id ] = (int) $product_id;

			// Map SKU (lowercase and trimmed)
			if ( ! empty( $sku ) ) {
				$map[ strtolower( trim( (string) $sku ) ) ] = (int) $product_id;
			}

			// Map Title slug
			if ( ! empty( $title ) ) {
				$map[ 'title:' . sanitize_title( $title ) ] = (int) $product_id;
			}

			set_transient( $cache_key, $map, 24 * HOUR_IN_SECONDS );
		}

		/**
		 * Resolve Parent Product ID for a child variation from numeric ID, SKU reference, or Knowledge Map.
		 *
		 * @param string $sheet_id        Spreadsheet ID.
		 * @param string $parent_ref_val  Raw parent reference value (can be ID or SKU).
		 * @param string $parent_sku_val  Explicit parent SKU if column exists.
		 * @param string $parent_title    Optional parent title.
		 * @return int Resolved WordPress Parent Product ID or 0 if not found.
		 */
		protected static function resolve_parent_product_id( $sheet_id, $parent_ref_val, $parent_sku_val = '', $parent_title = '' ) {
			$parent_id = 0;
			$map       = self::get_parent_knowledge_map( $sheet_id );

			// 1. Check if numeric WP post ID and product exists in WooCommerce
			if ( ! empty( $parent_ref_val ) && is_numeric( $parent_ref_val ) ) {
				$candidate = wc_get_product( (int) $parent_ref_val );
				if ( $candidate && ! $candidate->is_type( 'variation' ) ) {
					$parent_id = (int) $parent_ref_val;
					self::register_parent_in_map( $sheet_id, $parent_id, $candidate->get_sku(), $candidate->get_name() );
					return $parent_id;
				}
			}

			// 2. Check Knowledge Map by parent_ref_val (as SKU or ID)
			if ( ! empty( $parent_ref_val ) ) {
				$clean_ref = strtolower( trim( (string) $parent_ref_val ) );
				if ( isset( $map[ $clean_ref ] ) && $map[ $clean_ref ] > 0 ) {
					return (int) $map[ $clean_ref ];
				}
			}

			// 3. Check Knowledge Map by explicit parent_sku_val
			if ( ! empty( $parent_sku_val ) ) {
				$clean_sku = strtolower( trim( (string) $parent_sku_val ) );
				if ( isset( $map[ $clean_sku ] ) && $map[ $clean_sku ] > 0 ) {
					return (int) $map[ $clean_sku ];
				}
			}

			// 4. Check WooCommerce DB directly by SKU (prevents missed links if parent already in store)
			$sku_to_test = ! empty( $parent_sku_val ) ? $parent_sku_val : ( ! empty( $parent_ref_val ) ? $parent_ref_val : '' );
			if ( ! empty( $sku_to_test ) ) {
				$found_by_sku = wc_get_product_id_by_sku( sanitize_text_field( $sku_to_test ) );
				if ( $found_by_sku ) {
					$parent_id = (int) $found_by_sku;
					self::register_parent_in_map( $sheet_id, $parent_id, $sku_to_test );
					return $parent_id;
				}
			}

			// 5. Fallback: Check Knowledge Map by title
			if ( ! empty( $parent_title ) ) {
				$title_key = 'title:' . sanitize_title( $parent_title );
				if ( isset( $map[ $title_key ] ) && $map[ $title_key ] > 0 ) {
					return (int) $map[ $title_key ];
				}
			}

			return 0;
		}

		/**
		 * Queue an unlinked variation whose parent was not yet found during this batch.
		 *
		 * @param string $sheet_id   Spreadsheet ID.
		 * @param int    $var_id     Variation product ID.
		 * @param string $parent_ref Parent reference (ID or SKU).
		 * @param string $parent_sku Explicit parent SKU.
		 * @param array  $data       Row data.
		 */
		protected static function queue_pending_variation( $sheet_id, $var_id, $parent_ref, $parent_sku, $data ) {
			if ( empty( $sheet_id ) || empty( $var_id ) ) {
				return;
			}
			$cache_key = 'revsheet_pending_vars_' . md5( (string) $sheet_id );
			$pending   = get_transient( $cache_key );
			$pending   = is_array( $pending ) ? $pending : [];
			$pending[] = [
				'var_id'     => (int) $var_id,
				'parent_ref' => $parent_ref,
				'parent_sku' => $parent_sku,
				'data'       => $data,
			];
			set_transient( $cache_key, $pending, 24 * HOUR_IN_SECONDS );
		}

		/**
		 * Reconcile and link any pending child variations whose parent products have now been created.
		 *
		 * @param string $sheet_id Spreadsheet ID.
		 * @return int Number of reconciled variations.
		 */
		public static function reconcile_pending_variations( $sheet_id ) {
			if ( empty( $sheet_id ) ) {
				return 0;
			}
			$cache_key = 'revsheet_pending_vars_' . md5( (string) $sheet_id );
			$pending   = get_transient( $cache_key );
			if ( empty( $pending ) || ! is_array( $pending ) ) {
				return 0;
			}

			$still_pending = [];
			$reconciled    = 0;
			foreach ( $pending as $item ) {
				$parent_id = self::resolve_parent_product_id( $sheet_id, $item['parent_ref'], $item['parent_sku'] );
				if ( $parent_id > 0 ) {
					$var = wc_get_product( $item['var_id'] );
					if ( $var && $var->is_type( 'variation' ) ) {
						// Ensure parent product is Variable
						$parent_prod = wc_get_product( $parent_id );
						if ( $parent_prod && ! $parent_prod->is_type( 'variable' ) ) {
							wp_set_object_terms( $parent_id, 'variable', 'product_type' );
							clean_post_cache( $parent_id );
						}

						$var->set_parent_id( $parent_id );
						$var->save();
						self::save_variation_attributes( $item['var_id'], $parent_id, $item['data'] );
						if ( class_exists( '\WC_Product_Variable' ) ) {
							\WC_Product_Variable::sync( $parent_id );
						}
						$reconciled++;
					}
				} else {
					$still_pending[] = $item;
				}
			}

			if ( ! empty( $still_pending ) ) {
				set_transient( $cache_key, $still_pending, 24 * HOUR_IN_SECONDS );
			} else {
				delete_transient( $cache_key );
			}

			return $reconciled;
		}

		/**
		 * Import or update a single WooCommerce Product using WordPress and WooCommerce core functions.
		 *
		 * @param array  $data        Mapped field values.
		 * @param string $match_by    'sku', 'id', or 'title'.
		 * @param string $action_rule 'update_and_create', 'update_only', 'create_only'.
		 * @param string $sheet_id    Optional Google Spreadsheet ID for parent SKU mapping.
		 * @return string 'created', 'updated', 'skipped', or 'error'.
		 */
		protected static function import_product_row( $data, $match_by = 'sku', $action_rule = 'update_and_create', $sheet_id = '' ) {
			if ( ! function_exists( 'wc_get_product' ) ) {
				return 'error';
			}

			$product_id     = null;
			$product_type   = strtolower( trim( (string) ( $data['product_type'] ?? ( $data['type'] ?? '' ) ) ) );
			$parent_id_val  = trim( (string) ( $data['parent_id'] ?? ( $data['parent'] ?? '' ) ) );
			$parent_sku_val = trim( (string) ( $data['parent_sku'] ?? '' ) );
			$sku            = trim( (string) ( $data['sku'] ?? '' ) );
			$title          = trim( (string) ( $data['title'] ?? '' ) );
			$is_variation   = ( 'variation' === $product_type || ( '' !== $parent_id_val && '0' !== $parent_id_val && 'variable' !== $product_type ) || '' !== $parent_sku_val );

			// 1. Identify existing product using WordPress & WooCommerce functions
			// Primary & Most Reliable: SKU check (prevents duplicate products)
			if ( ! empty( $sku ) ) {
				$found_id = wc_get_product_id_by_sku( sanitize_text_field( $sku ) );
				if ( $found_id ) {
					$product_id = (int) $found_id;
				}
			}

			// Fallback: If match_by is 'id' and ID is provided
			if ( ! $product_id && 'id' === $match_by && ! empty( $data['id'] ) ) {
				$candidate = wc_get_product( (int) $data['id'] );
				if ( $candidate ) {
					$product_id = $candidate->get_id();
				}
			}

			// Fallback: If match_by is 'title' (only for parent products, not variations, to avoid colliding with parent title)
			if ( ! $product_id && ! $is_variation && ! empty( $data['title'] ) && 'title' === $match_by ) {
				$found_posts = get_posts( [
					'post_type'              => 'product',
					'title'                  => sanitize_text_field( $data['title'] ),
					'post_status'            => 'any',
					'numberposts'            => 1,
					'fields'                 => 'ids',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				] );
				if ( ! empty( $found_posts ) ) {
					$product_id = (int) $found_posts[0];
				}
			}

			// =============================================================
			// CASE 1: EXISTING PRODUCT OR VARIATION FOUND -> UPDATE
			// =============================================================
			if ( $product_id ) {
				if ( 'create_only' === $action_rule ) {
					return 'skipped';
				}

				$product = wc_get_product( $product_id );
				if ( ! $product ) {
					return 'error';
				}

				// If existing item is a Variation
				if ( $product->is_type( 'variation' ) ) {
					$resolved_parent_id = self::resolve_parent_product_id( $sheet_id, $parent_id_val, $parent_sku_val, $title );
					if ( $resolved_parent_id > 0 && $resolved_parent_id !== $product->get_parent_id() ) {
						// Ensure parent is Variable
						$p_prod = wc_get_product( $resolved_parent_id );
						if ( $p_prod && ! $p_prod->is_type( 'variable' ) ) {
							wp_set_object_terms( $resolved_parent_id, 'variable', 'product_type' );
							clean_post_cache( $resolved_parent_id );
						}
						$product->set_parent_id( $resolved_parent_id );
					}

					self::populate_product_data( $product, $data );
					$saved_id = $product->save();

					self::save_variation_attributes( $product_id, $product->get_parent_id(), $data );

					if ( $product->get_parent_id() && class_exists( '\WC_Product_Variable' ) ) {
						\WC_Product_Variable::sync( $product->get_parent_id() );
					}

					return $saved_id ? 'updated' : 'error';
				}

				// If existing product should be converted to Variable
				if ( 'variable' === $product_type && ! $product->is_type( 'variable' ) ) {
					wp_set_object_terms( $product_id, 'variable', 'product_type' );
					clean_post_cache( $product_id );
					$product = wc_get_product( $product_id );
				}

				self::populate_product_data( $product, $data );
				$saved_id = $product->save();

				// Register in Knowledge Map for variation linking
				self::register_parent_in_map( $sheet_id, $product_id, $product->get_sku(), $product->get_name() );

				if ( ! empty( $data['categories'] ) ) {
					self::assign_product_terms( $product_id, $data['categories'], 'product_cat' );
				}
				if ( ! empty( $data['tags'] ) ) {
					self::assign_product_terms( $product_id, $data['tags'], 'product_tag' );
				}
				if ( ! empty( $data['image_url'] ) ) {
					self::attach_featured_image( $product_id, $data['image_url'] );
				}

				// Save any dynamic meta fields or product attributes from custom columns
				foreach ( $data as $k => $val ) {
					if ( '' === $val || null === $val || Column::is_core_column( 'product', $k ) ) {
						continue;
					}
					if ( revsheet_is_product_attribute( $k ) ) {
						revsheet_save_product_attribute( $product_id, $k, $val );
					} else {
						revsheet_save_meta_field( $product_id, $k, $val, 'product' );
					}
				}

				return ( $saved_id ) ? 'updated' : 'error';
			}

			// =============================================================
			// CASE 2: PRODUCT NOT FOUND -> CREATE NEW PRODUCT / VARIATION
			// =============================================================
			if ( 'update_only' === $action_rule ) {
				return 'skipped';
			}

			// SUB-CASE 2A: CREATE CHILD VARIATION
			if ( $is_variation ) {
				$parent_product_id = self::resolve_parent_product_id( $sheet_id, $parent_id_val, $parent_sku_val, $title );

				// Ensure parent product is set to Variable
				if ( $parent_product_id > 0 ) {
					$parent_prod = wc_get_product( $parent_product_id );
					if ( $parent_prod && ! $parent_prod->is_type( 'variable' ) ) {
						wp_set_object_terms( $parent_product_id, 'variable', 'product_type' );
						clean_post_cache( $parent_product_id );
					}
				}

				$variation = new \WC_Product_Variation();
				$variation->set_parent_id( max( 0, $parent_product_id ) );
				$variation->set_status( ! empty( $data['status'] ) ? sanitize_key( $data['status'] ) : 'publish' );
				if ( ! empty( $sku ) ) {
					$variation->set_sku( sanitize_text_field( $sku ) );
				}

				self::populate_product_data( $variation, $data );
				$var_id = $variation->save();

				if ( ! $var_id || is_wp_error( $var_id ) ) {
					return 'error';
				}

				if ( ! empty( $data['image_url'] ) ) {
					self::attach_featured_image( $var_id, $data['image_url'] );
				}

				if ( $parent_product_id > 0 ) {
					self::save_variation_attributes( $var_id, $parent_product_id, $data );
					if ( class_exists( '\WC_Product_Variable' ) ) {
						\WC_Product_Variable::sync( $parent_product_id );
					}
				} else {
					// Queue variation until parent arrives in a subsequent batch
					self::queue_pending_variation( $sheet_id, $var_id, $parent_id_val, $parent_sku_val, $data );
				}

				return 'created';
			}

			// SUB-CASE 2B: CREATE VARIABLE PARENT PRODUCT
			if ( 'variable' === $product_type ) {
				$prod_title = ! empty( $data['title'] ) ? sanitize_text_field( $data['title'] ) : ( ! empty( $sku ) ? 'Variable Product ' . sanitize_text_field( $sku ) : __( 'Imported Variable Product', 'revboost-store-data-sync' ) );
				$product    = new \WC_Product_Variable();
				$product->set_name( $prod_title );
				$product->set_status( ! empty( $data['status'] ) ? sanitize_key( $data['status'] ) : 'publish' );
				if ( ! empty( $sku ) ) {
					$product->set_sku( sanitize_text_field( $sku ) );
				}

				self::populate_product_data( $product, $data );
				$new_id = $product->save();

				if ( ! $new_id || is_wp_error( $new_id ) ) {
					return 'error';
				}

				// Register in Knowledge Map for child variation linking
				self::register_parent_in_map( $sheet_id, $new_id, $sku, $prod_title );

				if ( ! empty( $data['categories'] ) ) {
					self::assign_product_terms( $new_id, $data['categories'], 'product_cat' );
				}
				if ( ! empty( $data['tags'] ) ) {
					self::assign_product_terms( $new_id, $data['tags'], 'product_tag' );
				}
				if ( ! empty( $data['image_url'] ) ) {
					self::attach_featured_image( $new_id, $data['image_url'] );
				}

				foreach ( $data as $k => $val ) {
					if ( '' === $val || null === $val || Column::is_core_column( 'product', $k ) ) {
						continue;
					}
					if ( revsheet_is_product_attribute( $k ) ) {
						revsheet_save_product_attribute( $new_id, $k, $val );
					} else {
						revsheet_save_meta_field( $new_id, $k, $val, 'product' );
					}
				}

				return 'created';
			}

			// SUB-CASE 2C: CREATE SIMPLE / EXTERNAL / GROUPED PRODUCT
			$prod_title = ! empty( $data['title'] ) ? sanitize_text_field( $data['title'] ) : ( ! empty( $sku ) ? 'Product ' . sanitize_text_field( $sku ) : __( 'Imported Product', 'revboost-store-data-sync' ) );

			if ( 'external' === $product_type ) {
				$product = new \WC_Product_External();
			} elseif ( 'grouped' === $product_type ) {
				$product = new \WC_Product_Grouped();
			} else {
				$product = new \WC_Product_Simple();
			}

			$product->set_name( $prod_title );
			$product->set_status( ! empty( $data['status'] ) ? sanitize_key( $data['status'] ) : 'publish' );
			if ( ! empty( $sku ) ) {
				$product->set_sku( sanitize_text_field( $sku ) );
			}

			self::populate_product_data( $product, $data );
			$new_id = $product->save();

			if ( ! $new_id || is_wp_error( $new_id ) ) {
				return 'error';
			}

			// Register in Knowledge Map for reference
			self::register_parent_in_map( $sheet_id, $new_id, $sku, $prod_title );
		}

		/**
		 * Save variation attributes on child variation and ensure parent variable product has the attribute.
		 *
		 * @param int   $variation_id Variation post ID.
		 * @param int   $parent_id    Parent variable product ID.
		 * @param array $data         Import row data.
		 */
		protected static function save_variation_attributes( $variation_id, $parent_id, $data ) {
			if ( ! $variation_id || ! $parent_id ) {
				return;
			}

			foreach ( $data as $k => $val ) {
				if ( '' === $val || null === $val || Column::is_core_column( 'product', $k ) ) {
					continue;
				}

				if ( revsheet_is_product_attribute( $k ) ) {
					$clean_key = strtolower( trim( (string) $k ) );
					$attr_slug = 0 === strpos( $clean_key, 'attribute_' ) ? substr( $clean_key, 10 ) : $clean_key;

					$meta_key  = 'attribute_' . sanitize_title( $attr_slug );
					$clean_val = sanitize_title( $val );

					update_post_meta( $variation_id, $meta_key, $clean_val );

					// Ensure parent variable product knows about this attribute for variations
					revsheet_save_product_attribute( $parent_id, $k, $val );
				} else {
					revsheet_save_meta_field( $variation_id, $k, $val, 'product' );
				}
			}
		}

		/**
		 * Populate WooCommerce Product object with data using native WooCommerce setters
		 *
		 * @param \WC_Product $product Product instance.
		 * @param array       $data    Row data.
		 */
		protected static function populate_product_data( &$product, $data ) {
			if ( ! $product->is_type( 'variation' ) && isset( $data['title'] ) && '' !== $data['title'] ) {
				$product->set_name( sanitize_text_field( $data['title'] ) );
			}

			if ( isset( $data['sku'] ) && '' !== $data['sku'] ) {
				$product->set_sku( sanitize_text_field( $data['sku'] ) );
			}

			if ( isset( $data['regular_price'] ) && '' !== $data['regular_price'] ) {
				$product->set_regular_price( wc_format_decimal( $data['regular_price'] ) );
			}

			if ( isset( $data['sale_price'] ) ) {
				$product->set_sale_price( '' !== $data['sale_price'] ? wc_format_decimal( $data['sale_price'] ) : '' );
			}

			if ( isset( $data['stock'] ) && '' !== $data['stock'] && class_exists( '\Revsheet\Rest_Handler' ) ) {
				Rest_Handler::apply_merged_stock_to_product( $product, $data['stock'] );
			} else {
				if ( isset( $data['stock_quantity'] ) && '' !== $data['stock_quantity'] ) {
					if ( class_exists( '\Revsheet\Rest_Handler' ) ) {
						Rest_Handler::apply_merged_stock_to_product( $product, $data['stock_quantity'] );
					} else {
						$qty = (int) $data['stock_quantity'];
						$product->set_manage_stock( true );
						$product->set_stock_quantity( $qty );

						if ( ! isset( $data['stock_status'] ) || '' === $data['stock_status'] ) {
							$product->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
						}
					}
				}

				if ( isset( $data['stock_status'] ) && '' !== $data['stock_status'] ) {
					$raw    = strtolower( trim( $data['stock_status'] ) );
					$status = in_array( $raw, [ 'instock', 'yes', '1', 'in stock' ], true ) ? 'instock' : ( in_array( $raw, [ 'onbackorder', 'backorder' ], true ) ? 'onbackorder' : 'outofstock' );
					$product->set_stock_status( $status );
				}
			}

			$raw_status = strtolower( trim( (string) ( $data['status'] ?? ( $data['post_status'] ?? ( $data['product_status'] ?? '' ) ) ) ) );
			if ( ! empty( $raw_status ) ) {
				if ( in_array( $raw_status, [ 'trash', 'delete', 'deleted' ], true ) ) {
					wp_trash_post( $product->get_id() );
				} else {
					if ( 'trash' === get_post_status( $product->get_id() ) ) {
						wp_untrash_post( $product->get_id() );
					}
					if ( in_array( $raw_status, [ 'publish', 'draft', 'pending', 'private', 'future' ], true ) ) {
						$product->set_status( $raw_status );
					}
				}
			}

			if ( isset( $data['description'] ) || isset( $data['post_content'] ) ) {
				$product->set_description( wp_kses_post( $data['description'] ?? $data['post_content'] ) );
			}

			if ( isset( $data['short_description'] ) || isset( $data['post_excerpt'] ) ) {
				$product->set_short_description( wp_kses_post( $data['short_description'] ?? $data['post_excerpt'] ) );
			}
		}

		/**
		 * Assign categories/terms to a post or product using native WordPress functions
		 *
		 * @param int    $object_id Object ID.
		 * @param string $terms_raw Comma-separated term names or single name.
		 * @param string $taxonomy  Taxonomy name (e.g. 'product_cat', 'product_tag').
		 */
		protected static function assign_product_terms( $object_id, $terms_raw, $taxonomy = 'product_cat' ) {
			if ( empty( $terms_raw ) || ! taxonomy_exists( $taxonomy ) ) {
				return;
			}

			$term_names = array_map( 'trim', explode( ',', (string) $terms_raw ) );
			$term_ids   = [];

			foreach ( $term_names as $term_name ) {
				if ( empty( $term_name ) ) {
					continue;
				}
				$term = get_term_by( 'name', $term_name, $taxonomy );
				if ( $term ) {
					$term_ids[] = (int) $term->term_id;
				} else {
					$new_term = wp_insert_term( $term_name, $taxonomy );
					if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
						$term_ids[] = (int) $new_term['term_id'];
					}
				}
			}

			if ( ! empty( $term_ids ) ) {
				wp_set_object_terms( $object_id, $term_ids, $taxonomy );
			}
		}

		/**
		 * Assign standard WordPress post categories
		 *
		 * @param int    $post_id    Post ID.
		 * @param string $categories Comma-separated category names.
		 */
		protected static function assign_post_categories( $post_id, $categories ) {
			if ( empty( $categories ) ) {
				return;
			}

			$cat_names = array_map( 'trim', explode( ',', (string) $categories ) );
			$cat_ids   = [];

			foreach ( $cat_names as $cat_name ) {
				if ( empty( $cat_name ) ) {
					continue;
				}
				$cat_id = get_cat_ID( $cat_name );
				if ( ! $cat_id ) {
					$cat_id = wp_create_category( $cat_name );
				}
				if ( $cat_id ) {
					$cat_ids[] = (int) $cat_id;
				}
			}

			if ( ! empty( $cat_ids ) ) {
				wp_set_post_categories( $post_id, $cat_ids );
			}
		}

		/**
		 * Attach image URL as featured thumbnail using WordPress native functions
		 *
		 * @param int    $post_id   Post or Product ID.
		 * @param string $image_url Image URL.
		 */
		protected static function attach_featured_image( $post_id, $image_url ) {
			$image_url = esc_url_raw( trim( $image_url ) );
			if ( empty( $image_url ) || ! filter_var( $image_url, FILTER_VALIDATE_URL ) ) {
				return;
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
			}
		}

		/**
		 * Import or update a single WooCommerce order using WordPress and WooCommerce core functions.
		 *
		 * @param array  $data        Order fields.
		 * @param string $match_by    'id' or 'order_number'.
		 * @param string $action_rule 'update_and_create', 'update_only', 'create_only'.
		 * @return string 'created', 'updated', 'skipped', or 'error'.
		 */
		protected static function import_order_row( $data, $match_by = 'id', $action_rule = 'update_and_create' ) {
			if ( ! function_exists( 'wc_get_order' ) ) {
				return 'error';
			}

			$order_id = null;

			// 1. Identify existing order (skip lookup when 'none' / Always Create Duplicate Orders is selected)
			if ( 'none' !== $match_by ) {
				if ( ! empty( $data['order_id'] ) ) {
					$order_id = (int) $data['order_id'];
				} elseif ( ! empty( $data['id'] ) ) {
					$order_id = (int) $data['id'];
				} elseif ( ! empty( $data['order_number'] ) ) {
					// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Necessary for batch lookup of order records by custom number.
					$orders = wc_get_orders( [
						'limit'      => 1,
						'return'     => 'ids',
						'meta_key'   => '_order_number',
						'meta_value' => sanitize_text_field( $data['order_number'] ),
					] );
					// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					if ( ! empty( $orders ) ) {
						$order_id = reset( $orders );
					} else {
						$candidate = wc_get_order( (int) $data['order_number'] );
						if ( $candidate ) {
							$order_id = $candidate->get_id();
						}
					}
				}
			}

			// 2. Handle Update (only if order actually exists in this store)
			if ( $order_id ) {
				$order = wc_get_order( $order_id );
				if ( $order ) {
					if ( 'create_only' === $action_rule ) {
						return 'skipped';
					}

					self::populate_order_data( $order, $data );
					$order->save();

					return 'updated';
				}
			}

			// 3. Handle Create
			if ( 'update_only' === $action_rule ) {
				return 'skipped';
			}

			// Guard: Prevent creating empty order without customer or items
			if ( empty( $data['customer_name'] ) && empty( $data['billing_email'] ) && empty( $data['order_items'] ) && empty( $data['item_names'] ) ) {
				return 'skipped';
			}

			if ( ! function_exists( 'wc_create_order' ) ) {
				return 'error';
			}

			$order = wc_create_order();
			if ( ! $order || is_wp_error( $order ) ) {
				return 'error';
			}

			self::populate_order_data( $order, $data );
			$order->save();

			return 'created';
		}

		/**
		 * Populate WooCommerce Order object with data using native WooCommerce setters
		 *
		 * @param \WC_Order $order Order instance.
		 * @param array     $data  Row data.
		 */
		protected static function populate_order_data( &$order, $data ) {
			if ( ! empty( $data['status'] ) ) {
				$status = str_replace( 'wc-', '', sanitize_key( $data['status'] ) );
				$order->set_status( $status, __( 'Updated via RevBoost Google Sheet Import', 'revboost-store-data-sync' ) );
			}

			if ( ! empty( $data['customer_name'] ) ) {
				$parts = explode( ' ', trim( $data['customer_name'] ), 2 );
				$order->set_billing_first_name( sanitize_text_field( $parts[0] ) );
				if ( isset( $parts[1] ) ) {
					$order->set_billing_last_name( sanitize_text_field( $parts[1] ) );
				}
			}

			$email = ! empty( $data['billing_email'] ) ? $data['billing_email'] : ( ! empty( $data['customer_email'] ) ? $data['customer_email'] : '' );
			if ( ! empty( $email ) && is_email( $email ) ) {
				$order->set_billing_email( sanitize_email( $email ) );
			}

			$phone = ! empty( $data['billing_phone'] ) ? $data['billing_phone'] : ( ! empty( $data['customer_phone'] ) ? $data['customer_phone'] : '' );
			if ( ! empty( $phone ) ) {
				$order->set_billing_phone( sanitize_text_field( $phone ) );
			}

			if ( ! empty( $data['payment_method'] ) ) {
				$order->set_payment_method_title( sanitize_text_field( $data['payment_method'] ) );
			}

			$total = isset( $data['order_total'] ) && '' !== $data['order_total'] ? $data['order_total'] : ( isset( $data['total_amount'] ) ? $data['total_amount'] : null );
			if ( null !== $total && '' !== $total ) {
				$order->set_total( wc_format_decimal( $total ) );
			}

			if ( ! empty( $data['currency'] ) ) {
				$order->set_currency( sanitize_text_field( $data['currency'] ) );
			}

			if ( ! empty( $data['customer_note'] ) ) {
				$order->set_customer_note( sanitize_textarea_field( $data['customer_note'] ) );
			}

			// Match & add order line items from Product Names / SKUs / Quantities (only if product exists in store)
			if ( 0 === count( $order->get_items() ) ) {
				$parsed_items = [];
				$raw_names    = trim( (string) ( $data['item_names'] ?? '' ) );
				$raw_skus     = trim( (string) ( $data['item_skus'] ?? '' ) );
				$raw_qtys     = trim( (string) ( $data['item_quantities'] ?? '' ) );
				$raw_summary  = trim( (string) ( $data['order_items'] ?? '' ) );

				if ( '' !== $raw_names || '' !== $raw_skus ) {
					$names_arr = '' !== $raw_names ? array_map( 'trim', explode( ',', $raw_names ) ) : [];
					$skus_arr  = '' !== $raw_skus ? array_map( 'trim', explode( ',', $raw_skus ) ) : [];
					$qtys_arr  = '' !== $raw_qtys ? array_map( 'trim', explode( ',', $raw_qtys ) ) : [];
					$item_cnt  = max( count( $names_arr ), count( $skus_arr ) );

					for ( $i = 0; $i < $item_cnt; $i++ ) {
						$p_name = $names_arr[ $i ] ?? '';
						$p_sku  = $skus_arr[ $i ] ?? '';
						$p_qty  = isset( $qtys_arr[ $i ] ) ? max( 1, intval( $qtys_arr[ $i ] ) ) : ( ( 1 === $item_cnt && isset( $qtys_arr[0] ) ) ? max( 1, intval( $qtys_arr[0] ) ) : 1 );
						if ( '' !== $p_name || '' !== $p_sku ) {
							$parsed_items[] = [
								'name' => $p_name,
								'sku'  => $p_sku,
								'qty'  => $p_qty,
							];
						}
					}
				} elseif ( '' !== $raw_summary ) {
					foreach ( explode( ',', $raw_summary ) as $entry ) {
						$entry = trim( $entry );
						if ( '' === $entry ) {
							continue;
						}
						if ( preg_match( '/^(.*?)\s*[x×]\s*(\d+)$/iu', $entry, $m ) ) {
							$parsed_items[] = [
								'name' => trim( $m[1] ),
								'sku'  => '',
								'qty'  => max( 1, intval( $m[2] ) ),
							];
						} else {
							$parsed_items[] = [
								'name' => $entry,
								'sku'  => '',
								'qty'  => 1,
							];
						}
					}
				}

				$added_any = false;
				foreach ( $parsed_items as $p_item ) {
					$matched_id = 0;
					if ( ! empty( $p_item['sku'] ) && function_exists( 'wc_get_product_id_by_sku' ) ) {
						$matched_id = intval( wc_get_product_id_by_sku( sanitize_text_field( $p_item['sku'] ) ) );
					}
					if ( ! $matched_id && ! empty( $p_item['name'] ) ) {
						$found_posts = get_posts( [
							'post_type'              => [ 'product', 'product_variation' ],
							'title'                  => sanitize_text_field( $p_item['name'] ),
							'post_status'            => 'any',
							'numberposts'            => 1,
							'fields'                 => 'ids',
							'update_post_meta_cache' => false,
							'update_post_term_cache' => false,
						] );
						if ( ! empty( $found_posts ) ) {
							$matched_id = intval( $found_posts[0] );
						}
					}

					if ( $matched_id > 0 && function_exists( 'wc_get_product' ) ) {
						$prod_obj = wc_get_product( $matched_id );
						if ( $prod_obj ) {
							$order->add_product( $prod_obj, $p_item['qty'] );
							$added_any = true;
						}
					}
				}

				if ( $added_any ) {
					$order->calculate_totals( false );
					if ( null !== $total && '' !== $total ) {
						$order->set_total( wc_format_decimal( $total ) );
					}
				}
			}

			// Dynamic Meta / ACF Keys handling
			foreach ( $data as $k => $val ) {
				if ( '' === $val || null === $val || Column::is_core_column( 'order', $k ) ) {
					continue;
				}
				revsheet_save_meta_field( $order->get_id(), $k, $val, 'order' );
			}
		}

		/**
		 * Import or update a single WordPress User profile or customer metadata.
		 * In accordance with WordPress.org security guidelines:
		 * - Creating users from external spreadsheets is strictly disabled.
		 * - Administrator accounts cannot be modified.
		 * - Only safe profile metadata (first_name, last_name, customer meta) can be updated.
		 *
		 * @param array  $data        User fields.
		 * @param string $match_by    Match rule ('email', 'user_login', 'id').
		 * @param string $action_rule Action.
		 * @return string 'created', 'updated', 'skipped', or 'error'.
		 */
		protected static function import_user_row( $data, $match_by = 'email', $action_rule = 'update_and_create' ) {
			if ( ! current_user_can( 'edit_users' ) ) {
				return 'skipped';
			}

			$user_id = null;

			if ( ! empty( $data['user_email'] ) && is_email( $data['user_email'] ) ) {
				$user = get_user_by( 'email', $data['user_email'] );
				if ( $user ) {
					$user_id = $user->ID;
				}
			}

			if ( ! $user_id && ! empty( $data['user_login'] ) ) {
				$user = get_user_by( 'login', $data['user_login'] );
				if ( $user ) {
					$user_id = $user->ID;
				}
			}

			// Do not allow creating new users from spreadsheet to adhere to WordPress.org guidelines.
			if ( ! $user_id ) {
				return 'skipped';
			}

			// Never allow modifying administrator accounts
			if ( user_can( $user_id, 'manage_options' ) ) {
				return 'skipped';
			}

			$update_args = [ 'ID' => $user_id ];
			if ( ! empty( $data['first_name'] ) ) {
				$update_args['first_name'] = sanitize_text_field( $data['first_name'] );
			}
			if ( ! empty( $data['last_name'] ) ) {
				$update_args['last_name'] = sanitize_text_field( $data['last_name'] );
			}

			if ( count( $update_args ) > 1 ) {
				wp_update_user( $update_args );
			}

			// Dynamic User Meta (only safe, non-core fields)
			foreach ( $data as $k => $val ) {
				if ( '' === $val || null === $val || Column::is_core_column( 'user', $k ) ) {
					continue;
				}
				revsheet_save_meta_field( $user_id, $k, $val, 'user' );
			}

			return 'updated';
		}

		/**
		 * Import or update a single WordPress Post or Page using native WordPress functions.
		 *
		 * @param array  $data        Post fields.
		 * @param string $match_by    'id' or 'title'.
		 * @param string $action_rule 'update_and_create', 'update_only', 'create_only'.
		 * @return string 'created', 'updated', 'skipped', or 'error'.
		 */
		protected static function import_post_row( $data, $match_by = 'title', $action_rule = 'update_and_create', $target_post_type = 'auto' ) {
			$post_id   = null;
			$post_type = ( ! empty( $target_post_type ) && 'auto' !== $target_post_type )
				? sanitize_key( $target_post_type )
				: ( ! empty( $data['post_type'] ) ? sanitize_key( $data['post_type'] ) : 'post' );

			// Normalize field aliases from various Google Sheet headers
			if ( ! empty( $data['title'] ) && empty( $data['post_title'] ) ) {
				$data['post_title'] = $data['title'];
			}
			if ( ! empty( $data['content'] ) && empty( $data['post_content'] ) ) {
				$data['post_content'] = $data['content'];
			}
			if ( ! empty( $data['status'] ) && empty( $data['post_status'] ) ) {
				$data['post_status'] = $data['status'];
			}
			if ( ! empty( $data['excerpt'] ) && empty( $data['post_excerpt'] ) ) {
				$data['post_excerpt'] = $data['excerpt'];
			}
			if ( ! empty( $data['featured_image'] ) && empty( $data['image_url'] ) ) {
				$data['image_url'] = $data['featured_image'];
			}
			if ( ! empty( $data['image'] ) && empty( $data['image_url'] ) ) {
				$data['image_url'] = $data['image'];
			}
			if ( ! empty( $data['post_name'] ) && empty( $data['slug'] ) ) {
				$data['slug'] = $data['post_name'];
			}

			// 1. Identify existing post using WordPress native functions (skip when 'none' / Always Create Duplicate Posts is selected)
			if ( 'none' !== $match_by ) {
				if ( ( 'id' === $match_by || ! empty( $data['post_id'] ) ) && ! empty( $data['post_id'] ) ) {
					$p = get_post( (int) $data['post_id'] );
					if ( $p ) {
						$post_id = $p->ID;
					}
				} elseif ( ! empty( $data['id'] ) ) {
					$p = get_post( (int) $data['id'] );
					if ( $p ) {
						$post_id = $p->ID;
					}
				}
			}

			// Match by slug (post_name)
			if ( ! $post_id && ( 'slug' === $match_by || 'post_name' === $match_by ) && ! empty( $data['slug'] ) ) {
				$found_posts = get_posts( [
					'post_type'              => $post_type,
					'name'                   => sanitize_title( $data['slug'] ),
					'post_status'            => 'any',
					'numberposts'            => 1,
					'fields'                 => 'ids',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				] );
				if ( ! empty( $found_posts ) ) {
					$post_id = (int) $found_posts[0];
				}
			}

			// Match by title
			if ( ! $post_id && ! empty( $data['post_title'] ) && ( 'title' === $match_by || empty( $match_by ) || 'sku' === $match_by ) ) {
				$found_posts = get_posts( [
					'post_type'              => $post_type,
					'title'                  => sanitize_text_field( $data['post_title'] ),
					'post_status'            => 'any',
					'numberposts'            => 1,
					'fields'                 => 'ids',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				] );
				if ( ! empty( $found_posts ) ) {
					$post_id = (int) $found_posts[0];
				}
			}

			// 2. Handle Update
			if ( $post_id ) {
				if ( 'create_only' === $action_rule ) {
					return 'skipped';
				}

				$update_args = [ 'ID' => $post_id ];
				if ( ! empty( $data['post_title'] ) ) {
					$update_args['post_title'] = sanitize_text_field( $data['post_title'] );
				}
				if ( ! empty( $data['post_status'] ) ) {
					$update_args['post_status'] = sanitize_key( $data['post_status'] );
				}
				if ( ! empty( $data['post_content'] ) ) {
					$update_args['post_content'] = wp_kses_post( $data['post_content'] );
				}
				if ( ! empty( $data['post_excerpt'] ) ) {
					$update_args['post_excerpt'] = sanitize_textarea_field( $data['post_excerpt'] );
				}

				$saved_id = wp_update_post( $update_args );

				if ( ! empty( $data['categories'] ) ) {
					self::assign_post_categories( $post_id, $data['categories'] );
				}
				if ( ! empty( $data['tags'] ) ) {
					wp_set_post_tags( $post_id, sanitize_text_field( $data['tags'] ), true );
				}
				if ( ! empty( $data['image_url'] ) ) {
					self::attach_featured_image( $post_id, $data['image_url'] );
				}

				// Dynamic Post Meta
				foreach ( $data as $k => $val ) {
					if ( '' === $val || null === $val || Column::is_core_column( 'post', $k ) ) {
						continue;
					}
					revsheet_save_meta_field( $post_id, $k, $val, 'post' );
				}

				return ( ! is_wp_error( $saved_id ) ) ? 'updated' : 'error';
			}

			// 3. Handle Create
			if ( 'update_only' === $action_rule ) {
				return 'skipped';
			}

			if ( empty( $data['post_title'] ) ) {
				return 'skipped';
			}

			$new_id = wp_insert_post( [
				'post_title'   => sanitize_text_field( $data['post_title'] ),
				'post_status'  => ! empty( $data['post_status'] ) ? sanitize_key( $data['post_status'] ) : 'publish',
				'post_type'    => $post_type,
				'post_content' => ! empty( $data['post_content'] ) ? wp_kses_post( $data['post_content'] ) : '',
				'post_excerpt' => ! empty( $data['post_excerpt'] ) ? sanitize_textarea_field( $data['post_excerpt'] ) : '',
			] );

			if ( ! $new_id || is_wp_error( $new_id ) ) {
				return 'error';
			}

			if ( ! empty( $data['categories'] ) ) {
				self::assign_post_categories( $new_id, $data['categories'] );
			}
			if ( ! empty( $data['tags'] ) ) {
				wp_set_post_tags( $new_id, sanitize_text_field( $data['tags'] ), true );
			}
			if ( ! empty( $data['image_url'] ) ) {
				self::attach_featured_image( $new_id, $data['image_url'] );
			}

			// Dynamic Post Meta
			foreach ( $data as $k => $val ) {
				if ( '' === $val || null === $val || Column::is_core_column( 'post', $k ) ) {
					continue;
				}
				revsheet_save_meta_field( $new_id, $k, $val, 'post' );
			}

			return 'created';
		}

		/**
		 * AJAX: Fetch data using WordPress native functions and export directly to Google Sheet
		 */
		public function ajax_export_data() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			$url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
			$tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Products';
			$source    = isset( $_POST['sync_source'] ) ? sanitize_key( $_POST['sync_source'] ) : 'product';
			$cred_id   = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
			$limit     = isset( $_POST['limit'] ) ? max( 10, min( 1000, (int) $_POST['limit'] ) ) : 200;

			if ( empty( $url_or_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Please enter a valid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
			}

			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			$sheet    = new Sheet( $sheet_id, $tab_name, $cred_id );

			// 1. Initialize Headers using Column model
			$headers = Column::get_column_names( $source );
			$sheet->sync_sheet_headers( $headers, false, $source );

			// 2. Retrieve data using WORDPRESS NATIVE FUNCTIONS!
			$rows_data = [];

			switch ( $source ) {
				case 'product':
					if ( function_exists( 'wc_get_products' ) ) {
						// Native WooCommerce Products Fetch with Category & Status Filters
						$post_status = ! empty( $_POST['export_post_status'] ) ? sanitize_text_field( wp_unslash( $_POST['export_post_status'] ) ) : 'publish';
						if ( 'all' === $post_status ) {
							$post_status = [ 'publish', 'draft', 'pending', 'private' ];
						}

						$product_args = [
							'limit'   => $limit,
							'status'  => $post_status,
							'orderby' => 'date',
							'order'   => 'DESC',
						];

						if ( ! empty( $_POST['export_categories'] ) ) {
							$cats = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['export_categories'] ) );
							$cats = array_filter( $cats, function( $c ) { return ! empty( $c ) && 'all' !== $c; } );
							if ( ! empty( $cats ) ) {
								$product_args['category'] = array_values( $cats );
							}
						}

						$products = wc_get_products( $product_args );

						foreach ( $products as $product ) {
							$rows_data[] = Column::extract_product_row_data( $product, $headers );
							if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
								$children_ids = $product->get_children();
								if ( ! empty( $children_ids ) && is_array( $children_ids ) ) {
									foreach ( $children_ids as $child_id ) {
										$child_prod = wc_get_product( $child_id );
										if ( $child_prod ) {
											$rows_data[] = Column::extract_product_row_data( $child_prod, $headers );
										}
									}
								}
							}
						}
					}
					break;

				case 'order':
					if ( function_exists( 'wc_get_orders' ) ) {
						// Native WooCommerce Orders Fetch with Status & Date Range Filters
						$order_status_filter = ! empty( $_POST['export_order_status'] ) ? sanitize_text_field( wp_unslash( $_POST['export_order_status'] ) ) : 'all';
						$order_args = [
							'limit'   => $limit,
							'orderby' => 'date',
							'order'   => 'DESC',
						];

						if ( ! empty( $order_status_filter ) && 'all' !== $order_status_filter ) {
							$order_args['status'] = $order_status_filter;
						}

						if ( ! empty( $_POST['export_order_date_range'] ) ) {
							$range = sanitize_text_field( wp_unslash( $_POST['export_order_date_range'] ) );
							if ( 'today' === $range ) {
								$order_args['date_created'] = '>=' . gmdate( 'Y-m-d 00:00:00' );
							} elseif ( 'this_week' === $range ) {
								$order_args['date_created'] = '>=' . gmdate( 'Y-m-d 00:00:00', strtotime( 'monday this week' ) );
							} elseif ( 'this_month' === $range ) {
								$order_args['date_created'] = '>=' . gmdate( 'Y-m-01 00:00:00' );
							} elseif ( 'last_30_days' === $range ) {
								$order_args['date_created'] = '>=' . gmdate( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
							}
						}

						$orders = wc_get_orders( $order_args );

						foreach ( $orders as $order ) {
							$rows_data[] = Column::extract_order_row_data( $order, $headers );
						}
					}
					break;

				case 'user':
					// Native WordPress Users Fetch with Role Filter
					$user_args = [
						'number'  => $limit,
						'orderby' => 'registered',
						'order'   => 'DESC',
					];

					if ( ! empty( $_POST['export_user_role'] ) && 'all' !== $_POST['export_user_role'] ) {
						$user_args['role'] = sanitize_text_field( wp_unslash( $_POST['export_user_role'] ) );
					}

					$users = get_users( $user_args );

					foreach ( $users as $u ) {
						$rows_data[] = Column::extract_user_row_data( $u, $headers );
					}
					break;

				case 'post':
				default:
					// Native WordPress Posts & CPTs Fetch with Post Type, Status & Category Filter
					$post_type_filter   = ! empty( $_POST['export_post_type'] ) ? sanitize_key( wp_unslash( $_POST['export_post_type'] ) ) : 'all';
					$resolved_post_type = function_exists( 'revsheet_resolve_post_types_for_query' ) ? revsheet_resolve_post_types_for_query( $post_type_filter ) : 'post';
					$post_status_filter = ! empty( $_POST['export_post_status'] ) ? sanitize_text_field( wp_unslash( $_POST['export_post_status'] ) ) : 'publish';
					$post_args = [
						'numberposts' => $limit,
						'post_type'   => $resolved_post_type,
						'post_status' => ( 'all' === $post_status_filter ) ? [ 'publish', 'draft', 'pending', 'private', 'future' ] : $post_status_filter,
					];

					if ( ! empty( $_POST['export_post_categories'] ) ) {
						$post_cats = array_map( 'intval', (array) wp_unslash( $_POST['export_post_categories'] ) );
						$post_cats = array_filter( $post_cats );
						if ( ! empty( $post_cats ) ) {
							$post_args['category__in'] = array_values( $post_cats );
						}
					}

					$posts = get_posts( $post_args );

					foreach ( $posts as $p ) {
						$rows_data[] = Column::extract_post_row_data( $p, $headers );
					}
					break;
			}

			if ( empty( $rows_data ) ) {
				wp_send_json_error( [ 'message' => __( 'No items found in WordPress to export.', 'revboost-store-data-sync' ) ] );
			}

			// Clear previous content or append
			$sheet->update_multiple_row_values( $rows_data, 2 );
			$sheet->update_google_sheet_dropdowns( false, $source );

			$sheet_url = 'https://docs.google.com/spreadsheets/d/' . $sheet_id . '/edit';

			wp_send_json_success( [
				/* translators: %d: number of exported records */
				'message'   => sprintf( __( 'Successfully exported %d records to Google Sheet!', 'revboost-store-data-sync' ), count( $rows_data ) ),
				'count'     => count( $rows_data ),
				'sheet_url' => $sheet_url,
				'tab_name'  => $tab_name,
			] );
		}

		/**
		 * AJAX: Batch Export Orders to Google Sheets in chunks using WordPress/WooCommerce native functions.
		 */
		public function ajax_batch_export_orders() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			if ( ! function_exists( 'wc_get_orders' ) ) {
				wp_send_json_error( [ 'message' => __( 'WooCommerce is not active.', 'revboost-store-data-sync' ) ] );
			}

			$task_id    = isset( $_POST['task_id'] ) ? sanitize_key( $_POST['task_id'] ) : '';
			$offset     = isset( $_POST['offset'] ) ? max( 0, intval( $_POST['offset'] ) ) : 0;
			$batch_size = isset( $_POST['batch_size'] ) ? max( 10, min( 500, intval( $_POST['batch_size'] ) ) ) : 200;
			if ( 0 === $offset ) {
				$pending = get_option( 'revsheet_pending_import_sync', [] );
				if ( is_array( $pending ) && isset( $pending['order'] ) ) {
					unset( $pending['order'] );
					update_option( 'revsheet_pending_import_sync', $pending );
				}
			}

			$task = null;
			if ( ! empty( $task_id ) && function_exists( 'revsheet_get_task' ) ) {
				$task = revsheet_get_task( $task_id );
			}

			$url_or_id = '';
			$tab_name  = 'Orders';
			$cred_id   = '';
			$headers   = [];

			if ( $task ) {
				$url_or_id = ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'];
				$tab_name  = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Orders';
				$cred_id   = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';
				if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
					foreach ( $task['mapping'] as $m ) {
						if ( ! empty( $m['header'] ) ) {
							$headers[] = $m['header'];
						}
					}
				}
			} else {
				$url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
				$tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Orders';
				$cred_id   = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
				if ( ! empty( $_POST['headers'] ) && is_array( $_POST['headers'] ) ) {
					$headers = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['headers'] ) );
				}
			}

			if ( empty( $url_or_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Invalid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
			}

			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			$sheet    = new Sheet( $sheet_id, $tab_name, $cred_id );
			$sheet->setSource( 'order' );

			if ( empty( $headers ) ) {
				$headers = Column::get_column_names( 'order' );
			}

			$is_split_by_cat = ( ! empty( $_POST['split_by_category'] ) && in_array( $_POST['split_by_category'], [ 'yes', '1', true ], true ) ) || ( $task && ! empty( $task['filters']['split_by_category'] ) && in_array( $task['filters']['split_by_category'], [ 'yes', '1', true ], true ) );

			// 1. Initial Batch (offset == 0): Clean sheet, ensure tab, write Row 1 headers & apply freeze
			if ( 0 === $offset ) {
				$this->safe_initialize_sheet( $sheet, $headers );
			}

			// 2. Query Orders with WC Native Functions
			$task_filters        = ( $task && ! empty( $task['filters'] ) && is_array( $task['filters'] ) ) ? $task['filters'] : [];
			$order_status_filter = ! empty( $_POST['export_order_status'] ) ? sanitize_text_field( wp_unslash( $_POST['export_order_status'] ) ) : ( ! empty( $task_filters['export_order_status'] ) ? sanitize_text_field( $task_filters['export_order_status'] ) : ( ! empty( $task_filters['order_statuses'] ) && is_string( $task_filters['order_statuses'] ) ? sanitize_text_field( $task_filters['order_statuses'] ) : 'all' ) );
			$count_args = [
				'limit'  => -1,
				'return' => 'ids',
			];
			if ( ! empty( $order_status_filter ) && 'all' !== $order_status_filter ) {
				$count_args['status'] = $order_status_filter;
			}
			$date_range_val = ! empty( $_POST['export_order_date_range'] ) ? sanitize_text_field( wp_unslash( $_POST['export_order_date_range'] ) ) : ( ! empty( $task_filters['export_order_date_range'] ) ? sanitize_text_field( $task_filters['export_order_date_range'] ) : '' );
			if ( ! empty( $date_range_val ) ) {
				$range = $date_range_val;
				if ( 'today' === $range ) {
					$count_args['date_created'] = '>=' . gmdate( 'Y-m-d 00:00:00' );
				} elseif ( 'this_week' === $range ) {
					$count_args['date_created'] = '>=' . gmdate( 'Y-m-d 00:00:00', strtotime( 'monday this week' ) );
				} elseif ( 'this_month' === $range ) {
					$count_args['date_created'] = '>=' . gmdate( 'Y-m-01 00:00:00' );
				} elseif ( 'last_30_days' === $range ) {
					$count_args['date_created'] = '>=' . gmdate( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
				}
			}

			$total_order_ids = wc_get_orders( $count_args );
			$total_count     = count( $total_order_ids );

			if ( 0 === $total_count ) {
				wp_send_json_success( [
					'total'       => 0,
					'processed'   => 0,
					'offset'      => 0,
					'batch_size'  => $batch_size,
					'is_complete' => true,
					'percentage'  => 100,
					'message'     => __( 'No orders found to export.', 'revboost-store-data-sync' ),
				] );
			}

			// Fetch this specific batch
			$fetch_args = [
				'limit'   => $batch_size,
				'offset'  => $offset,
				'orderby' => 'date',
				'order'   => 'DESC',
			];
			if ( ! empty( $order_status_filter ) && 'all' !== $order_status_filter ) {
				$fetch_args['status'] = $order_status_filter;
			}
			if ( ! empty( $count_args['date_created'] ) ) {
				$fetch_args['date_created'] = $count_args['date_created'];
			}

			$orders     = wc_get_orders( $fetch_args );
			$batch_rows = [];

			foreach ( $orders as $order ) {
				$batch_rows[] = Column::extract_order_row_data( $order, $headers );
			}

			$current_batch_count = count( $batch_rows );
			$start_row           = 2 + $offset; // Headers occupy Row 1

			if ( $current_batch_count > 0 ) {
				$sheet->update_multiple_row_values( $batch_rows, $start_row );
			}

			$new_offset  = $offset + $current_batch_count;
			$is_complete = ( $new_offset >= $total_count || $current_batch_count < $batch_size );
			$percentage  = $total_count > 0 ? min( 100, round( ( $new_offset / $total_count ) * 100 ) ) : 100;

			// If complete, update task stats and dropdown validations
			if ( $is_complete ) {
				if ( $task && function_exists( 'revsheet_save_task' ) ) {
					$task['last_sync']    = current_time( 'mysql' );
					$task['synced_count'] = $new_offset;
					revsheet_save_task( $task );
				}
				$sheet->update_google_sheet_dropdowns( false, 'order' );
			}

			wp_send_json_success( [
				'total'       => $total_count,
				'processed'   => $current_batch_count,
				'offset'      => $new_offset,
				'batch_size'  => $batch_size,
				'is_complete' => $is_complete,
				'percentage'  => $percentage,
				'message'     => sprintf(
					/* translators: 1: start offset, 2: end offset, 3: total count, 4: percentage complete */
					__( 'Exported batch: orders %1$d to %2$d of %3$d (%4$d%%).', 'revboost-store-data-sync' ),
					$offset + 1,
					$new_offset,
					$total_count,
					$percentage
				),
			] );
		}

		/**
		 * AJAX: Batch Export Products to Google Sheets in chunks using WordPress/WooCommerce native functions.
		 */
		public function ajax_batch_export_products() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			if ( ! function_exists( 'wc_get_products' ) ) {
				wp_send_json_error( [ 'message' => __( 'WooCommerce is not active.', 'revboost-store-data-sync' ) ] );
			}

			$task_id    = isset( $_POST['task_id'] ) ? sanitize_key( $_POST['task_id'] ) : '';
			$offset     = isset( $_POST['offset'] ) ? max( 0, intval( $_POST['offset'] ) ) : 0;
			$batch_size = isset( $_POST['batch_size'] ) ? max( 10, min( 500, intval( $_POST['batch_size'] ) ) ) : 200;
			if ( 0 === $offset ) {
				$pending = get_option( 'revsheet_pending_import_sync', [] );
				if ( is_array( $pending ) && isset( $pending['product'] ) ) {
					unset( $pending['product'] );
					update_option( 'revsheet_pending_import_sync', $pending );
				}
			}

			$task = null;
			if ( ! empty( $task_id ) && function_exists( 'revsheet_get_task' ) ) {
				$task = revsheet_get_task( $task_id );
			}

			$url_or_id = '';
			$tab_name  = 'Products';
			$cred_id   = '';
			$headers   = [];

			if ( $task ) {
				$url_or_id = ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'];
				$tab_name  = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Products';
				$cred_id   = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';
				if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
					foreach ( $task['mapping'] as $m ) {
						if ( ! empty( $m['header'] ) ) {
							$headers[] = $m['header'];
						}
					}
				}
			} else {
				$url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
				$tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Products';
				$cred_id   = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
				if ( ! empty( $_POST['headers'] ) && is_array( $_POST['headers'] ) ) {
					$headers = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['headers'] ) );
				}
			}

			if ( empty( $url_or_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Invalid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
			}

			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			$sheet    = new Sheet( $sheet_id, $tab_name, $cred_id );
			$sheet->setSource( 'product' );

			if ( empty( $headers ) ) {
				$headers = Column::get_column_names( 'product' );
			}

			$is_split_by_cat = ( ! empty( $_POST['split_by_category'] ) && in_array( $_POST['split_by_category'], [ 'yes', '1', true ], true ) ) || ( $task && ! empty( $task['filters']['split_by_category'] ) && in_array( $task['filters']['split_by_category'], [ 'yes', '1', true ], true ) );

			// 1. Initial Batch (offset == 0): Clean sheet, ensure tab, write Row 1 headers & apply freeze
			if ( 0 === $offset ) {
				$this->safe_initialize_sheet( $sheet, $headers );
			}

			// 2. Query Products with WC Native Functions
			$task_filters = ( $task && ! empty( $task['filters'] ) && is_array( $task['filters'] ) ) ? $task['filters'] : [];

			$post_status = ! empty( $_POST['export_post_status'] ) ? sanitize_text_field( wp_unslash( $_POST['export_post_status'] ) ) : ( ! empty( $task_filters['export_post_status'] ) ? sanitize_text_field( $task_filters['export_post_status'] ) : 'all' );
			if ( 'all' === $post_status ) {
				$post_status = [ 'publish', 'draft', 'pending', 'private' ];
			} elseif ( empty( $post_status ) ) {
				$post_status = 'publish';
			}

			$category_filter = [];
			$raw_cats = ! empty( $_POST['export_categories'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['export_categories'] ) ) : ( ! empty( $task_filters['export_categories'] ) ? $task_filters['export_categories'] : [] );
			if ( ! empty( $raw_cats ) ) {
				$cats = (array) $raw_cats;
				$cats = array_filter( $cats, function( $c ) { return ! empty( $c ) && 'all' !== $c; } );
				if ( ! empty( $cats ) ) {
					$category_filter = array_values( $cats );
				}
			}

			$count_args = [
				'limit'  => -1,
				'return' => 'ids',
				'status' => $post_status,
			];
			if ( ! empty( $category_filter ) ) {
				$count_args['category'] = $category_filter;
			}

			$total_product_ids = wc_get_products( $count_args );
			$total_count       = count( $total_product_ids );

			if ( 0 === $total_count ) {
				wp_send_json_success( [
					'total'       => 0,
					'processed'   => 0,
					'offset'      => 0,
					'batch_size'  => $batch_size,
					'is_complete' => true,
					'percentage'  => 100,
					'message'     => __( 'No products found to export.', 'revboost-store-data-sync' ),
				] );
			}

			// Fetch this specific batch
			$fetch_args = [
				'limit'   => $batch_size,
				'offset'  => $offset,
				'orderby' => 'date',
				'order'   => 'DESC',
				'status'  => $post_status,
			];
			if ( ! empty( $category_filter ) ) {
				$fetch_args['category'] = $category_filter;
			}

			$products   = wc_get_products( $fetch_args );
			$batch_rows = [];

			foreach ( $products as $product ) {
				$batch_rows[] = Column::extract_product_row_data( $product, $headers );
				// If variable product, also export its child variations with their parent_id and type
				if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
					$children_ids = $product->get_children();
					if ( ! empty( $children_ids ) && is_array( $children_ids ) ) {
						foreach ( $children_ids as $child_id ) {
							$child_prod = wc_get_product( $child_id );
							if ( $child_prod ) {
								$batch_rows[] = Column::extract_product_row_data( $child_prod, $headers );
							}
						}
					}
				}
			}

			$sheet_row_offset    = isset( $_POST['sheet_row_offset'] ) ? max( 2, intval( $_POST['sheet_row_offset'] ) ) : ( 2 + $offset );
			$current_batch_count = count( $batch_rows );
			$start_row           = $sheet_row_offset;

			if ( $current_batch_count > 0 ) {
				if ( $is_split_by_cat ) {
					// B2B Wholesale: Group and write products into their selected category tabs
					$split_cat_filter = function_exists( 'revsheet_resolve_split_category_filter' )
						? revsheet_resolve_split_category_filter( $task_filters, $_POST )
						: $category_filter;

					$cat_batches = [];
					if ( 0 === $offset && ! empty( $split_cat_filter ) && function_exists( 'revsheet_get_tab_names_from_category_filter' ) ) {
						foreach ( revsheet_get_tab_names_from_category_filter( $split_cat_filter ) as $pre_tab_name ) {
							$cat_batches[ $pre_tab_name ] = [];
						}
					}

					foreach ( $products as $product ) {
						$cat_names = function_exists( 'revsheet_get_product_split_tab_names' )
							? revsheet_get_product_split_tab_names( $product, $split_cat_filter )
							: [];

						if ( empty( $cat_names ) ) {
							continue;
						}

						$p_row = Column::extract_product_row_data( $product, $headers );
						$var_rows = [];
						if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
							$children_ids = $product->get_children();
							if ( ! empty( $children_ids ) && is_array( $children_ids ) ) {
								foreach ( $children_ids as $child_id ) {
									$child_prod = wc_get_product( $child_id );
									if ( $child_prod ) {
										$var_rows[] = Column::extract_product_row_data( $child_prod, $headers );
									}
								}
							}
						}

						foreach ( $cat_names as $cname ) {
							if ( ! isset( $cat_batches[ $cname ] ) ) {
								$cat_batches[ $cname ] = [];
							}
							$cat_batches[ $cname ][] = $p_row;
							foreach ( $var_rows as $vr ) {
								$cat_batches[ $cname ][] = $vr;
							}
						}
					}

					// 1. Populate/Update the master tab ($sheet)
					$sheet->update_multiple_row_values( $batch_rows, $start_row );
					$sheet->update_google_sheet_dropdowns( false, 'product' );

					// 2. Populate/Update each category tab
					foreach ( $cat_batches as $cname => $crows ) {
						$cat_sheet = new Sheet( $sheet_id, $cname, $cred_id );
						$cat_sheet->setSource( 'product' );
						$cat_sheet->check_or_create_tab( $cname );
						$cat_sheet->sync_sheet_headers( $headers, false, 'product' );
						if ( ! empty( $crows ) ) {
							$first_cols = $cat_sheet->get_first_columns();
							$cat_start_row = ! empty( $first_cols ) ? ( count( $first_cols ) + 1 ) : 2;
							$cat_sheet->update_multiple_row_values( $crows, $cat_start_row );
							$cat_sheet->update_google_sheet_dropdowns( false, 'product' );
						}
					}
				} else {
					$sheet->update_multiple_row_values( $batch_rows, $start_row );
				}
			}

			$new_sheet_row_offset = $sheet_row_offset + $current_batch_count;
			$new_offset           = $offset + count( $products );
			$is_complete          = ( $new_offset >= $total_count || count( $products ) < $batch_size );
			$percentage           = $total_count > 0 ? min( 100, round( ( $new_offset / $total_count ) * 100 ) ) : 100;

			// If complete, update task stats and dropdown validations
			if ( $is_complete ) {
				if ( $task && function_exists( 'revsheet_save_task' ) ) {
					$task['last_sync']    = current_time( 'mysql' );
					$task['synced_count'] = $new_sheet_row_offset - 2;
					revsheet_save_task( $task );
				}
				$sheet->update_google_sheet_dropdowns( false, 'product' );
			}

			wp_send_json_success( [
				'total'            => $total_count,
				'processed'        => $current_batch_count,
				'offset'           => $new_offset,
				'sheet_row_offset' => $new_sheet_row_offset,
				'batch_size'       => $batch_size,
				'is_complete'      => $is_complete,
				'percentage'       => $percentage,
				'message'          => sprintf(
					/* translators: 1: start offset, 2: end offset, 3: total count, 4: percentage complete */
					__( 'Exported batch: products %1$d to %2$d of %3$d (%4$d%%).', 'revboost-store-data-sync' ),
					$offset + 1,
					min( $total_count, $new_offset ),
					$total_count,
					$percentage
				),
			] );
		}

		/**
		 * AJAX: Batch Export WordPress Users to Google Sheets in chunks using WordPress native functions.
		 */
		public function ajax_batch_export_users() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			$task_id    = isset( $_POST['task_id'] ) ? sanitize_key( $_POST['task_id'] ) : '';
			$offset     = isset( $_POST['offset'] ) ? max( 0, intval( $_POST['offset'] ) ) : 0;
			$batch_size = isset( $_POST['batch_size'] ) ? max( 10, min( 500, intval( $_POST['batch_size'] ) ) ) : 200;
			if ( 0 === $offset ) {
				$pending = get_option( 'revsheet_pending_import_sync', [] );
				if ( is_array( $pending ) && isset( $pending['user'] ) ) {
					unset( $pending['user'] );
					update_option( 'revsheet_pending_import_sync', $pending );
				}
			}

			$task = null;
			if ( ! empty( $task_id ) && function_exists( 'revsheet_get_task' ) ) {
				$task = revsheet_get_task( $task_id );
			}

			$url_or_id = '';
			$tab_name  = 'Users';
			$cred_id   = '';
			$headers   = [];

			if ( $task ) {
				$url_or_id = ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'];
				$tab_name  = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Users';
				$cred_id   = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';
				if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
					foreach ( $task['mapping'] as $m ) {
						if ( ! empty( $m['header'] ) ) {
							$headers[] = $m['header'];
						}
					}
				}
			} else {
				$url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
				$tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Users';
				$cred_id   = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
				if ( ! empty( $_POST['headers'] ) && is_array( $_POST['headers'] ) ) {
					$headers = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['headers'] ) );
				}
			}

			if ( empty( $url_or_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Invalid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
			}

			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			$sheet    = new Sheet( $sheet_id, $tab_name, $cred_id );
			$sheet->setSource( 'user' );

			if ( empty( $headers ) ) {
				$headers = Column::get_column_names( 'user' );
			}

			$is_split_by_cat = ( ! empty( $_POST['split_by_category'] ) && in_array( $_POST['split_by_category'], [ 'yes', '1', true ], true ) ) || ( $task && ! empty( $task['filters']['split_by_category'] ) && in_array( $task['filters']['split_by_category'], [ 'yes', '1', true ], true ) );

			// 1. Initial Batch (offset == 0): Clean sheet, ensure tab, write Row 1 headers & apply freeze
			if ( 0 === $offset ) {
				$this->safe_initialize_sheet( $sheet, $headers );
			}

			// 2. Query Users Count
			$user_role_filter = ! empty( $_POST['export_user_role'] ) ? sanitize_text_field( wp_unslash( $_POST['export_user_role'] ) ) : '';
			$count_args = [ 'fields' => 'ID' ];
			if ( ! empty( $user_role_filter ) && 'all' !== $user_role_filter ) {
				$count_args['role'] = $user_role_filter;
			}
			$all_user_ids = get_users( $count_args );
			$total_count  = count( $all_user_ids );

			if ( 0 === $total_count ) {
				wp_send_json_success( [
					'total'       => 0,
					'processed'   => 0,
					'offset'      => 0,
					'batch_size'  => $batch_size,
					'is_complete' => true,
					'percentage'  => 100,
					'message'     => __( 'No users found to export.', 'revboost-store-data-sync' ),
				] );
			}

			// Fetch this specific batch
			$fetch_args = [
				'number'  => $batch_size,
				'offset'  => $offset,
				'orderby' => 'registered',
				'order'   => 'DESC',
			];
			if ( ! empty( $user_role_filter ) && 'all' !== $user_role_filter ) {
				$fetch_args['role'] = $user_role_filter;
			}

			$users      = get_users( $fetch_args );
			$batch_rows = [];

			foreach ( $users as $u ) {
				$batch_rows[] = Column::extract_user_row_data( $u, $headers );
			}

			$current_batch_count = count( $batch_rows );
			$start_row           = 2 + $offset; // Headers occupy Row 1

			if ( $current_batch_count > 0 ) {
				$sheet->update_multiple_row_values( $batch_rows, $start_row );
			}

			$new_offset  = $offset + $current_batch_count;
			$is_complete = ( $new_offset >= $total_count || $current_batch_count < $batch_size );
			$percentage  = $total_count > 0 ? min( 100, round( ( $new_offset / $total_count ) * 100 ) ) : 100;

			// If complete, update task stats and dropdown validations
			if ( $is_complete ) {
				if ( $task && function_exists( 'revsheet_save_task' ) ) {
					$task['last_sync']    = current_time( 'mysql' );
					$task['synced_count'] = $new_offset;
					revsheet_save_task( $task );
				}
				$sheet->update_google_sheet_dropdowns( false, 'user' );
			}

			wp_send_json_success( [
				'total'       => $total_count,
				'processed'   => $current_batch_count,
				'offset'      => $new_offset,
				'batch_size'  => $batch_size,
				'is_complete' => $is_complete,
				'percentage'  => $percentage,
				'message'     => sprintf(
					/* translators: 1: start offset, 2: end offset, 3: total count, 4: percentage complete */
					__( 'Exported batch: users %1$d to %2$d of %3$d (%4$d%%).', 'revboost-store-data-sync' ),
					$offset + 1,
					$new_offset,
					$total_count,
					$percentage
				),
			] );
		}

		/**
		 * AJAX: Batch Export WordPress Posts to Google Sheets in chunks using WordPress native functions.
		 */
		public function ajax_batch_export_posts() {
			check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
			}

			$task_id    = isset( $_POST['task_id'] ) ? sanitize_key( $_POST['task_id'] ) : '';
			$offset     = isset( $_POST['offset'] ) ? max( 0, intval( $_POST['offset'] ) ) : 0;
			$batch_size = isset( $_POST['batch_size'] ) ? max( 10, min( 500, intval( $_POST['batch_size'] ) ) ) : 200;
			if ( 0 === $offset ) {
				$pending = get_option( 'revsheet_pending_import_sync', [] );
				if ( is_array( $pending ) && isset( $pending['post'] ) ) {
					unset( $pending['post'] );
					update_option( 'revsheet_pending_import_sync', $pending );
				}
			}

			$task = null;
			if ( ! empty( $task_id ) && function_exists( 'revsheet_get_task' ) ) {
				$task = revsheet_get_task( $task_id );
			}

			$url_or_id = '';
			$tab_name  = 'Posts';
			$cred_id   = '';
			$headers   = [];

			if ( $task ) {
				$url_or_id = ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'];
				$tab_name  = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Posts';
				$cred_id   = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';
				if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
					foreach ( $task['mapping'] as $m ) {
						if ( ! empty( $m['header'] ) ) {
							$headers[] = $m['header'];
						}
					}
				}
			} else {
				$url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
				$tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Posts';
				$cred_id   = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
				if ( ! empty( $_POST['headers'] ) && is_array( $_POST['headers'] ) ) {
					$headers = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['headers'] ) );
				}
			}

			if ( empty( $url_or_id ) ) {
				wp_send_json_error( [ 'message' => __( 'Invalid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
			}

			$sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
			$sheet    = new Sheet( $sheet_id, $tab_name, $cred_id );
			$sheet->setSource( 'post' );

			if ( empty( $headers ) ) {
				$headers = Column::get_column_names( 'post' );
			}

			$is_split_by_cat = ( ! empty( $_POST['split_by_category'] ) && in_array( $_POST['split_by_category'], [ 'yes', '1', true ], true ) ) || ( $task && ! empty( $task['filters']['split_by_category'] ) && in_array( $task['filters']['split_by_category'], [ 'yes', '1', true ], true ) );

			// 1. Initial Batch (offset == 0): Clean sheet, ensure tab, write Row 1 headers & apply freeze
			if ( 0 === $offset ) {
				$this->safe_initialize_sheet( $sheet, $headers );
			}

			$task_filters        = ( $task && ! empty( $task['filters'] ) && is_array( $task['filters'] ) ) ? $task['filters'] : [];
			$post_type_filter    = ! empty( $_POST['export_post_type'] ) ? sanitize_key( wp_unslash( $_POST['export_post_type'] ) ) : ( ! empty( $task_filters['export_post_type'] ) ? sanitize_key( $task_filters['export_post_type'] ) : 'all' );
			$resolved_post_type  = function_exists( 'revsheet_resolve_post_types_for_query' ) ? revsheet_resolve_post_types_for_query( $post_type_filter ) : 'post';
			$post_status_filter  = ! empty( $_POST['export_post_status_select'] ) ? sanitize_text_field( wp_unslash( $_POST['export_post_status_select'] ) ) : ( ! empty( $task_filters['export_post_status_select'] ) ? sanitize_text_field( $task_filters['export_post_status_select'] ) : ( ! empty( $_POST['export_post_status'] ) ? sanitize_text_field( wp_unslash( $_POST['export_post_status'] ) ) : ( ! empty( $task_filters['export_post_status'] ) ? sanitize_text_field( $task_filters['export_post_status'] ) : 'publish' ) ) );
			$status_arg          = ( 'all' === $post_status_filter ) ? [ 'publish', 'draft', 'pending', 'private', 'future' ] : $post_status_filter;

			$post_cat_filter     = ! empty( $_POST['export_post_categories'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['export_post_categories'] ) ) : ( ! empty( $task_filters['export_post_categories'] ) ? (array) $task_filters['export_post_categories'] : [] );
			$post_cats_clean     = array_filter( (array) $post_cat_filter, function( $c ) { return ! empty( $c ) && 'all' !== $c; } );

			$count_args = [
				'numberposts' => -1,
				'post_type'   => $resolved_post_type,
				'post_status' => $status_arg,
				'fields'      => 'ids',
			];
			if ( ! empty( $post_cats_clean ) ) {
				$count_args['category__in'] = array_map( 'intval', array_values( $post_cats_clean ) );
			}
			$all_post_ids = get_posts( $count_args );
			$total_count  = count( $all_post_ids );

			if ( 0 === $total_count ) {
				wp_send_json_success( [
					'total'       => 0,
					'processed'   => 0,
					'offset'      => 0,
					'batch_size'  => $batch_size,
					'is_complete' => true,
					'percentage'  => 100,
					'message'     => __( 'No posts found to export.', 'revboost-store-data-sync' ),
				] );
			}

			$fetch_args = [
				'numberposts' => $batch_size,
				'offset'      => $offset,
				'post_type'   => $resolved_post_type,
				'post_status' => $status_arg,
				'orderby'     => 'date',
				'order'       => 'DESC',
			];
			if ( ! empty( $post_cats_clean ) ) {
				$fetch_args['category__in'] = array_map( 'intval', array_values( $post_cats_clean ) );
			}

			$posts      = get_posts( $fetch_args );
			$batch_rows = [];

			foreach ( $posts as $p ) {
				$batch_rows[] = Column::extract_post_row_data( $p, $headers );
			}

			$current_batch_count = count( $batch_rows );
			$start_row           = 2 + $offset;

			if ( $current_batch_count > 0 ) {
				$sheet->update_multiple_row_values( $batch_rows, $start_row );
			}

			$new_offset  = $offset + $current_batch_count;
			$is_complete = ( $new_offset >= $total_count || $current_batch_count < $batch_size );
			$percentage  = $total_count > 0 ? min( 100, round( ( $new_offset / $total_count ) * 100 ) ) : 100;

			if ( $is_complete ) {
				if ( $task && function_exists( 'revsheet_save_task' ) ) {
					$task['last_sync']    = current_time( 'mysql' );
					$task['synced_count'] = $new_offset;
					revsheet_save_task( $task );
				}
				$sheet->update_google_sheet_dropdowns( false, 'post' );
			}

			wp_send_json_success( [
				'total'       => $total_count,
				'processed'   => $current_batch_count,
				'offset'      => $new_offset,
				'batch_size'  => $batch_size,
				'is_complete' => $is_complete,
				'percentage'  => $percentage,
				'message'     => sprintf(
					/* translators: 1: start offset, 2: end offset, 3: total count, 4: percentage complete */
					__( 'Exported batch: posts %1$d to %2$d of %3$d (%4$d%%).', 'revboost-store-data-sync' ),
					$offset + 1,
					$new_offset,
					$total_count,
					$percentage
				),
			] );
		}

		/**
		 * Initialize a Google Sheet tab safely and surface API errors as JSON responses
		 * instead of uncaught fatal exceptions during AJAX batch exports.
		 *
		 * @param Sheet $sheet   Initialized Sheet client instance.
		 * @param array $headers Header row columns.
		 * @return void
		 */
		protected function safe_initialize_sheet( $sheet, $headers ) {
			try {
				$sheet->initialize( $headers );
			} catch ( \Throwable $e ) {
				wp_send_json_error( [
					'message' => $e->getMessage(),
				] );
			}
		}
	}

	class_alias( '\Revsheet\Importer', '\Revsheet\BatchImporter' );
	class_alias( '\Revsheet\Importer', '\RevBoostSheetSync\Importer' );
	class_alias( '\Revsheet\Importer', '\RevBoostSheetSync\BatchImporter' );

	// Instantiate Importer
	new Importer();
}
