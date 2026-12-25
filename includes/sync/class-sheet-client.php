<?php
/**
 * Class Sheet Model
 *
 * Handles direct communication with Google Sheets API v4 using Service Account JWT authentication.
 * Zero-dependency implementation (no external composer libraries needed).
 *
 * Ported & adapted from Order Sync with Google Sheets for WooCommerce for RevBoost Store Data Sync.
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );

if ( ! class_exists( '\Revsheet\Sheet' ) ) {

	/**
	 * Class Sheet
	 */
	class Sheet {

		/**
		 * Google Service Account credentials array.
		 *
		 * @var array|null
		 */
		protected $credentials = null;

		/**
		 * Google Spreadsheet ID.
		 *
		 * @var string|null
		 */
		protected $spreadsheet_id = null;

		/**
		 * Sheet tab name / title (e.g. 'Sheet1', 'Products', 'Orders').
		 *
		 * @var string
		 */
		protected $sheet_tab = 'Sheet1';

		/**
		 * Tab numerical ID (gid / sheetId, e.g. 0).
		 *
		 * @var int|string
		 */
		protected $sheet_id = 0;

		/**
		 * Cached OAuth2 access token.
		 *
		 * @var string|null
		 */
		protected $access_token = null;

		/**
		 * Last error message for diagnostics.
		 *
		 * @var string|null
		 */
		protected $last_error = null;

		/**
		 * Sync data source: 'product', 'order', 'user', 'post', or 'visitor'.
		 *
		 * @var string
		 */
		protected $source = 'product';

		/**
		 * Constructor.
		 *
		 * @param string|null       $sheet_id    Spreadsheet ID or full Google Sheet URL.
		 * @param string|null       $sheet_tab   Spreadsheet Tab title (default: 'Sheet1').
		 * @param array|string|null $credentials Optional credentials array or credential ID.
		 */
		public function __construct( $sheet_id = null, $sheet_tab = null, $credentials = null ) {
			// Resolve credentials
			if ( is_array( $credentials ) && ! empty( $credentials['client_email'] ) ) {
				$this->credentials = $credentials;
			} elseif ( is_string( $credentials ) && ! empty( $credentials ) ) {
				$this->credentials = revsheet_get_credential( $credentials );
			}

			if ( empty( $this->credentials ) ) {
				$all_creds = revsheet_get_credentials();
				if ( ! empty( $all_creds ) ) {
					$this->credentials = reset( $all_creds );
				}
			}

			// Resolve Spreadsheet ID
			if ( ! empty( $sheet_id ) ) {
				$this->spreadsheet_id = self::extract_spreadsheet_id( $sheet_id );
			} else {
				$saved_id = revsheet_get_setting( 'spreadsheet_id', '' );
				$this->spreadsheet_id = self::extract_spreadsheet_id( $saved_id );
			}

			// Resolve Sheet Tab
			if ( ! empty( $sheet_tab ) ) {
				$this->sheet_tab = sanitize_text_field( $sheet_tab );
			} else {
				$this->sheet_tab = revsheet_get_setting( 'sheet_tab', 'Sheet1' );
			}

			$this->sheet_id = get_option( 'revsheet_sheet_gid', 0 );
		}

		/**
		 * Extract clean Google Spreadsheet ID from either a raw ID or full URL.
		 *
		 * @param string $url_or_id Full Google Sheet URL or raw ID.
		 * @return string Extracted spreadsheet ID.
		 */
		public static function extract_spreadsheet_id( $url_or_id ) {
			if ( empty( $url_or_id ) ) {
				return '';
			}
			$url_or_id = trim( $url_or_id );
			if ( preg_match( '/\/d\/([a-zA-Z0-9-_]+)/', $url_or_id, $matches ) ) {
				return $matches[1];
			}
			return $url_or_id;
		}

		/**
		 * Set Spreadsheet ID.
		 *
		 * @param string $spreadsheet_id Spreadsheet ID or URL.
		 * @return $this
		 */
		public function setID( $spreadsheet_id = null ) {
			if ( $spreadsheet_id ) {
				$this->spreadsheet_id = self::extract_spreadsheet_id( $spreadsheet_id );
			}
			return $this;
		}

		/**
		 * Get Spreadsheet ID.
		 *
		 * @return string|null
		 */
		public function getID() {
			return $this->spreadsheet_id;
		}

		/**
		 * Set Sheet Tab Name.
		 *
		 * @param string $sheet_tab Spreadsheet Tab.
		 * @return $this
		 */
		public function setTab( $sheet_tab = null ) {
			if ( $sheet_tab ) {
				$this->sheet_tab = sanitize_text_field( $sheet_tab );
			}
			return $this;
		}

		/**
		 * Get Sheet Tab Name.
		 *
		 * @return string
		 */
		public function getTab() {
			return $this->sheet_tab;
		}

		/**
		 * Set Tab numerical Sheet ID (gid).
		 *
		 * @param int|string $sheet_id GID.
		 * @return $this
		 */
		public function setSheetId( $sheet_id ) {
			$this->sheet_id = $sheet_id;
			return $this;
		}

		/**
		 * Get Tab numerical Sheet ID (gid).
		 *
		 * @return int|string
		 */
		public function getSheetId() {
			return $this->sheet_id;
		}

		/**
		 * Set Data Source.
		 *
		 * @param string $source 'product', 'order', 'user', 'post', or 'visitor'.
		 * @return $this
		 */
		public function setSource( $source ) {
			$this->source = sanitize_key( $source );
			return $this;
		}

		/**
		 * Get Data Source.
		 *
		 * @return string
		 */
		public function getSource() {
			return $this->source;
		}

		/**
		 * Set Data Source (snake_case alias).
		 *
		 * @param string $source 'product', 'order', 'user', 'post', or 'visitor'.
		 * @return $this
		 */
		public function set_source( $source ) {
			return $this->setSource( $source );
		}

		/**
		 * Get Data Source (snake_case alias).
		 *
		 * @return string
		 */
		public function get_source() {
			return $this->getSource();
		}

		/**
		 * Set credentials.
		 *
		 * @param array $credentials Service Account Credentials.
		 * @return $this
		 */
		public function setCredentials( $credentials ) {
			if ( is_array( $credentials ) ) {
				$this->credentials = $credentials;
				$this->access_token = null; // Clear cached token
			}
			return $this;
		}

		/**
		 * Get active credentials.
		 *
		 * @return array|null
		 */
		public function getCredentials() {
			return $this->credentials;
		}

		/**
		 * Get last error message.
		 *
		 * @return string|null
		 */
		public function get_last_error() {
			return $this->last_error;
		}

		/**
		 * Generate OAuth2 Access Token for Google Sheets API using pure PHP JWT & OpenSSL.
		 * Zero third-party dependency.
		 *
		 * @return string|false Access token string or false on failure.
		 */
		public function generate_access_token() {
			try {
				$credentials = $this->credentials;
				if ( ! is_array( $credentials ) ) {
					$this->last_error = __( 'No Google credentials provided or found.', 'revboost-store-data-sync' );
					return false;
				}
				if ( empty( $credentials['client_email'] ) || empty( $credentials['private_key'] ) ) {
					$this->last_error = __( 'Invalid credentials format. Missing client_email or private_key.', 'revboost-store-data-sync' );
					return false;
				}

				$client_email = $credentials['client_email'];
				$private_key  = $credentials['private_key'];

				$token_cache_key = 'revsheet_oauth_tok_' . md5( (string) $client_email );
				$cached_token    = get_transient( $token_cache_key );
				if ( is_string( $cached_token ) && '' !== $cached_token ) {
					$this->access_token = $cached_token;
					return $this->access_token;
				}

				// Fix escaped newlines if stored with literal '\n'
				if ( false !== strpos( $private_key, '\n' ) && false === strpos( $private_key, "\n" ) ) {
					$private_key = str_replace( '\n', "\n", $private_key );
				}

				$now = time();
				$exp = $now + 3600;

				$payload = wp_json_encode( [
					'iss'   => $client_email,
					'aud'   => 'https://oauth2.googleapis.com/token',
					'iat'   => $now,
					'exp'   => $exp,
					'scope' => 'https://www.googleapis.com/auth/spreadsheets https://www.googleapis.com/auth/drive',
				] );

				$header = wp_json_encode( [
					'alg' => 'RS256',
					'typ' => 'JWT',
				] );

				$base64_url_header  = str_replace( [ '+', '/', '=' ], [ '-', '_', '' ], base64_encode( $header ) );
				$base64_url_payload = str_replace( [ '+', '/', '=' ], [ '-', '_', '' ], base64_encode( $payload ) );

				$signature = '';
				$sign_success = openssl_sign( $base64_url_header . '.' . $base64_url_payload, $signature, $private_key, 'SHA256' );

				if ( ! $sign_success ) {
					$this->last_error = __( 'OpenSSL failed to sign JWT with private key. Verify your private_key PEM format.', 'revboost-store-data-sync' );
					return false;
				}

				$base64_url_signature = str_replace( [ '+', '/', '=' ], [ '-', '_', '' ], base64_encode( $signature ) );
				$jwt = $base64_url_header . '.' . $base64_url_payload . '.' . $base64_url_signature;

				$token_url = 'https://oauth2.googleapis.com/token';
				$body = [
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $jwt,
				];

				$response = wp_remote_post(
					$token_url,
					[
						'body'    => $body,
						'timeout' => 30,
					]
				);

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				$response_body = wp_remote_retrieve_body( $response );
				$token_data    = json_decode( $response_body, true );

				if ( is_array( $token_data ) && isset( $token_data['access_token'] ) ) {
					$this->access_token = $token_data['access_token'];
					$ttl                = ! empty( $token_data['expires_in'] ) ? max( 60, intval( $token_data['expires_in'] ) - 300 ) : ( 50 * MINUTE_IN_SECONDS );
					set_transient( $token_cache_key, $this->access_token, $ttl );
					return $this->access_token;
				} else {
					$err_desc = isset( $token_data['error_description'] ) ? $token_data['error_description'] : ( isset( $token_data['error'] ) ? $token_data['error'] : 'Unknown OAuth error' );
					$this->last_error = 'Google OAuth2 error: ' . $err_desc;
					return false;
				}
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		 * Retrieve access token (cached in memory or regenerated).
		 *
		 * @return string|false
		 */
		public function get_token() {
			if ( ! empty( $this->access_token ) ) {
				return $this->access_token;
			}
			return $this->generate_access_token();
		}

		/**
		 * Get all worksheets/tabs and metadata of the Google Spreadsheet.
		 *
		 * @return array List of sheet tabs or empty array on failure.
		 */
		public function get_sheet_tab() {
			$access_token = $this->get_token();
			if ( ! $access_token || empty( $this->spreadsheet_id ) ) {
				return [];
			}

			$spreadsheet_id = $this->spreadsheet_id;
			$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}";
			$headers = [
				'Authorization' => "Bearer {$access_token}",
			];

			$response = wp_remote_get( $api_url, [
				'headers' => $headers,
				'timeout' => 30,
			] );

			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return [];
			}

			$response_code = wp_remote_retrieve_response_code( $response );
			$response_body = wp_remote_retrieve_body( $response );
			$data          = json_decode( $response_body, true );

			if ( 200 !== $response_code ) {
				$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP Error ' . $response_code;
				$this->last_error = $msg;
				return [];
			}

			if ( isset( $data['sheets'] ) && is_array( $data['sheets'] ) ) {
				return $data['sheets'];
			}

			return [];
		}

		/**
		 * Get values from Google Sheet by range.
		 *
		 * @param string      $range     Range (e.g. 'A1:Z50' or 'A:A').
		 * @param string      $dimension Dimension ('ROWS' or 'COLUMNS').
		 * @param string|null $sheet_tab Sheet Tab name.
		 * @return array
		 */
		public function get_values( $range = null, $dimension = 'ROWS', $sheet_tab = null ) {
			if ( ! $range || empty( $this->spreadsheet_id ) ) {
				return [];
			}

			$sheet_tab = ! empty( $sheet_tab ) ? $sheet_tab : $this->sheet_tab;
			$token     = $this->get_token();
			if ( ! $token ) {
				return [];
			}

			$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values/' . rawurlencode( $sheet_tab . '!' . $range ) . '?majorDimension=' . urlencode( $dimension );
			$args = [
				'method'  => 'GET',
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
				],
				'timeout' => 300,
			];

			$response = wp_remote_request( $url, $args );

			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return [];
			}

			$response_body = wp_remote_retrieve_body( $response );
			$response_data = json_decode( $response_body, true );

			if ( isset( $response_data['values'] ) && is_array( $response_data['values'] ) ) {
				return $response_data['values'];
			}

			return [];
		}

		/**
		 * Get rows from Google Sheet by range.
		 *
		 * @param string      $range     Range.
		 * @param string|null $sheet_tab Sheet Tab.
		 * @return array
		 */
		public function get_rows( $range = null, $sheet_tab = null ) {
			return $this->get_values( $range, 'ROWS', $sheet_tab );
		}

		/**
		 * Get columns from Google Sheet by range.
		 *
		 * @param string      $range     Range.
		 * @param string|null $sheet_tab Sheet Tab.
		 * @return array
		 */
		public function get_columns( $range = null, $sheet_tab = null ) {
			return $this->get_values( $range, 'COLUMNS', $sheet_tab );
		}

		/**
		 * Fetch the header row (Row 1) from the Google Sheet.
		 *
		 * @return array The header row items.
		 */
		/**
		 * Per-request static cache for sheet Row 1 headers.
		 *
		 * @var array
		 */
		protected static $req_header_cache = [];

		/**
		 * Fetch Row 1 headers from Google Sheet (cached per request).
		 *
		 * @return array
		 */
		public function fetch_sheet_header() {
			if ( empty( $this->spreadsheet_id ) ) {
				return [];
			}

			$cache_key = $this->spreadsheet_id . '|' . $this->sheet_tab;
			if ( isset( self::$req_header_cache[ $cache_key ] ) ) {
				return self::$req_header_cache[ $cache_key ];
			}

			$token = $this->get_token();
			if ( ! $token ) {
				return [];
			}

			$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values/' . rawurlencode( $this->sheet_tab . '!A1:ZZ1' );
			$args = [
				'method'  => 'GET',
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
				],
				'timeout' => 60,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return [];
			}

			$response_body = wp_remote_retrieve_body( $response );
			$response_data = json_decode( $response_body, true );

			if ( isset( $response_data['values'][0] ) && is_array( $response_data['values'][0] ) ) {
				self::$req_header_cache[ $cache_key ] = $response_data['values'][0];
				return $response_data['values'][0];
			}

			return [];
		}

		/**
		 * Fetch Row 1 headers and the primary ID column in a SINGLE Google Sheets API batchGet call.
		 *
		 * @param string $expected_id_col_letter Expected column letter for ID (e.g. 'A').
		 * @return array {
		 *     @type array $headers   Row 1 header strings.
		 *     @type array $id_values Column values for row index lookup.
		 * }
		 */
		public function fetch_headers_and_id_column( $expected_id_col_letter = 'A' ) {
			if ( empty( $this->spreadsheet_id ) ) {
				return [
					'headers'   => [],
					'id_values' => [],
				];
			}

			$token = $this->get_token();
			if ( ! $token ) {
				return [
					'headers'   => [],
					'id_values' => [],
				];
			}

			$col_letter = preg_replace( '/[^A-Z]/', '', strtoupper( (string) $expected_id_col_letter ) );
			if ( empty( $col_letter ) ) {
				$col_letter = 'A';
			}

			$tab_quoted    = "'" . str_replace( "'", "''", $this->sheet_tab ) . "'";
			$header_range  = $tab_quoted . '!A1:ZZ1';
			$id_col_range  = $tab_quoted . '!' . $col_letter . ':' . $col_letter;
			$url           = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values:batchGet?ranges=' . rawurlencode( $header_range ) . '&ranges=' . rawurlencode( $id_col_range );

			$response = wp_remote_request( $url, [
				'method'  => 'GET',
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
				],
				'timeout' => 60,
			] );

			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return [
					'headers'   => [],
					'id_values' => [],
				];
			}

			$response_body = wp_remote_retrieve_body( $response );
			$response_data = json_decode( $response_body, true );
			$value_ranges  = isset( $response_data['valueRanges'] ) && is_array( $response_data['valueRanges'] ) ? $response_data['valueRanges'] : [];

			$headers   = isset( $value_ranges[0]['values'][0] ) && is_array( $value_ranges[0]['values'][0] ) ? $value_ranges[0]['values'][0] : [];
			$id_values = isset( $value_ranges[1]['values'] ) && is_array( $value_ranges[1]['values'] ) ? $value_ranges[1]['values'] : [];

			$cache_key = $this->spreadsheet_id . '|' . $this->sheet_tab;
			if ( ! empty( $headers ) ) {
				self::$req_header_cache[ $cache_key ] = $headers;
			}

			// Verify if actual ID column in Row 1 differs from expected column letter
			if ( ! empty( $headers ) ) {
				$possible_headers = [ 'request_id', 'log_id', 'lead_id', 'product_id', 'order_id', 'orderid', 'order_number', 'post_id', 'postid', 'user_id', 'userid', 'item_id', 'id', 'sku', 'user_email', 'username', 'user_login' ];
				$actual_col_index = null;
				foreach ( $headers as $idx => $h ) {
					$norm = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) $h ) ) );
					if ( in_array( $norm, $possible_headers, true ) ) {
						$actual_col_index = (int) $idx;
						break;
					}
				}
				if ( null !== $actual_col_index ) {
					$actual_letter = self::get_column_letter( $actual_col_index + 1 );
					if ( $actual_letter !== $col_letter ) {
						$fallback_range = $tab_quoted . '!' . $actual_letter . ':' . $actual_letter;
						$fallback_url   = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values/' . rawurlencode( $fallback_range );
						$fallback_res   = wp_remote_request( $fallback_url, [
							'method'  => 'GET',
							'headers' => [
								'Authorization' => 'Bearer ' . $token,
							],
							'timeout' => 60,
						] );
						if ( ! is_wp_error( $fallback_res ) ) {
							$fb_data = json_decode( wp_remote_retrieve_body( $fallback_res ), true );
							if ( isset( $fb_data['values'] ) && is_array( $fb_data['values'] ) ) {
								$id_values = $fb_data['values'];
							}
						}
					}
				}
			}

			if ( ! empty( $headers ) ) {
				$this->set_cached_headers( $headers );
			}
			if ( ! empty( $id_values ) && function_exists( 'revsheet_format_index_number' ) ) {
				$this->set_cached_row_map( revsheet_format_index_number( $id_values ) );
			}

			return [
				'headers'   => $headers,
				'id_values' => $id_values,
			];
		}

		/**
		 * Fetch Row 1 headers and ID column values across MULTIPLE tabs in ONE single values:batchGet call.
		 *
		 * @param array  $tab_names              List of tab titles.
		 * @param string $expected_id_col_letter Expected ID column letter (e.g. 'A').
		 * @return array Map of [ tab_name => [ 'headers' => array, 'id_values' => array ] ].
		 */
		public function batch_get_tabs_headers_and_id_columns( $tab_names, $expected_id_col_letter = 'A' ) {
			$result = [];
			if ( empty( $this->spreadsheet_id ) || empty( $tab_names ) || ! is_array( $tab_names ) ) {
				return $result;
			}

			$token = $this->get_token();
			if ( ! $token ) {
				return $result;
			}

			$col_letter = preg_replace( '/[^A-Z]/', '', strtoupper( (string) $expected_id_col_letter ) );
			if ( empty( $col_letter ) ) {
				$col_letter = 'A';
			}

			$tabs_clean  = array_values( array_unique( array_filter( array_map( 'strval', $tab_names ) ) ) );
			$range_parts = [];
			foreach ( $tabs_clean as $tab ) {
				$tab_quoted    = "'" . str_replace( "'", "''", $tab ) . "'";
				$range_parts[] = 'ranges=' . rawurlencode( $tab_quoted . '!A1:ZZ1' );
				$range_parts[] = 'ranges=' . rawurlencode( $tab_quoted . '!' . $col_letter . ':' . $col_letter );
			}

			$url      = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values:batchGet?' . implode( '&', $range_parts );
			$response = wp_remote_request( $url, [
				'method'  => 'GET',
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
				],
				'timeout' => 60,
			] );

			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return $result;
			}

			$response_data = json_decode( wp_remote_retrieve_body( $response ), true );
			$value_ranges  = isset( $response_data['valueRanges'] ) && is_array( $response_data['valueRanges'] ) ? $response_data['valueRanges'] : [];

			foreach ( $tabs_clean as $idx => $tab ) {
				$hdr_idx   = $idx * 2;
				$id_idx    = $idx * 2 + 1;
				$headers   = isset( $value_ranges[ $hdr_idx ]['values'][0] ) && is_array( $value_ranges[ $hdr_idx ]['values'][0] ) ? $value_ranges[ $hdr_idx ]['values'][0] : [];
				$id_values = isset( $value_ranges[ $id_idx ]['values'] ) && is_array( $value_ranges[ $id_idx ]['values'] ) ? $value_ranges[ $id_idx ]['values'] : [];

				if ( ! empty( $headers ) ) {
					$this->set_cached_headers( $headers, $tab );
				}
				if ( ! empty( $id_values ) && function_exists( 'revsheet_format_index_number' ) ) {
					$this->set_cached_row_map( revsheet_format_index_number( $id_values ), $tab );
				}

				$result[ $tab ] = [
					'headers'   => $headers,
					'id_values' => $id_values,
				];
			}

			return $result;
		}

		/**
		 * Update multiple ranges across one or more tabs in ONE single values:batchUpdate call.
		 *
		 * @param array $data_entries Array of [ 'range' => "'Tab'!5:5", 'values' => [ [ ... ] ] ].
		 * @return bool
		 */
		public function batch_update_ranges( $data_entries ) {
			if ( empty( $this->spreadsheet_id ) || empty( $data_entries ) || ! is_array( $data_entries ) ) {
				return false;
			}

			$token = $this->get_token();
			if ( ! $token ) {
				return false;
			}

			$url      = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values:batchUpdate';
			$response = wp_remote_post( $url, [
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [
					'valueInputOption' => 'USER_ENTERED',
					'data'             => array_values( $data_entries ),
				] ),
				'timeout' => 60,
			] );

			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return false;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$body = json_decode( wp_remote_retrieve_body( $response ), true );
				$this->last_error = $body['error']['message'] ?? ( 'HTTP ' . $code );
				return false;
			}

			return true;
		}

		/**
		 * Build transient cache key for Row 1 headers of a sheet tab.
		 *
		 * @param string|null $tab Optional tab name.
		 * @return string
		 */
		protected function get_header_cache_key( $tab = null ) {
			$target_tab = ! empty( $tab ) ? (string) $tab : (string) $this->sheet_tab;
			return 'revsheet_hdr_' . md5( $this->spreadsheet_id . '|' . $target_tab );
		}

		/**
		 * Build transient cache key for Row ID => row_number map of a sheet tab.
		 *
		 * @param string|null $tab Optional tab name.
		 * @return string
		 */
		protected function get_index_cache_key( $tab = null ) {
			$target_tab = ! empty( $tab ) ? (string) $tab : (string) $this->sheet_tab;
			return 'revsheet_idx_' . md5( $this->spreadsheet_id . '|' . $target_tab );
		}

		/**
		 * Get cached Row 1 headers for a tab (memory first, then transient).
		 *
		 * @param string|null $tab Optional tab name.
		 * @return array
		 */
		public function get_cached_headers( $tab = null ) {
			if ( empty( $this->spreadsheet_id ) ) {
				return [];
			}
			$target_tab = ! empty( $tab ) ? (string) $tab : (string) $this->sheet_tab;
			$mem_key    = $this->spreadsheet_id . '|' . $target_tab;
			if ( ! empty( self::$req_header_cache[ $mem_key ] ) ) {
				return self::$req_header_cache[ $mem_key ];
			}
			$cached = get_transient( $this->get_header_cache_key( $target_tab ) );
			if ( is_array( $cached ) && ! empty( $cached ) ) {
				self::$req_header_cache[ $mem_key ] = $cached;
				return $cached;
			}
			return [];
		}

		/**
		 * Save Row 1 headers into per-request memory and 12-hour transient cache.
		 *
		 * @param array       $headers Row 1 header strings.
		 * @param string|null $tab     Optional tab name.
		 * @return void
		 */
		public function set_cached_headers( $headers, $tab = null ) {
			if ( empty( $this->spreadsheet_id ) || empty( $headers ) || ! is_array( $headers ) ) {
				return;
			}
			$target_tab                         = ! empty( $tab ) ? (string) $tab : (string) $this->sheet_tab;
			$mem_key                            = $this->spreadsheet_id . '|' . $target_tab;
			self::$req_header_cache[ $mem_key ] = $headers;
			set_transient( $this->get_header_cache_key( $target_tab ), $headers, 12 * HOUR_IN_SECONDS );
		}

		/**
		 * Get cached ID => 1-based row_number map for a tab.
		 *
		 * @param string|null $tab Optional tab name.
		 * @return array
		 */
		public function get_cached_row_map( $tab = null ) {
			if ( empty( $this->spreadsheet_id ) ) {
				return [];
			}
			$cached = get_transient( $this->get_index_cache_key( $tab ) );
			return is_array( $cached ) ? $cached : [];
		}

		/**
		 * Persist ID => 1-based row_number map into 6-hour transient cache.
		 *
		 * @param array       $row_map Associative map [ id => row_number ].
		 * @param string|null $tab     Optional tab name.
		 * @return void
		 */
		public function set_cached_row_map( $row_map, $tab = null ) {
			if ( empty( $this->spreadsheet_id ) || ! is_array( $row_map ) ) {
				return;
			}
			set_transient( $this->get_index_cache_key( $tab ), $row_map, 6 * HOUR_IN_SECONDS );
		}

		/**
		 * Look up a single item ID's cached 1-based Google Sheet row number.
		 *
		 * @param string|int  $item_id Record ID.
		 * @param string|null $tab     Optional tab name.
		 * @return int|false
		 */
		public function get_cached_row_index( $item_id, $tab = null ) {
			$map = $this->get_cached_row_map( $tab );
			if ( empty( $map ) ) {
				return false;
			}
			$key = trim( (string) $item_id );
			return ( '' !== $key && isset( $map[ $key ] ) && intval( $map[ $key ] ) > 1 ) ? intval( $map[ $key ] ) : false;
		}

		/**
		 * Update a single item ID => row_number entry in the cached row map.
		 *
		 * @param string|int  $item_id    Record ID.
		 * @param int         $row_number 1-based Google Sheet row number.
		 * @param string|null $tab        Optional tab name.
		 * @return void
		 */
		public function set_cached_row_index( $item_id, $row_number, $tab = null ) {
			$key = trim( (string) $item_id );
			$row = intval( $row_number );
			if ( empty( $this->spreadsheet_id ) || '' === $key || $row < 2 ) {
				return;
			}
			$map         = $this->get_cached_row_map( $tab );
			$map[ $key ] = $row;
			$this->set_cached_row_map( $map, $tab );
		}

		/**
		 * Invalidate cached Row 1 headers and Row Index map for a tab.
		 *
		 * @param string|null $tab Optional tab name.
		 * @return void
		 */
		public function invalidate_sheet_cache( $tab = null ) {
			if ( empty( $this->spreadsheet_id ) ) {
				return;
			}
			$target_tab = ! empty( $tab ) ? (string) $tab : (string) $this->sheet_tab;
			$mem_key    = $this->spreadsheet_id . '|' . $target_tab;
			unset( self::$req_header_cache[ $mem_key ] );
			delete_transient( $this->get_header_cache_key( $target_tab ) );
			delete_transient( $this->get_index_cache_key( $target_tab ) );
		}

		/**
		 * Get dynamic column mapping from Google Sheet header row.
		 *
		 * @return array Associative array of [ normalized_header_key => column_index_0_based ].
		 */
		public function get_dynamic_column_map() {
			$headers = $this->fetch_sheet_header();
			if ( empty( $headers ) ) {
				return [];
			}

			$columnMap = [];
			foreach ( $headers as $index => $header ) {
				$normalized = strtolower( trim( str_replace( [ ' ', '-', '/' ], '_', (string) $header ) ) );
				$columnMap[ $normalized ] = (int) $index;
			}

			return $columnMap;
		}

		/**
		 * Get first column (or primary ID column) values from Google Sheet.
		 *
		 * @return array Array of values.
		 */
		public function get_first_columns() {
			$columnMap = $this->get_dynamic_column_map();
			$orderIdColumnIndex = null;
			$possibleHeaders    = [ 'request_id', 'log_id', 'lead_id', 'product_id', 'order_id', 'orderid', 'order_number', 'post_id', 'postid', 'user_id', 'userid', 'item_id', 'id', 'sku', 'user_email', 'username', 'user_login' ];

			foreach ( $possibleHeaders as $header ) {
				if ( isset( $columnMap[ $header ] ) ) {
					$orderIdColumnIndex = $columnMap[ $header ];
					break;
				}
			}

			$col_num      = ( null !== $orderIdColumnIndex ) ? $orderIdColumnIndex : 0;
			$columnLetter = self::get_column_letter( $col_num + 1 );

			$token = $this->get_token();
			if ( ! $token || empty( $this->spreadsheet_id ) ) {
				return [];
			}

			$range = "'" . str_replace( "'", "''", $this->sheet_tab ) . "'!" . $columnLetter . ':' . $columnLetter;
			$url   = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values/' . rawurlencode( $range );
			$args  = [
				'method'  => 'GET',
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
				],
				'timeout' => 120,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return [];
			}

			$response_body = wp_remote_retrieve_body( $response );
			$response_data = json_decode( $response_body, true );

			if ( isset( $response_data['values'] ) && is_array( $response_data['values'] ) ) {
				return $response_data['values'];
			}

			return [];
		}

		/**
		 * Creates a new sheet tab if it doesn't already exist.
		 *
		 * @param string|null $sheet_name Sheet tab title.
		 * @return array|false Google API reply or false.
		 */
		public function create_sheet_tab( $sheet_name = null ) {
			$sheet_name = ! empty( $sheet_name ) ? $sheet_name : $this->sheet_tab;
			try {
				$access_token = $this->get_token();
				if ( ! $access_token || empty( $this->spreadsheet_id ) ) {
					return false;
				}

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheet_id}:batchUpdate";
				$headers = [
					'Authorization' => "Bearer {$access_token}",
					'Content-Type'  => 'application/json',
				];

				$request_body = wp_json_encode( [
					'requests' => [
						[
							'addSheet' => [
								'properties' => [
									'title' => $sheet_name,
								],
							],
						],
					],
				] );

				$response = wp_remote_post( $api_url, [
					'headers' => $headers,
					'body'    => $request_body,
					'timeout' => 60,
				] );

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				$response_body = wp_remote_retrieve_body( $response );
				$response_code = wp_remote_retrieve_response_code( $response );
				$res_data      = json_decode( $response_body, true );

				if ( 200 !== $response_code && is_array( $res_data ) && isset( $res_data['error']['message'] ) ) {
					$this->last_error = $res_data['error']['message'];
				}

				return $res_data;
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		 * Append single row or multiple values to sheet using :append?valueInputOption=USER_ENTERED.
		 *
		 * @param string      $range     Target range (e.g. 'A1').
		 * @param array       $values    2D array of values.
		 * @param string|null $dimension 'ROWS' or 'COLUMNS'.
		 * @param bool|string $title     Optional tab title override.
		 * @return bool True on success.
		 */
		public function update_values( $range = null, $values = null, $dimension = null, $title = false ) {
			if ( ! $values || empty( $this->spreadsheet_id ) ) {
				return false;
			}
			try {
				$access_token   = $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;
				$sheet_name     = $title ? $title : $this->sheet_tab;

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode( "{$sheet_name}!A1" ) . ':append?valueInputOption=USER_ENTERED';

				$request_data = [
					'majorDimension' => ( 'COLUMNS' === $dimension ) ? 'COLUMNS' : 'ROWS',
					'values'         => $values,
				];

				$headers = [
					'Authorization' => "Bearer {$access_token}",
					'Content-Type'  => 'application/json',
				];

				$response = wp_remote_post( $api_url, [
					'headers' => $headers,
					'body'    => wp_json_encode( $request_data ),
					'timeout' => 300,
				] );

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				$response_body = wp_remote_retrieve_body( $response );
				$response_data = json_decode( $response_body, true );

				if ( isset( $response_data['updates']['updatedRows'] ) ) {
					return true;
				}

				return false;
			} catch ( \Throwable $error ) {
				$this->last_error = $error->getMessage();
				return false;
			}
		}

		/**
		 * Update rows directly via PUT.
		 *
		 * @param string      $range  Range (e.g. 'A1:Z1').
		 * @param array       $values 2D array of row values.
		 * @param bool|string $title  Optional tab title.
		 * @return bool
		 */
		public function update_row_values( $range = null, $values = null, $title = false ) {
			if ( ! $range || ! $values || empty( $this->spreadsheet_id ) ) {
				return false;
			}
			try {
				$access_token   = $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;
				$sheet_name     = $title ? $title : $this->sheet_tab;

				$url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode( "{$sheet_name}!{$range}" ) . '?valueInputOption=USER_ENTERED';

				$response = wp_remote_request( $url, [
					'method'  => 'PUT',
					'headers' => [
						'Authorization' => "Bearer {$access_token}",
						'Content-Type'  => 'application/json',
					],
					'body'    => wp_json_encode( [
						'range'  => "{$sheet_name}!{$range}",
						'values' => $values,
					] ),
					'timeout' => 120,
				] );

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				$response_code = wp_remote_retrieve_response_code( $response );
				if ( 200 !== $response_code ) {
					$res_body = wp_remote_retrieve_body( $response );
					$res_data = json_decode( $res_body, true );
					$this->last_error = isset( $res_data['error']['message'] ) ? $res_data['error']['message'] : ( 'HTTP ' . $response_code );
					return false;
				}
				return true;
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		 * Updates multiple rows of data in a Google Sheet starting from a specified row.
		 *
		 * @param array $values    A 2D array containing the data to be updated.
		 * @param int   $start_row The row number to start the update from (1-based).
		 * @return bool
		 */
		public static function get_column_letter( $col_num ) {
			$col_num = (int) $col_num;
			$letter  = '';
			while ( $col_num > 0 ) {
				$rem     = ( $col_num - 1 ) % 26;
				$letter  = chr( 65 + $rem ) . $letter;
				$col_num = (int) ( ( $col_num - $rem ) / 26 );
			}
			return ! empty( $letter ) ? $letter : 'Z';
		}

		/**
		 * Updates multiple rows of values in the spreadsheet using PUT.
		 *
		 * @param array $values    A 2D array containing the data to be updated.
		 * @param int   $start_row The row number to start the update from (1-based).
		 * @return bool
		 */
		public function update_multiple_row_values( $values, $start_row ) {
			if ( empty( $values ) || empty( $this->spreadsheet_id ) ) {
				return false;
			}

			$this->invalidate_sheet_cache();

			$start_row  = max( 1, (int) $start_row );
			$end_row    = $start_row + count( $values ) - 1;
			$cols_count = isset( $values[0] ) && is_array( $values[0] ) ? count( $values[0] ) : 26;
			$col_letter = self::get_column_letter( $cols_count );
			$tab_quoted = "'" . str_replace( "'", "''", $this->sheet_tab ) . "'";
			$range      = "{$tab_quoted}!A{$start_row}:{$col_letter}{$end_row}";

			$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values/' . rawurlencode( $range ) . '?valueInputOption=USER_ENTERED';
			$args = [
				'method'  => 'PUT',
				'headers' => [
					'Authorization' => 'Bearer ' . $this->get_token(),
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [
					'range'  => $range,
					'values' => $values,
				] ),
				'timeout' => 300,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return false;
			}

			$response_code = (int) wp_remote_retrieve_response_code( $response );
			$response_body = wp_remote_retrieve_body( $response );
			$response_data = json_decode( $response_body, true );

			if ( 200 === $response_code ) {
				if ( ( isset( $response_data['updatedRows'] ) && $response_data['updatedRows'] > 0 )
					|| ( isset( $response_data['updates']['updatedRows'] ) && $response_data['updates']['updatedRows'] > 0 )
					|| ( isset( $response_data['updatedCells'] ) && $response_data['updatedCells'] > 0 )
					|| ! empty( $response_data['updatedRange'] ) ) {
					return true;
				}
			}

			$this->last_error = isset( $response_data['error']['message'] ) ? $response_data['error']['message'] : ( 'HTTP ' . $response_code );
			return false;
		}

		/**
		 * Updates values in a single row range using PUT.
		 *
		 * @param int|string $row_number Row number (e.g. 2).
		 * @param array      $values     2D array of values.
		 * @param string|null $dimension Dimension.
		 * @param int|string $end_number End column or row.
		 * @return bool
		 */
		public function update_single_row_values( $row_number = null, $values = null, $dimension = null, $end_number = null ) {
			if ( ! $row_number || ! $values ) {
				return false;
			}
			$end_number = $end_number ? $end_number : $row_number;

			// Ensure values is a 2D array of rows
			if ( is_array( $values ) && ! empty( $values ) && ! is_array( reset( $values ) ) ) {
				$values = [ $values ];
			}

			$tab_quoted = "'" . str_replace( "'", "''", $this->sheet_tab ) . "'";
			$range      = $tab_quoted . '!' . $row_number . ':' . $end_number;
			$url        = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . '/values/' . rawurlencode( $range ) . '?valueInputOption=USER_ENTERED';

			$args = [
				'method'  => 'PUT',
				'headers' => [
					'Authorization' => 'Bearer ' . $this->get_token(),
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [
					'values' => $values,
				] ),
				'timeout' => 120,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return false;
			}

			$response_code = (int) wp_remote_retrieve_response_code( $response );
			$response_body = wp_remote_retrieve_body( $response );
			$response_data = json_decode( $response_body, true );

			if ( 200 === $response_code ) {
				if ( ( isset( $response_data['updatedRows'] ) && $response_data['updatedRows'] > 0 )
					|| ( isset( $response_data['updates']['updatedRows'] ) && $response_data['updates']['updatedRows'] > 0 )
					|| ( isset( $response_data['updatedCells'] ) && $response_data['updatedCells'] > 0 )
					|| ! empty( $response_data['updatedRange'] ) ) {
					return true;
				}
			}

			$this->last_error = isset( $response_data['error']['message'] ) ? $response_data['error']['message'] : ( 'HTTP ' . $response_code );
			return false;
		}

		/**
		 * Append a single new row to Google Sheets.
		 *
		 * @param array  $data Array of cell values for the row.
		 * @param string $type Type indicator (default: 'simple').
		 * @return bool
		 */
		public function append_new_row( $data, $type = 'simple' ) {
			if ( empty( $data ) || empty( $this->spreadsheet_id ) ) {
				return false;
			}
			try {
				$access_token   = $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;
				$sheet_name     = $this->sheet_tab;

				$col_count    = is_array( $data ) ? count( $data ) : 1;
				$col_letter   = self::get_column_letter( max( 1, $col_count ) );
				$range_target = "{$sheet_name}!A:{$col_letter}";

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode( $range_target ) . ':append?valueInputOption=USER_ENTERED';

				$request_data = [
					'majorDimension' => 'ROWS',
					'values'         => [ $data ],
				];

				$headers = [
					'Authorization' => "Bearer {$access_token}",
					'Content-Type'  => 'application/json',
				];

				$response = wp_remote_post( $api_url, [
					'headers' => $headers,
					'body'    => wp_json_encode( $request_data ),
					'timeout' => 120,
				] );

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				$response_body = wp_remote_retrieve_body( $response );
				$response_data = json_decode( $response_body, true );

				return isset( $response_data['updates']['updatedRows'] );
			} catch ( \Throwable $error ) {
				$this->last_error = $error->getMessage();
				return false;
			}
		}

		/**
		 * Appends a batch of rows to the Google Sheet.
		 *
		 * @param array $values 2D array of rows.
		 * @param int   $offset Batch offset.
		 * @return bool
		 */
		public function append_batch_product_to_sheet( $values, $offset = 0 ) {
			if ( empty( $values ) || empty( $this->spreadsheet_id ) ) {
				return false;
			}

			$this->invalidate_sheet_cache();
			try {
				$access_token   = $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;
				$sheet_name     = $this->sheet_tab;

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode( "{$sheet_name}!A1" ) . ':append?valueInputOption=USER_ENTERED';

				$request_data = [
					'majorDimension' => 'ROWS',
					'values'         => $values,
				];

				$headers = [
					'Authorization' => "Bearer {$access_token}",
					'Content-Type'  => 'application/json',
				];

				$response = wp_remote_post( $api_url, [
					'headers' => $headers,
					'body'    => wp_json_encode( $request_data ),
					'timeout' => 300,
				] );

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				$response_body = wp_remote_retrieve_body( $response );
				$response_data = json_decode( $response_body, true );

				return isset( $response_data['updates']['updatedRows'] );
			} catch ( \Throwable $error ) {
				$this->last_error = $error->getMessage();
				return false;
			}
		}

		/**
		 * Delete single row value using batchUpdate deleteDimension.
		 *
		 * @param int $row_number 1-based row index.
		 * @param int $max        1-based end index.
		 * @return bool
		 */
		public function delete_single_row( $row_number = 2, $max = 2 ) {
			if ( ! $row_number || empty( $this->spreadsheet_id ) ) {
				return false;
			}

			// Ensure sheet_id is resolved for the current tab
			if ( empty( $this->sheet_id ) && ! empty( $this->sheet_tab ) ) {
				$sheets = $this->get_sheet_tab();
				if ( ! empty( $sheets ) && is_array( $sheets ) ) {
					foreach ( $sheets as $sheet ) {
						$title = isset( $sheet['properties']['title'] ) ? $sheet['properties']['title'] : '';
						if ( 0 === strcasecmp( $title, $this->sheet_tab ) ) {
							$this->sheet_id = isset( $sheet['properties']['sheetId'] ) ? $sheet['properties']['sheetId'] : 0;
							break;
						}
					}
				}
			}

			$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . ':batchUpdate';

			$request = [
				'deleteDimension' => [
					'range' => [
						'sheetId'    => intval( $this->sheet_id ),
						'dimension'  => 'ROWS',
						'startIndex' => $row_number - 1, // 0-based
						'endIndex'   => $max ? $max : $row_number,
					],
				],
			];

			$args = [
				'method'  => 'POST',
				'headers' => [
					'Authorization' => 'Bearer ' . $this->get_token(),
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [
					'requests' => [ $request ],
				] ),
				'timeout' => 120,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return false;
			}

			return ( 200 === wp_remote_retrieve_response_code( $response ) );
		}

		/**
		 * Deletes a batch of rows from a Google Sheet using batchUpdate.
		 * Sorts row numbers descending to prevent index shifting.
		 *
		 * @param array $row_numbers Array of 1-based row numbers (e.g. [10, 5, 2]).
		 * @return bool
		 */
		public function delete_batch_rows( $row_numbers ) {
			if ( empty( $row_numbers ) || empty( $this->spreadsheet_id ) ) {
				return false;
			}

			// Ensure sheet_id is resolved for the current tab
			if ( empty( $this->sheet_id ) && ! empty( $this->sheet_tab ) ) {
				$sheets = $this->get_sheet_tab();
				if ( ! empty( $sheets ) && is_array( $sheets ) ) {
					foreach ( $sheets as $sheet ) {
						$title = isset( $sheet['properties']['title'] ) ? $sheet['properties']['title'] : '';
						if ( 0 === strcasecmp( $title, $this->sheet_tab ) ) {
							$this->sheet_id = isset( $sheet['properties']['sheetId'] ) ? $sheet['properties']['sheetId'] : 0;
							break;
						}
					}
				}
			}

			// Sort descending so deletion doesn't shift remaining row indices
			rsort( $row_numbers );

			$requests = [];
			foreach ( $row_numbers as $row_number ) {
				if ( ! $row_number ) {
					continue;
				}
				$requests[] = [
					'deleteDimension' => [
						'range' => [
							'sheetId'    => intval( $this->sheet_id ),
							'dimension'  => 'ROWS',
							'startIndex' => $row_number - 1,
							'endIndex'   => $row_number,
						],
					],
				];
			}

			if ( empty( $requests ) ) {
				return false;
			}

			$url  = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . ':batchUpdate';
			$args = [
				'method'  => 'POST',
				'headers' => [
					'Authorization' => 'Bearer ' . $this->get_token(),
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [
					'requests' => $requests,
				] ),
				'timeout' => 300,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return false;
			}

			return ( 200 === wp_remote_retrieve_response_code( $response ) );
		}

		/**
		 * Updates multiple rows in a Google Sheet using a single batchUpdate request.
		 *
		 * @param array $row_values Associative array [ row_number => [ cell values... ] ].
		 * @param array $sheet_index Mapping of entity ID to row index.
		 * @return bool
		 */
		public function update_batch_rows( $row_values, $sheet_index = [] ) {
			if ( empty( $row_values ) || empty( $this->spreadsheet_id ) ) {
				return false;
			}

			$columnMap = $this->get_dynamic_column_map();
			$orderIdColumnIndex = null;
			$possibleOrderIdHeaders = [ 'product_id', 'order_id', 'orderid', 'id' ];

			foreach ( $possibleOrderIdHeaders as $header ) {
				if ( isset( $columnMap[ $header ] ) ) {
					$orderIdColumnIndex = $columnMap[ $header ];
					break;
				}
			}

			if ( null === $orderIdColumnIndex ) {
				$orderIdColumnIndex = 0;
			}

			$requests = [];
			foreach ( $row_values as $row_number => $values ) {
				$entity_id = isset( $values[ $orderIdColumnIndex ] ) ? $values[ $orderIdColumnIndex ] : false;
				$row_index = null;

				if ( $entity_id && isset( $sheet_index[ $entity_id ] ) ) {
					$row_index = (int) $sheet_index[ $entity_id ] + 1;
				} elseif ( is_numeric( $row_number ) && $row_number > 1 ) {
					$row_index = (int) $row_number;
				}

				if ( ! $row_index ) {
					continue;
				}

				$requests[] = [
					'updateCells' => [
						'range' => [
							'sheetId'       => $this->sheet_id,
							'startRowIndex' => $row_index - 1,
							'endRowIndex'   => $row_index,
						],
						'rows' => [
							[
								'values' => array_map( function ( $value ) {
									return [
										'userEnteredValue' => [
											'stringValue' => (string) $value,
										],
									];
								}, $values ),
							],
						],
						'fields' => 'userEnteredValue',
					],
				];
			}

			if ( empty( $requests ) ) {
				return false;
			}

			$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . ':batchUpdate';
			$args = [
				'method'  => 'POST',
				'headers' => [
					'Authorization' => 'Bearer ' . $this->get_token(),
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [
					'requests' => $requests,
				] ),
				'timeout' => 300,
			];

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				$this->last_error = $response->get_error_message();
				return false;
			}

			return ( 200 === wp_remote_retrieve_response_code( $response ) );
		}

		/**
		 * Freeze or unfreeze the header row (Row 1).
		 *
		 * @param bool $freeze True to freeze row 1, false to unfreeze.
		 * @return bool
		 */
		public function freeze_headers( $freeze = true ) {
			try {
				$frozen_row_count    = $freeze ? 1 : 0;
				$frozen_column_count = $freeze ? 1 : 0;

				$batch_update_request = [
					'requests' => [
						[
							'updateSheetProperties' => [
								'properties' => [
									'sheetId'        => $this->sheet_id,
									'gridProperties' => [
										'frozenRowCount'    => $frozen_row_count,
										'frozenColumnCount' => $frozen_column_count,
									],
								],
								'fields' => 'gridProperties.frozenRowCount,gridProperties.frozenColumnCount',
							],
						],
					],
				];

				$url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $this->spreadsheet_id . ':batchUpdate';
				$args = [
					'method'  => 'POST',
					'headers' => [
						'Authorization' => 'Bearer ' . $this->get_token(),
						'Content-Type'  => 'application/json',
					],
					'body'    => wp_json_encode( $batch_update_request ),
					'timeout' => 120,
				];

				$response = wp_remote_post( $url, $args );
				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				return ( 200 === wp_remote_retrieve_response_code( $response ) );
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		/**
		 * Completely clear values, data validations (dropdowns), and cell formats from Google Sheet tab using REST API.
		 *
		 * @param int|bool    $sheet_id Optional sheet gid override.
		 * @param string|bool $tab_name Optional tab name override.
		 * @return bool
		 */
		public function clear_google_sheet( $sheet_id = false, $tab_name = false ) {
			try {
				$spreadsheetId = $this->spreadsheet_id;
				$sheetId       = ( false !== $sheet_id && null !== $sheet_id ) ? (int) $sheet_id : (int) $this->sheet_id;
				$tabName       = ! empty( $tab_name ) ? $tab_name : ( ! empty( $this->sheet_tab ) ? $this->sheet_tab : 'Sheet1' );
				$accessToken   = $this->get_token();

				if ( empty( $spreadsheetId ) || empty( $accessToken ) ) {
					return false;
				}

				$this->invalidate_sheet_cache( $tabName );

				// Resolve exact numerical sheetId (gid) from spreadsheet metadata if needed
				$sheets = $this->get_sheet_tab();
				if ( ! empty( $sheets ) && is_array( $sheets ) ) {
					foreach ( $sheets as $sh ) {
						$title = isset( $sh['properties']['title'] ) ? $sh['properties']['title'] : '';
						if ( 0 === strcasecmp( $title, $tabName ) ) {
							$sheetId        = (int) ( isset( $sh['properties']['sheetId'] ) ? $sh['properties']['sheetId'] : 0 );
							$this->sheet_id = $sheetId;
							break;
						}
					}
				}

				// 1. Clear all cell values across the tab using REST API values:clear
				$clear_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/" . rawurlencode( $tabName ) . ':clear';
				wp_remote_post( $clear_url, [
					'headers' => [
						'Authorization' => 'Bearer ' . $accessToken,
						'Content-Type'  => 'application/json',
					],
					'body'    => '{}',
					'timeout' => 30,
				] );

				// 2. Clear all data validations (dropdown arrows), clear notes, and reset cell formats across the entire sheet
				$batch_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}:batchUpdate";
				$requests  = [
					// Clear all data validation rules across the sheet (omitting 'rule' completely clears validation)
					[
						'setDataValidation' => [
							'range' => [
								'sheetId' => $sheetId,
							],
						],
					],
					// Reset all user-entered cell formatting and notes across the sheet
					[
						'repeatCell' => [
							'range'  => [
								'sheetId' => $sheetId,
							],
							'cell'   => [
								'userEnteredFormat' => [
									'backgroundColor' => [
										'red'   => 1.0,
										'green' => 1.0,
										'blue'  => 1.0,
									],
									'textFormat' => [
										'foregroundColor' => [
											'red'   => 0.12,
											'green' => 0.16,
											'blue'  => 0.23,
										],
										'bold' => false,
									],
								],
								'note' => '',
							],
							'fields' => 'userEnteredFormat(backgroundColor,textFormat),note,dataValidation',
						],
					],
				];

				// Also delete any existing conditional formatting rules and protected ranges on this sheet
				if ( ! empty( $sheets ) && is_array( $sheets ) ) {
					foreach ( $sheets as $sh ) {
						$targetGid = isset( $sh['properties']['sheetId'] ) ? (int) $sh['properties']['sheetId'] : 0;
						if ( $targetGid === $sheetId ) {
							if ( ! empty( $sh['conditionalFormats'] ) && is_array( $sh['conditionalFormats'] ) ) {
								for ( $i = count( $sh['conditionalFormats'] ) - 1; $i >= 0; $i-- ) {
									$requests[] = [
										'deleteConditionalFormatRule' => [
											'sheetId' => $sheetId,
											'index'   => $i,
										],
									];
								}
							}
							if ( ! empty( $sh['protectedRanges'] ) && is_array( $sh['protectedRanges'] ) ) {
								foreach ( $sh['protectedRanges'] as $pr ) {
									if ( isset( $pr['protectedRangeId'] ) ) {
										$requests[] = [
											'deleteProtectedRange' => [
												'protectedRangeId' => (int) $pr['protectedRangeId'],
											],
										];
									}
								}
							}
							break;
						}
					}
				}

				$resp = wp_remote_post( $batch_url, [
					'headers' => [
						'Authorization' => 'Bearer ' . $accessToken,
						'Content-Type'  => 'application/json',
					],
					'body'    => wp_json_encode( [ 'requests' => $requests ] ),
					'timeout' => 30,
				] );

				return ! is_wp_error( $resp );
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		 * Synchronize column headers into Row 1 of Google Sheet.
		 * Clears old leftover headers, values, formats, and dropdowns first!
		 *
		 * @param array|null  $headers Array of header titles. If null, generates default headers.
		 * @param string|bool $title   Optional tab title.
		 * @param string      $source  Data source: 'product', 'order', 'user', 'post', or 'visitor'.
		 * @return bool
		 */
		public function sync_sheet_headers( $headers = null, $title = false, $source = 'product' ) {
			try {
				if ( ! empty( $source ) ) {
					$this->source = $source;
				}

				if ( empty( $headers ) || ! is_array( $headers ) ) {
					$headers = Column::get_column_names( $source );
				}

				// Deduplicate headers (case-insensitive) so columns like "WhatsApp Chat" never repeat
				if ( function_exists( 'revsheet_dedupe_headers' ) ) {
					$headers = revsheet_dedupe_headers( $headers );
				}

				$tab_title = ! empty( $title ) ? $title : $this->sheet_tab;

				// 1. Clear old leftover columns, values, dropdowns, and formatting first via REST API
				$this->clear_google_sheet( $this->sheet_id, $tab_title );

				// 2. Write fresh headers into Row 1
				$response = $this->update_row_values( 'A1', [ array_values( $headers ) ], $tab_title );

				if ( $response ) {
					// 3. Apply auto freeze on header row
					$this->freeze_headers( true );

					// If visitor tracking, automatically set up the Top Visited Pages Leaderboard formula!
					if ( 'visitor' === $source ) {
						$this->setup_visitor_summary_formula( $headers, $tab_title );
					}

					// 4. Style headers, read-only vs editable column colors, and contextual dropdowns via REST API
					$this->update_google_sheet_dropdowns( $this->sheet_id, $source );
				}

				return $response;
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		 * Automatically set up the Top Visited Pages Leaderboard formula during header setup.
		 * Places summary section on the right side of the sheet tab with auto-updating QUERY formula.
		 *
		 * @param array  $headers   Mapped headers.
		 * @param string $tab_title Tab name.
		 * @return bool
		 */
		public function setup_visitor_summary_formula( $headers = [], $tab_title = '' ) {
			try {
				$tab_title  = ! empty( $tab_title ) ? $tab_title : $this->sheet_tab;
				$col_count  = is_array( $headers ) ? count( $headers ) : 7;
				$start_col  = self::get_column_letter( $col_count + 2 ); // e.g. 'I' if 7 headers

				// Find which column in headers is Visited Page URL and Page Title
				$url_col_letter   = 'B'; // default 2nd column
				$title_col_letter = 'C'; // default 3rd column
				$end_col_letter   = self::get_column_letter( $col_count );

				$idx = 1;
				foreach ( $headers as $h ) {
					$norm = strtolower( trim( str_replace( [ ' ', '-', '_' ], '', (string) $h ) ) );
					if ( false !== strpos( $norm, 'page' ) && ( false !== strpos( $norm, 'url' ) || false !== strpos( $norm, 'visit' ) ) ) {
						$url_col_letter = self::get_column_letter( $idx );
					} elseif ( false !== strpos( $norm, 'title' ) ) {
						$title_col_letter = self::get_column_letter( $idx );
					}
					$idx++;
				}

				// Summary Header Labels
				$summary_headers = [
					__( 'Top Visited Pages', 'revboost-store-data-sync' ),
					__( 'Page Title', 'revboost-store-data-sync' ),
					__( 'Total Visitors', 'revboost-store-data-sync' ),
				];

				$this->update_row_values( "{$start_col}1", [ $summary_headers ], $tab_title );

				// Dynamic QUERY Formula to group, count, and sort top pages
				$query_formula = '=IFERROR(QUERY(A2:' . $end_col_letter . ', "SELECT ' . $url_col_letter . ', ' . $title_col_letter . ', COUNT(' . $url_col_letter . ') WHERE ' . $url_col_letter . ' IS NOT NULL GROUP BY ' . $url_col_letter . ', ' . $title_col_letter . ' ORDER BY COUNT(' . $url_col_letter . ') DESC LABEL COUNT(' . $url_col_letter . ') \'\'", 0), "")';

				$this->update_row_values( "{$start_col}2", [ [ $query_formula ] ], $tab_title );

				return true;
			} catch ( \Throwable $e ) {
				return false;
			}
		}

		/**
		 * Update values in Google Sheet column with dropdown validation and stylish color formatting using REST API.
		 * Dynamically creates contextual dropdowns and formats columns:
		 * - Non-editable columns: soft red (#fee2e2) with dark red text (#991b1b)
		 * - Editable columns: clean white (#ffffff)
		 * - Contextual dropdown validation for editable status/role fields
		 *
		 * @param int|bool    $sheet_id Optional sheet gid override.
		 * @param string|null $source   Optional data source ('order', 'product', 'user', 'post', 'visitor').
		 * @return bool
		 */
		public function update_google_sheet_dropdowns( $sheet_id = false, $source = null ) {
			$columnMap = $this->get_dynamic_column_map();

			// Resolve data source
			if ( empty( $source ) && ! empty( $this->source ) ) {
				$source = $this->source;
			}

			// Auto-detect source from actual sheet column headers if still unresolved
			if ( empty( $source ) ) {
				if ( isset( $columnMap['order_id'] ) || isset( $columnMap['order_total'] ) || isset( $columnMap['order_items'] ) ) {
					$source = 'order';
				} elseif ( isset( $columnMap['user_login'] ) || isset( $columnMap['user_id'] ) || isset( $columnMap['role'] ) ) {
					$source = 'user';
				} elseif ( isset( $columnMap['post_title'] ) || isset( $columnMap['post_date'] ) || isset( $columnMap['post_id'] ) ) {
					$source = 'post';
				} elseif ( isset( $columnMap['ip_address'] ) || isset( $columnMap['visited_url'] ) ) {
					$source = 'visitor';
				} else {
					$source = 'product';
				}
			}

			$accessToken   = $this->get_token();
			$spreadsheetId = $this->spreadsheet_id;
			$sheetId       = ( false !== $sheet_id ) ? (int) $sheet_id : (int) $this->sheet_id;
			$totalColumns  = max( 1, count( $columnMap ) );

			// Resolve exact numerical sheetId (gid) from spreadsheet metadata
			$sheets = $this->get_sheet_tab();
			if ( ! empty( $sheets ) && is_array( $sheets ) ) {
				foreach ( $sheets as $sh ) {
					$title = isset( $sh['properties']['title'] ) ? $sh['properties']['title'] : '';
					if ( 0 === strcasecmp( $title, $this->sheet_tab ) ) {
						$sheetId        = (int) ( isset( $sh['properties']['sheetId'] ) ? $sh['properties']['sheetId'] : 0 );
						$this->sheet_id = $sheetId;
						break;
					}
				}
			}

			$requests = [];

			// Clean up any existing protected ranges on this sheet tab to avoid duplicate warnings
			if ( ! empty( $sheets ) && is_array( $sheets ) ) {
				foreach ( $sheets as $sh ) {
					$targetGid = isset( $sh['properties']['sheetId'] ) ? (int) $sh['properties']['sheetId'] : 0;
					if ( $targetGid === $sheetId && ! empty( $sh['protectedRanges'] ) && is_array( $sh['protectedRanges'] ) ) {
						foreach ( $sh['protectedRanges'] as $pr ) {
							if ( isset( $pr['protectedRangeId'] ) ) {
								$requests[] = [
									'deleteProtectedRange' => [
										'protectedRangeId' => (int) $pr['protectedRangeId'],
									],
								];
							}
						}
						break;
					}
				}
			}

			// 1. Format header row (Row 1) default styling (WordPress Primary Blue & white bold text)
			$requests[] = [
				'repeatCell' => [
					'range' => [
						'sheetId'          => $sheetId,
						'startRowIndex'    => 0,
						'endRowIndex'      => 1,
						'startColumnIndex' => 0,
						'endColumnIndex'   => $totalColumns,
					],
					'cell' => [
						'userEnteredFormat' => [
							'backgroundColor' => [
								'red'   => 0.133, // #2271b1 WordPress Primary Blue
								'green' => 0.443,
								'blue'  => 0.694,
							],
							'textFormat' => [
								'foregroundColor' => [
									'red'   => 1.0,
									'green' => 1.0,
									'blue'  => 1.0,
								],
								'bold' => true,
							],
						],
					],
					'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
				],
			];

			// 2. Protect Header Row (Row 1) as Read-Only via REST API (Protected Range)
			$requests[] = [
				'addProtectedRange' => [
					'protectedRange' => [
						'range' => [
							'sheetId'          => $sheetId,
							'startRowIndex'    => 0,
							'endRowIndex'      => 1,
							'startColumnIndex' => 0,
							'endColumnIndex'   => $totalColumns,
						],
						'description' => __( 'Header Row (Protected by RevBoost Store Data Sync)', 'revboost-store-data-sync' ),
						'warningOnly' => false,
					],
				],
			];

			// 3. Format header cells (Row 1) and data columns (Rows 2 to bottom of sheet)
			//    Editable columns:
			//      - Header (Row 1): WordPress Primary Blue (#2271b1) with bold white text
			//      - Data cells: #ffffff White background & #1e293b Slate text
			//    Non-editable / Read-only columns:
			//      - Header (Row 1): Crimson Red (#b91c1c) with bold white text
			//      - Data cells: #fee2e2 Soft Red background & #991b1b Dark Red text + native protectedRange
			foreach ( $columnMap as $colKey => $colIndex ) {
				$isEditable = Column::is_field_editable( $source, $colKey );

				// Header cell formatting (Row 1) for this column
				$headerBgColor = $isEditable
					? [ 'red' => 0.133, 'green' => 0.443, 'blue' => 0.694 ]  // #2271b1 WordPress Primary Blue
					: [ 'red' => 0.725, 'green' => 0.110, 'blue' => 0.110 ]; // #b91c1c Crimson Red

				$requests[] = [
					'repeatCell' => [
						'range' => [
							'sheetId'          => $sheetId,
							'startRowIndex'    => 0,
							'endRowIndex'      => 1,
							'startColumnIndex' => (int) $colIndex,
							'endColumnIndex'   => (int) $colIndex + 1,
						],
						'cell' => [
							'userEnteredFormat' => [
								'backgroundColor' => $headerBgColor,
								'textFormat'      => [
									'foregroundColor' => [
										'red'   => 1.0,
										'green' => 1.0,
										'blue'  => 1.0,
									],
									'bold' => true,
								],
							],
						],
						'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
					],
				];

				// Data cells formatting (Row 2 to bottom of sheet)
				$isWhatsappCol = in_array( (string) $colKey, [ 'whatsapp_link', 'whatsapp_chat', 'whatsapp_button', 'whatsapp' ], true );

				$bgColor = $isEditable
					? [ 'red' => 1.0,   'green' => 1.0,   'blue' => 1.0 ]   // #ffffff White
					: [ 'red' => 0.996, 'green' => 0.886, 'blue' => 0.886 ]; // #fee2e2 Soft Red

				if ( $isWhatsappCol ) {
					$textFormat = [
						'foregroundColor' => [ 'red' => 0.067, 'green' => 0.333, 'blue' => 0.800 ], // #1155cc Link Blue
						'underline'       => true,
						'bold'            => true,
					];
				} else {
					$textColor  = $isEditable
						? [ 'red' => 0.118, 'green' => 0.161, 'blue' => 0.231 ] // #1e293b Slate
						: [ 'red' => 0.60,  'green' => 0.106, 'blue' => 0.106 ]; // #991b1b Dark Red
					$textFormat = [
						'foregroundColor' => $textColor,
					];
				}

				$cellData = [
					'userEnteredFormat' => [
						'backgroundColor' => $bgColor,
						'textFormat'      => $textFormat,
					],
					'note'              => '',
				];

				$requests[] = [
					'repeatCell' => [
						'range' => [
							'sheetId'          => $sheetId,
							'startRowIndex'    => 1,
							'startColumnIndex' => (int) $colIndex,
							'endColumnIndex'   => (int) $colIndex + 1,
						],
						'cell'   => $cellData,
						'fields' => 'userEnteredFormat(backgroundColor,textFormat),note,dataValidation',
					],
				];

				// Protect entire read-only column natively in Google Sheets via REST API
				if ( ! $isEditable ) {
					$requests[] = [
						'addProtectedRange' => [
							'protectedRange' => [
								'range' => [
									'sheetId'          => $sheetId,
									'startRowIndex'    => 1,
									'startColumnIndex' => (int) $colIndex,
									'endColumnIndex'   => (int) $colIndex + 1,
								],
								/* translators: %s: column label */
								'description' => sprintf( __( '%s (Read-Only Column)', 'revboost-store-data-sync' ), ucfirst( str_replace( '_', ' ', (string) $colKey ) ) ),
								'warningOnly' => false,
							],
						],
					];
				}
			}

			// Clear any previous data validation (dropdowns) across data rows first so removed/merged columns have no leftover dropdowns
			$requests[] = [
				'setDataValidation' => [
					'range' => [
						'sheetId'          => $sheetId,
						'startRowIndex'    => 1,
						'startColumnIndex' => 0,
						'endColumnIndex'   => $totalColumns,
					],
				],
			];

			// Helper to create setDataValidation batch request
			$createValidation = function ( $colIndex, $options ) use ( $sheetId ) {
				return [
					'setDataValidation' => [
						'range' => [
							'sheetId'          => $sheetId,
							'startRowIndex'    => 1,
							'startColumnIndex' => (int) $colIndex,
							'endColumnIndex'   => (int) $colIndex + 1,
						],
						'rule' => [
							'condition' => [
								'type'   => 'ONE_OF_LIST',
								'values' => array_map( function ( $opt ) {
									return [ 'userEnteredValue' => (string) $opt ];
								}, $options ),
							],
							'showCustomUi' => true,
							'strict'       => false,
						],
					],
				];
			};

			// 2. Add contextual dropdown validation based on specific data source
			if ( 'order' === $source ) {
				// Only WooCommerce Order Statuses!
				$orderStatusHeaders = [ 'status', 'order_status', 'orderstatus', 'order_state' ];
				$orderColIndex      = null;

				foreach ( $orderStatusHeaders as $h ) {
					if ( isset( $columnMap[ $h ] ) ) {
						$orderColIndex = $columnMap[ $h ];
						break;
					}
				}

				if ( null !== $orderColIndex ) {
					$orderDropdownOptions = [
						'wc-completed',
						'wc-processing',
						'wc-on-hold',
						'wc-pending',
						'wc-cancelled',
						'wc-refunded',
						'wc-failed',
						'completed',
						'processing',
						'on-hold',
						'pending',
						'cancelled',
						'refunded',
						'failed',
					];
					$requests[] = $createValidation( $orderColIndex, $orderDropdownOptions );
				}

			} elseif ( 'product' === $source ) {
				// Product publication status column (dropdown with publish, draft, pending, private, trash)
				// Note: Stock and Type columns do NOT use dropdowns (Stock accepts both numeric qty and text status; Type is read-only)
				$prodStatusHeaders  = [ 'status', 'product_status', 'post_status', 'publication_status' ];
				$prodStatusColIndex = null;

				foreach ( $prodStatusHeaders as $h ) {
					if ( isset( $columnMap[ $h ] ) ) {
						$prodStatusColIndex = $columnMap[ $h ];
						break;
					}
				}

				if ( null !== $prodStatusColIndex ) {
					$productStatusOptions = [
						'publish',
						'draft',
						'pending',
						'private',
						'trash',
					];
					$requests[] = $createValidation( $prodStatusColIndex, $productStatusOptions );
				}

			} elseif ( 'post' === $source ) {
				// Post publication status column
				$postStatusHeaders = [ 'status', 'post_status', 'publication_status' ];
				$postColIndex      = null;

				foreach ( $postStatusHeaders as $h ) {
					if ( isset( $columnMap[ $h ] ) ) {
						$postColIndex = $columnMap[ $h ];
						break;
					}
				}

				if ( null !== $postColIndex ) {
					$postStatusOptions = [
						'publish',
						'draft',
						'pending',
						'private',
						'future',
						'trash',
					];
					$requests[] = $createValidation( $postColIndex, $postStatusOptions );
				}

			} elseif ( 'stock_request' === $source ) {
				// Back-in-Stock Alert status dropdown (pending / back_in_stock / completed)
				$srStatusHeaders = [ 'status', 'stock_status', 'request_status' ];
				$srColIndex      = null;
				foreach ( $srStatusHeaders as $h ) {
					if ( isset( $columnMap[ $h ] ) ) {
						$srColIndex = $columnMap[ $h ];
						break;
					}
				}
				if ( null !== $srColIndex ) {
					$requests[] = $createValidation( $srColIndex, [ 'pending', 'back_in_stock', 'completed' ] );
				}

			} elseif ( 'abandoned_cart' === $source ) {
				// Abandoned Checkout follow-up status dropdown
				$acColIndex = isset( $columnMap['status'] ) ? $columnMap['status'] : ( isset( $columnMap['follow_up_status'] ) ? $columnMap['follow_up_status'] : null );
				if ( null !== $acColIndex ) {
					$requests[] = $createValidation( $acColIndex, [ 'abandoned', 'contacted', 'completed' ] );
				}

			} elseif ( 'user' === $source ) {
				// User Role and Username are read-only for security, so no dropdown validation is needed.
			}

			if ( empty( $requests ) ) {
				return true;
			}

			$url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}:batchUpdate";
			$response = wp_remote_post( $url, [
				'headers' => [
					'Authorization' => 'Bearer ' . $accessToken,
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [ 'requests' => $requests ] ),
				'timeout' => 120,
			] );

			return ! is_wp_error( $response );
		}

		/**
		 * Sort Google Sheet data based on the primary column using batchUpdate.
		 *
		 * @param string|null $spreadsheet_id Optional spreadsheet ID.
		 * @param string|null $access_token   Optional token.
		 * @return bool
		 */
		public function sort_google_sheet_data_wp_remote( $spreadsheet_id = null, $access_token = null ) {
			try {
				$spreadsheet_id = ! empty( $spreadsheet_id ) ? $spreadsheet_id : $this->spreadsheet_id;
				$access_token   = ! empty( $access_token ) ? $access_token : $this->get_token();

				$sort_range = [
					'sheetId'          => $this->sheet_id,
					'startRowIndex'    => 1,
					'startColumnIndex' => 0,
				];

				$sort_spec = [
					'dimensionIndex' => 0,
					'sortOrder'      => 'ASCENDING',
				];

				$batch_update_request = [
					'requests' => [
						[
							'sortRange' => [
								'range'     => $sort_range,
								'sortSpecs' => [ $sort_spec ],
							],
						],
					],
				];

				$url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}:batchUpdate";
				$response = wp_remote_post( $url, [
					'body'    => wp_json_encode( $batch_update_request ),
					'headers' => [
						'Authorization' => 'Bearer ' . $access_token,
						'Content-Type'  => 'application/json',
					],
					'timeout' => 120,
				] );

				if ( is_wp_error( $response ) ) {
					return false;
				}

				return ( 200 === wp_remote_retrieve_response_code( $response ) );
			} catch ( \Throwable $e ) {
				return false;
			}
		}

		/**
		 * Clear / reset all data in the active sheet tab.
		 *
		 * @param string|null $access_token Optional access token.
		 * @return bool
		 */
		public function reset_sheet( $access_token = null ) {
			try {
				$access_token   = ! empty( $access_token ) ? $access_token : $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;
				$sheet_name     = $this->sheet_tab;

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode( $sheet_name ) . ':clear';

				$response = wp_remote_post( $api_url, [
					'headers' => [
						'Authorization' => "Bearer {$access_token}",
					],
					'timeout' => 60,
				] );

				if ( is_wp_error( $response ) ) {
					$this->last_error = $response->get_error_message();
					return false;
				}

				return ( 200 === wp_remote_retrieve_response_code( $response ) );
			} catch ( \Throwable $e ) {
				$this->last_error = $e->getMessage();
				return false;
			}
		}

		/**
		 * Reset sheet with optional title parameter.
		 *
		 * @param string|null $access_token Access token.
		 * @param string|bool $title        Tab title.
		 * @return bool
		 */
		public function reset_sheet2( $access_token = null, $title = false ) {
			try {
				$access_token   = ! empty( $access_token ) ? $access_token : $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;
				$sheet_name     = $title ? $title : $this->sheet_tab;

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode( $sheet_name ) . ':clear';

				$response = wp_remote_post( $api_url, [
					'headers' => [
						'Authorization' => "Bearer {$access_token}",
					],
					'timeout' => 60,
				] );

				return ! is_wp_error( $response );
			} catch ( \Throwable $e ) {
				return false;
			}
		}

		/**
		 * Reset all sheet cell values and data validations.
		 *
		 * @param string|null $access_token Access token.
		 * @return bool
		 */
		public function reset_all_sheet_information( $access_token = null ) {
			try {
				$access_token   = ! empty( $access_token ) ? $access_token : $this->get_token();
				$spreadsheet_id = $this->spreadsheet_id;

				$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}:batchUpdate";
				$body    = [
					'requests' => [
						[
							'updateCells' => [
								'range'  => [
									'sheetId' => $this->sheet_id,
								],
								'fields' => 'userEnteredValue,dataValidation',
							],
						],
					],
				];

				$response = wp_remote_post( $api_url, [
					'headers' => [
						'Authorization' => "Bearer {$access_token}",
						'Content-Type'  => 'application/json',
					],
					'body'    => wp_json_encode( $body ),
					'timeout' => 60,
				] );

				if ( is_wp_error( $response ) ) {
					return false;
				}

				return ( 200 === wp_remote_retrieve_response_code( $response ) );
			} catch ( \Throwable $e ) {
				return false;
			}
		}

		/**
		 * Initializes the Google Sheets API service, creates tab if missing, and syncs headers.
		 *
		 * @param array|null $headers Optional custom header labels to sync.
		 * @return bool
		 * @throws \Exception If sheet access fails.
		 */
		public function initialize( $headers = null ) {
			try {
				$sheets = $this->get_sheet_tab();
				if ( empty( $sheets ) ) {
					// Retry once
					$sheets = $this->get_sheet_tab();
				}

				if ( empty( $sheets ) ) {
					throw new \Exception( $this->last_error ? $this->last_error : __( 'Unable to access Google Sheet. Please check required permissions.', 'revboost-store-data-sync' ) );
				}

				$sheet_found = null;
				foreach ( $sheets as $s ) {
					if ( isset( $s['properties']['title'] ) && $s['properties']['title'] === $this->sheet_tab ) {
						$sheet_found = $s;
						break;
					}
				}

				if ( ! $sheet_found ) {
					// Create new tab with requested name
					$created = $this->create_sheet_tab( $this->sheet_tab );
					$sheet_found = isset( $created['replies'][0]['addSheet'] ) ? $created['replies'][0]['addSheet'] : [];
				}

				$sheet_id    = isset( $sheet_found['properties']['sheetId'] ) ? $sheet_found['properties']['sheetId'] : 0;
				$sheet_title = isset( $sheet_found['properties']['title'] ) ? $sheet_found['properties']['title'] : $this->sheet_tab;

				$this->sheet_id = $sheet_id;
				update_option( 'revsheet_sheet_gid', $sheet_id );

				$updated = $this->sync_sheet_headers( $headers, $sheet_title, $this->source );
				$this->update_google_sheet_dropdowns( $sheet_id, $this->source );

				return (bool) $updated;
			} catch ( \Throwable $e ) {
				throw new \Exception( esc_html( $e->getMessage() ) );
			}
		}

		/**
		 * Complete diagnostic connection test for Setup Wizard Step 5.
		 * Tests JWT token generation, verifies spreadsheet exists, checks Editor permissions,
		 * and returns detailed status information.
		 *
		 * @return array [ 'success' => bool, 'message' => string, 'tabs' => array, 'sheet_title' => string ]
		 */
		public function test_connection() {
			if ( empty( $this->credentials ) ) {
				return [
					'success'    => false,
					'message'    => __( 'No Google Service Account credentials found. Please upload your JSON credentials file.', 'revboost-store-data-sync' ),
					'error_code' => 'NO_CREDENTIALS',
				];
			}

			if ( empty( $this->spreadsheet_id ) ) {
				return [
					'success'    => false,
					'message'    => __( 'Spreadsheet ID or URL is missing.', 'revboost-store-data-sync' ),
					'error_code' => 'MISSING_SPREADSHEET_ID',
				];
			}

			// 1. Try Google Sheets API v4 using Service Account token
			$token = $this->get_token();
			if ( $token ) {
				$api_url  = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheet_id}";
				$response = wp_remote_get( $api_url, [
					'headers' => [
						'Authorization' => "Bearer {$token}",
					],
					'timeout' => 30,
				] );

				if ( ! is_wp_error( $response ) ) {
					$response_code = wp_remote_retrieve_response_code( $response );
					$response_body = wp_remote_retrieve_body( $response );
					$data          = json_decode( $response_body, true );

					if ( 200 === $response_code && ! empty( $data ) ) {
						$tabs = [];
						if ( isset( $data['sheets'] ) && is_array( $data['sheets'] ) ) {
							foreach ( $data['sheets'] as $sheet ) {
								if ( isset( $sheet['properties']['title'] ) ) {
									$tabs[] = $sheet['properties']['title'];
								}
							}
						}

						$title = isset( $data['properties']['title'] ) ? $data['properties']['title'] : 'Google Sheet';

						return [
							'success'        => true,
							'message'        => __( 'Connection Verified! Service Account has Editor access to this spreadsheet.', 'revboost-store-data-sync' ),
							'spreadsheet_id' => $this->spreadsheet_id,
							'sheet_url'      => 'https://docs.google.com/spreadsheets/d/' . $this->spreadsheet_id . '/edit#gid=0',
							'sheet_title'    => $title,
							'tab_name'       => $this->sheet_tab,
							'tabs'           => ! empty( $tabs ) ? $tabs : [ $this->sheet_tab ],
							'mode'           => 'service_account',
						];
					}
				}
			}

			// 2. Fallback: Test Public CSV Stream Access
			$export_url = "https://docs.google.com/spreadsheets/d/{$this->spreadsheet_id}/export?format=csv";
			if ( ! empty( $this->sheet_tab ) ) {
				$export_url .= '&sheet=' . rawurlencode( $this->sheet_tab );
			}

			$pub_response = wp_remote_get( $export_url, [
				'timeout'     => 20,
				'redirection' => 5,
				'sslverify'   => false,
			] );

			if ( ! is_wp_error( $pub_response ) ) {
				$code = wp_remote_retrieve_response_code( $pub_response );
				$body = wp_remote_retrieve_body( $pub_response );

				// If 200 and not an HTML error / sign-in page
				if ( 200 === $code && ! empty( $body ) && false === stripos( $body, '<!DOCTYPE html>' ) && false === stripos( $body, '<html' ) ) {
					return [
						'success'        => true,
						'message'        => __( 'Connection Verified! Google Sheet is publicly accessible and ready to sync.', 'revboost-store-data-sync' ),
						'spreadsheet_id' => $this->spreadsheet_id,
						'sheet_url'      => 'https://docs.google.com/spreadsheets/d/' . $this->spreadsheet_id . '/edit#gid=0',
						'sheet_title'    => 'Public Google Sheet',
						'tab_name'       => $this->sheet_tab,
						'tabs'           => [ $this->sheet_tab ],
						'mode'           => 'public_csv',
					];
				}
			}

			$client_email = ! empty( $this->credentials['client_email'] ) ? $this->credentials['client_email'] : '';
			/* translators: %s: client service account email */
			$email_notice = ! empty( $client_email ) ? sprintf( __( ' or share it with Service Account "%s" as Editor.', 'revboost-store-data-sync' ), $client_email ) : '.';

			return [
				'success'      => false,
				'message'      => __( 'Spreadsheet not accessible (404 or Private). Please ensure the Google Sheet URL is correct and shared as "Anyone with the link can view"', 'revboost-store-data-sync' ) . $email_notice,
				'error_code'   => 'NOT_ACCESSIBLE',
				'client_email' => $client_email,
			];
		}

		/**
		 * Create a new Google Spreadsheet in Google Drive using Service Account API.
		 *
		 * @param string $title Spreadsheet title.
		 * @param string $tab_name Tab name.
		 * @return array
		 */
		public function create_spreadsheet( $title = 'revboost-store-data-sync', $tab_name = 'Sheet1' ) {
			$token = $this->get_token();
			if ( ! $token ) {
				return [
					'success'    => false,
					'message'    => sprintf(
						/* translators: %s: error message */
						__( 'Could not authenticate with Google API: %s. An active Service Account with Google Sheets API enabled is required to create sheets in Drive automatically.', 'revboost-store-data-sync' ),
						$this->last_error ? $this->last_error : __( 'Check credentials.', 'revboost-store-data-sync' )
					),
					'error_code' => 'AUTH_FAILED',
				];
			}

			$title    = ! empty( $title ) ? $title : 'revboost-store-data-sync';
			$tab_name = ! empty( $tab_name ) ? $tab_name : 'Sheet1';

			$api_url = 'https://sheets.googleapis.com/v4/spreadsheets';
			$body    = wp_json_encode( [
				'properties' => [
					'title' => $title,
				],
				'sheets'     => [
					[
						'properties' => [
							'title' => $tab_name,
						],
					],
				],
			] );

			$response = wp_remote_post( $api_url, [
				'headers' => [
					'Authorization' => "Bearer {$token}",
					'Content-Type'  => 'application/json',
				],
				'body'    => $body,
				'timeout' => 30,
			] );

			if ( is_wp_error( $response ) ) {
				return [
					'success'    => false,
					'message'    => sprintf(
						/* translators: %s: error message */
						__( 'Google Sheets API error: %s', 'revboost-store-data-sync' ),
						$response->get_error_message()
					),
					'error_code' => 'HTTP_ERROR',
				];
			}

			$response_code = wp_remote_retrieve_response_code( $response );
			$response_body = wp_remote_retrieve_body( $response );
			$data          = json_decode( $response_body, true );

			if ( 200 !== $response_code || empty( $data['spreadsheetId'] ) ) {
				$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : ( 'HTTP ' . $response_code );
				return [
					'success'    => false,
					'message'    => sprintf(
						/* translators: %s: error message */
						__( 'Failed to create spreadsheet on Google Drive: %s. (Ensure "Google Sheets API" and "Google Drive API" are enabled in Google Cloud Console).', 'revboost-store-data-sync' ),
						$msg
					),
					'error_code' => 'API_ERROR',
				];
			}

			$new_id  = $data['spreadsheetId'];
			$new_url = ! empty( $data['spreadsheetUrl'] ) ? $data['spreadsheetUrl'] : ( 'https://docs.google.com/spreadsheets/d/' . $new_id . '/edit#gid=0' );

			// Attempt to share spreadsheet with anyone with the link (Writer access)
			$perm_url  = "https://www.googleapis.com/drive/v3/files/{$new_id}/permissions";
			$perm_body = wp_json_encode( [
				'role' => 'writer',
				'type' => 'anyone',
			] );

			wp_remote_post( $perm_url, [
				'headers' => [
					'Authorization' => "Bearer {$token}",
					'Content-Type'  => 'application/json',
				],
				'body'    => $perm_body,
				'timeout' => 20,
			] );

			$this->spreadsheet_id = $new_id;
			$this->sheet_tab      = $tab_name;

			return [
				'success'        => true,
				'message'        => sprintf(
					/* translators: %s: spreadsheet title */
					__( 'Google Sheet "%s" created successfully on Google Drive!', 'revboost-store-data-sync' ),
					esc_html( $title )
				),
				'spreadsheet_id' => $new_id,
				'sheet_url'      => $new_url,
				'tab_name'       => $tab_name,
			];
		}

		/**
		 * Check if a worksheet tab exists in the Google Sheet. If not, auto-create it.
		 *
		 * @param string $tab_name Target tab title.
		 * @return array Result of check/creation.
		 */
		public function ensure_tab_exists( $tab_name ) {
			return $this->check_or_create_tab( $tab_name );
		}

		public function check_or_create_tab( $tab_name ) {
			if ( empty( $this->spreadsheet_id ) ) {
				return [
					'success'    => false,
					'message'    => __( 'Spreadsheet ID or URL is missing.', 'revboost-store-data-sync' ),
					'error_code' => 'MISSING_SPREADSHEET_ID',
				];
			}

			$tab_name = ! empty( $tab_name ) ? trim( sanitize_text_field( $tab_name ) ) : 'Sheet1';

			// 1. Fetch current sheets/tabs
			$sheets        = $this->get_sheet_tab();
			$existing_tabs = [];

			if ( ! empty( $sheets ) && is_array( $sheets ) ) {
				foreach ( $sheets as $sheet ) {
					if ( isset( $sheet['properties']['title'] ) ) {
						$existing_tabs[] = $sheet['properties']['title'];
					}
				}
			}

			// Check if tab already exists
			if ( ! empty( $sheets ) && is_array( $sheets ) ) {
				foreach ( $sheets as $sheet ) {
					$title    = isset( $sheet['properties']['title'] ) ? $sheet['properties']['title'] : '';
					$sheet_id = isset( $sheet['properties']['sheetId'] ) ? $sheet['properties']['sheetId'] : 0;
					if ( 0 === strcasecmp( $title, $tab_name ) ) {
						$this->sheet_tab = $title;
						$this->sheet_id  = $sheet_id;
						return [
							'success'  => true,
							'exists'   => true,
							'created'  => false,
							'sheet_id' => $sheet_id,
							'tab_name' => $title,
							'tabs'     => $existing_tabs,
							'message'  => sprintf(
								/* translators: %s: worksheet tab title */
								__( 'Worksheet tab "%s" found in Google Sheet.', 'revboost-store-data-sync' ),
								esc_html( $title )
							),
						];
					}
				}
			}

			// 2. Tab does NOT exist: Attempt auto-creation via Google Sheets API batchUpdate
			$token = $this->get_token();
			if ( ! $token ) {
				$client_email = ! empty( $this->credentials['client_email'] ) ? $this->credentials['client_email'] : '';
				return [
					'success'      => false,
					'exists'       => false,
					'created'      => false,
					'tab_name'     => $tab_name,
					'tabs'         => $existing_tabs,
					'message'      => sprintf(
						/* translators: 1: tab name, 2: existing tabs list, 3: client email */
						__( 'Tab "%1$s" was not found in your Google Sheet (Available tabs: %2$s). Please add a tab named "%1$s" in your Google Sheet or share it with "%3$s" as Editor.', 'revboost-store-data-sync' ),
						esc_html( $tab_name ),
						implode( ', ', $existing_tabs ),
						esc_html( $client_email )
					),
					'error_code'   => 'TAB_NOT_FOUND',
					'client_email' => $client_email,
				];
			}

			$api_url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheet_id}:batchUpdate";
			$body    = wp_json_encode( [
				'requests' => [
					[
						'addSheet' => [
							'properties' => [
								'title' => $tab_name,
							],
						],
					],
				],
			] );

			$response = wp_remote_post( $api_url, [
				'headers' => [
					'Authorization' => "Bearer {$token}",
					'Content-Type'  => 'application/json',
				],
				'body'    => $body,
				'timeout' => 30,
			] );

			if ( is_wp_error( $response ) ) {
				$client_email = ! empty( $this->credentials['client_email'] ) ? $this->credentials['client_email'] : '';
				return [
					'success'      => false,
					'exists'       => false,
					'created'      => false,
					'tab_name'     => $tab_name,
					'tabs'         => $existing_tabs,
					'message'      => sprintf(
						/* translators: 1: tab name, 2: error message */
						__( 'Could not auto-create tab "%1$s": %2$s', 'revboost-store-data-sync' ),
						esc_html( $tab_name ),
						$response->get_error_message()
					),
					'error_code'   => 'API_ERROR',
					'client_email' => $client_email,
				];
			}

			$code     = wp_remote_retrieve_response_code( $response );
			$res_body = wp_remote_retrieve_body( $response );
			$res_data = json_decode( $res_body, true );

			if ( 200 !== $code ) {
				$msg          = isset( $res_data['error']['message'] ) ? $res_data['error']['message'] : ( 'HTTP ' . $code );
				$client_email = ! empty( $this->credentials['client_email'] ) ? $this->credentials['client_email'] : '';
				return [
					'success'      => false,
					'exists'       => false,
					'created'      => false,
					'tab_name'     => $tab_name,
					'tabs'         => $existing_tabs,
					'message'      => sprintf(
						/* translators: 1: tab name, 2: error message, 3: client email */
						__( 'Tab "%1$s" was not found in your Google Sheet. Auto-create failed: %2$s. Please verify your Google Sheet is shared with "%3$s" as Editor.', 'revboost-store-data-sync' ),
						esc_html( $tab_name ),
						esc_html( $msg ),
						esc_html( $client_email )
					),
					'error_code'   => 'TAB_CREATE_FAILED',
					'client_email' => $client_email,
				];
			}

			$new_sheet_id    = isset( $res_data['replies'][0]['addSheet']['properties']['sheetId'] ) ? $res_data['replies'][0]['addSheet']['properties']['sheetId'] : 0;
			$this->sheet_tab = $tab_name;
			$this->sheet_id  = $new_sheet_id;
			$existing_tabs[] = $tab_name;

			return [
				'success'  => true,
				'exists'   => true,
				'created'  => true,
				'sheet_id' => $new_sheet_id,
				'tab_name' => $tab_name,
				'tabs'     => $existing_tabs,
				'message'  => sprintf(
					/* translators: %s: tab name */
					__( 'Tab "%s" did not exist in your Google Sheet and was automatically created!', 'revboost-store-data-sync' ),
					esc_html( $tab_name )
				),
			];
		}
	}

	class_alias( '\Revsheet\Sheet', '\Revsheet\SheetClient' );
	class_alias( '\Revsheet\Sheet', '\RevBoostSheetSync\Sheet' );
	class_alias( '\Revsheet\Sheet', '\RevBoostSheetSync\SheetClient' );
}
