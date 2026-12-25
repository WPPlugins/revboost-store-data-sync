<?php
/**
 * AJAX Handler for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( '\Revsheet\Ajax' ) ) {

    /**
     * Ajax class
     */
    final class Ajax {

        /**
         * Constructor
         */
        public function __construct() {
            add_action( 'wp_ajax_revsheet_save_settings', [ $this, 'save_settings' ] );
            add_action( 'wp_ajax_revsheet_save_credential', [ $this, 'save_credential' ] );
            add_action( 'wp_ajax_revsheet_delete_credential', [ $this, 'delete_credential' ] );
            add_action( 'wp_ajax_revsheet_get_credentials', [ $this, 'get_credentials' ] );
            add_action( 'wp_ajax_revsheet_create_sheet', [ $this, 'create_sheet' ] );
            add_action( 'wp_ajax_revsheet_test_sheet', [ $this, 'test_sheet' ] );
            add_action( 'wp_ajax_revsheet_save_task', [ $this, 'save_task' ] );
            add_action( 'wp_ajax_revsheet_delete_task', [ $this, 'delete_task' ] );
            add_action( 'wp_ajax_revsheet_toggle_task_status', [ $this, 'toggle_task_status' ] );
            add_action( 'wp_ajax_revsheet_get_task', [ $this, 'get_task' ] );
            add_action( 'wp_ajax_revsheet_sync_task_now', [ $this, 'sync_task_now' ] );
            add_action( 'wp_ajax_revsheet_sync_step5_headers', [ $this, 'sync_step5_headers' ] );
            add_action( 'wp_ajax_revsheet_restore_history_log', [ $this, 'restore_history_log' ] );
            add_action( 'wp_ajax_revsheet_clear_history_logs', [ $this, 'clear_history_logs' ] );
        }

        /**
         * Save settings via AJAX
         *
         * @return void
         */
        public function save_settings() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $raw_data = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['settings'] ) ) : [];
            $settings = [];

            foreach ( $raw_data as $key => $value ) {
                if ( 'webhook_token' === $key ) {
                    $clean_token = sanitize_text_field( wp_unslash( $value ) );
                    if ( ! empty( $clean_token ) ) {
                        update_option( 'revsheet_webhook_token', $clean_token );
                    }
                    continue;
                }
                $settings[ sanitize_key( $key ) ] = sanitize_text_field( wp_unslash( $value ) );
            }

            $boolean_toggles = [
                'enable_detailed_logs',
                'enable_visitor_track',
                'enable_abandoned_cart_sync',
                'enable_stock_request_sync',
            ];
            foreach ( $boolean_toggles as $toggle_key ) {
                if ( ! isset( $settings[ $toggle_key ] ) ) {
                    $settings[ $toggle_key ] = '0';
                }
            }

            update_option( 'revsheet_settings', $settings );

            wp_send_json_success( [
                'message'  => __( 'Settings saved successfully.', 'revboost-store-data-sync' ),
                'settings' => $settings,
            ] );
        }

        /**
         * Save Google Service Account Credential via AJAX
         *
         * @return void
         */
        public function save_credential() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON input validated by json_decode() and all fields sanitized individually below.
            $raw_json = isset( $_POST['json_data'] ) ? wp_unslash( $_POST['json_data'] ) : '';
            $name     = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

            if ( empty( $raw_json ) ) {
                wp_send_json_error( [ 'message' => __( 'No JSON key content provided.', 'revboost-store-data-sync' ) ] );
            }

            $data = json_decode( $raw_json, true );
            if ( ! is_array( $data ) || empty( $data['client_email'] ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid Google Service Account JSON. Missing client_email.', 'revboost-store-data-sync' ) ] );
            }

            $cred = revsheet_save_credential([
                'name'         => ! empty( $name ) ? $name : ( ! empty( $data['project_id'] ) ? $data['project_id'] . ' Account' : 'Google Service Account' ),
                'client_email' => sanitize_email( $data['client_email'] ),
                'project_id'   => ! empty( $data['project_id'] ) ? sanitize_text_field( $data['project_id'] ) : '',
                'private_key'  => ! empty( $data['private_key'] ) ? $data['private_key'] : '',
            ]);

            wp_send_json_success([
                'message'    => __( 'Credential saved successfully to database!', 'revboost-store-data-sync' ),
                'credential' => $cred,
                'all'        => array_values( revsheet_get_credentials() ),
            ]);
        }

        /**
         * Delete credential via AJAX
         *
         * @return void
         */
        public function delete_credential() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $id = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
            if ( empty( $id ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid credential ID.', 'revboost-store-data-sync' ) ] );
            }

            revsheet_delete_credential( $id );

            wp_send_json_success([
                'message' => __( 'Credential deleted successfully.', 'revboost-store-data-sync' ),
                'all'     => array_values( revsheet_get_credentials() ),
            ]);
        }

        /**
         * Get credentials list
         *
         * @return void
         */
        public function get_credentials() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            wp_send_json_success([
                'credentials' => array_values( revsheet_get_credentials() ),
            ]);
        }

        /**
         * Create new Google Sheet via AJAX
         *
         * @return void
         */
        public function create_sheet() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $sheet_name = isset( $_POST['sheet_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sheet_name'] ) ) : 'revboost-store-data-sync';
            $tab_name   = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Products';
            $cred_id    = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';

            if ( empty( $sheet_name ) ) {
                $sheet_name = 'revboost-store-data-sync';
            }
            if ( empty( $tab_name ) ) {
                $tab_name = 'Products';
            }

            // Attempt to create REAL spreadsheet on Google Drive via Sheet model
            $sheet  = new Sheet( null, $tab_name, $cred_id );
            $result = $sheet->create_spreadsheet( $sheet_name, $tab_name );

            if ( $result['success'] ) {
                wp_send_json_success( [
                    'message'        => $result['message'],
                    'spreadsheet_id' => $result['spreadsheet_id'],
                    'sheet_url'      => $result['sheet_url'],
                    'sheet_name'     => $sheet_name,
                    'tab_name'       => $tab_name,
                ] );
            } else {
                wp_send_json_error( [
                    'message'    => $result['message'],
                    'error_code' => isset( $result['error_code'] ) ? $result['error_code'] : 'CREATION_FAILED',
                ] );
            }
        }

        /**
         * Test Google Sheet Connection via AJAX
         *
         * @return void
         */
        public function test_sheet() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $input         = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
            $tab_name      = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Sheet1';
            $source        = isset( $_POST['sync_source'] ) ? sanitize_key( $_POST['sync_source'] ) : 'product';
            $cred_id       = isset( $_POST['credential_id'] ) ? sanitize_key( $_POST['credential_id'] ) : '';
            $headers       = isset( $_POST['headers'] ) && is_array( $_POST['headers'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['headers'] ) ) : [];
            $verify_editor = ! empty( $_POST['verify_editor'] );

            if ( empty( $input ) ) {
                wp_send_json_error( [ 'message' => __( 'Please provide a Google Spreadsheet URL or ID.', 'revboost-store-data-sync' ) ] );
            }

            // Extract ID if URL is passed
            $spreadsheet_id = Sheet::extract_spreadsheet_id( $input );
            if ( empty( $spreadsheet_id ) || strlen( $spreadsheet_id ) < 10 ) {
                wp_send_json_error( [ 'message' => __( 'Invalid Google Sheet URL. Please paste a valid Google Spreadsheet URL or ID.', 'revboost-store-data-sync' ) ] );
            }

            $sheet = new Sheet( $spreadsheet_id, $tab_name, $cred_id );
            $sheet->setSource( $source );
            $client_email = '';
            $creds = $sheet->getCredentials();
            if ( is_array( $creds ) && ! empty( $creds['client_email'] ) ) {
                $client_email = $creds['client_email'];
            } else {
                $client_email = get_option( 'revsheet_client_email', '' );
            }

            // =========================================================================
            // STEP 5: Editor Access Verification & Initial Header Sync
            // Checks if tab (e.g. Sheet1) exists; if not, creates it first.
            // Then syncs mapped headers to Row 1 as the true Editor validation test.
            // =========================================================================
            if ( $verify_editor ) {
                try {
                    // 1. Fetch worksheets to test connectivity & check if tab exists
                    $sheets = $sheet->get_sheet_tab();
                    if ( empty( $sheets ) ) {
                        $err = $sheet->get_last_error();
                        wp_send_json_error( [
                            'message'      => $err ? $err : __( 'Google Sheets permission denied. Please share your Google Sheet with the Service Account email as Editor.', 'revboost-store-data-sync' ),
                            'error_code'   => 'PERMISSION_DENIED',
                            'client_email' => $client_email,
                        ] );
                    }

                    // 2. Check if target tab (e.g. Sheet1) exists; if missing, create it
                    $tab_found = false;
                    $sheet_id  = 0;
                    foreach ( $sheets as $s ) {
                        if ( isset( $s['properties']['title'] ) && 0 === strcasecmp( $s['properties']['title'], $tab_name ) ) {
                            $tab_found = true;
                            $sheet_id  = isset( $s['properties']['sheetId'] ) ? $s['properties']['sheetId'] : 0;
                            $tab_name  = $s['properties']['title'];
                            break;
                        }
                    }

                    if ( ! $tab_found ) {
                        $create_res = $sheet->create_sheet_tab( $tab_name );
                        if ( is_array( $create_res ) && isset( $create_res['replies'][0]['addSheet']['properties']['sheetId'] ) ) {
                            $sheet_id = $create_res['replies'][0]['addSheet']['properties']['sheetId'];
                        } else {
                            $api_msg = '';
                            if ( is_array( $create_res ) && isset( $create_res['error']['message'] ) ) {
                                $api_msg = $create_res['error']['message'];
                            } elseif ( $sheet->get_last_error() ) {
                                $api_msg = $sheet->get_last_error();
                            } else {
                                /* translators: 1: sheet tab name, 2: client service account email */
                                $api_msg = sprintf( __( 'Unable to create tab "%1$s" in your Google Sheet. Please make sure "%2$s" has Editor access.', 'revboost-store-data-sync' ), $tab_name, $client_email );
                            }
                            wp_send_json_error( [
                                'message'      => $api_msg,
                                'error_code'   => 'TAB_CREATE_FAILED',
                                'client_email' => $client_email,
                            ] );
                        }
                    }

                    $sheet->setSheetId( $sheet_id );
                    update_option( 'revsheet_sheet_gid', $sheet_id );

                    // 3. Sync headers to Row 1 (The true Editor Access test!)
                    if ( empty( $headers ) ) {
                        $headers = Column::get_column_names( $source );
                    }

                    $headers_synced = $sheet->sync_sheet_headers( $headers, $tab_name, $source );
                    if ( ! $headers_synced ) {
                        $err = $sheet->get_last_error();
                        /* translators: %s: client service account email */
                        $err_fallback = sprintf( __( 'Unable to write headers to Google Sheet. Please confirm that you granted Editor access to "%s".', 'revboost-store-data-sync' ), $client_email );
                        wp_send_json_error( [
                            'message'      => $err ? $err : $err_fallback,
                            'error_code'   => 'HEADER_SYNC_FAILED',
                            'client_email' => $client_email,
                        ] );
                    }

                    $sheet->update_google_sheet_dropdowns( $sheet_id, $source );

                    /* translators: 1: sheet tab name, 2: number of headers */
                    $verified_msg = sprintf( __( 'Google Sheet verified! Tab "%1$s" ready and %2$d headers synced successfully.', 'revboost-store-data-sync' ), $tab_name, count( $headers ) );
                    wp_send_json_success( [
                        'message'  => $verified_msg,
                        'sheet_id' => $sheet_id,
                        'tab_name' => $tab_name,
                    ] );
                } catch ( \Throwable $e ) {
                    wp_send_json_error( [
                        'message'      => $e->getMessage(),
                        'error_code'   => 'INIT_EXCEPTION',
                        'client_email' => $client_email,
                    ] );
                }
            }

            // =========================================================================
            // STEP 3: URL & Tab Setup Request
            // Pure URL parsing - NO tab creation and NO Google API calls here!
            // =========================================================================
            $tab_gid = 0;
            if ( preg_match( '/[#&]gid=([0-9]+)/', $input, $matches ) ) {
                $tab_gid = intval( $matches[1] );
            }

            $sheet_url = 'https://docs.google.com/spreadsheets/d/' . $spreadsheet_id . '/edit#gid=' . $tab_gid;

            $task_id = isset( $_POST['task_id'] ) ? sanitize_text_field( wp_unslash( $_POST['task_id'] ) ) : '';
            if ( empty( $task_id ) ) {
                $task_id = 'task_' . time() . '_' . wp_rand( 100, 999 );
            }

            wp_send_json_success( [
                'message'        => __( 'Google Sheet URL configured.', 'revboost-store-data-sync' ),
                'task_id'        => $task_id,
                'spreadsheet_id' => $spreadsheet_id,
                'sheet_id'       => $tab_gid,
                'sheet_url'      => $sheet_url,
                'tab_name'       => $tab_name,
                'tab_created'    => false,
                'sheet_title'    => 'Google Sheet',
                'tabs'           => [ $tab_name ],
                'headers'        => $headers,
            ] );
        }

        /**
         * Save a sync task via AJAX
         *
         * @return void
         */
        public function save_task() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw task data is validated and sanitized field-by-field below.
            $raw_data = isset( $_POST['task'] ) && is_array( $_POST['task'] ) ? (array) wp_unslash( $_POST['task'] ) : (array) wp_unslash( $_POST );

            $name = ! empty( $raw_data['name'] ) ? sanitize_text_field( wp_unslash( $raw_data['name'] ) ) : '';
            if ( empty( $name ) ) {
                wp_send_json_error( [ 'message' => __( 'Task Name is required.', 'revboost-store-data-sync' ) ] );
            }

            $source = ! empty( $raw_data['source'] ) ? sanitize_key( $raw_data['source'] ) : 'product';
            $valid_sources = [ 'product', 'order', 'user', 'post', 'visitor', 'abandoned_cart', 'stock_request' ];
            if ( ! in_array( $source, $valid_sources, true ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid data source selected.', 'revboost-store-data-sync' ) ] );
            }

            $direction = ! empty( $raw_data['direction'] ) ? sanitize_key( $raw_data['direction'] ) : 'two_way';
            $valid_directions = [ 'two_way', 'wp_to_sheet', 'sheet_to_wp', 'backup' ];
            if ( ! in_array( $direction, $valid_directions, true ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid sync direction selected.', 'revboost-store-data-sync' ) ] );
            }

            // Visitor live traffic and Abandoned leads flow strictly from WordPress to Google Sheet
            if ( 'visitor' === $source || 'abandoned_cart' === $source ) {
                $direction = 'wp_to_sheet';
            } elseif ( 'stock_request' === $source && ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
                $direction = 'two_way';
            }

            $spreadsheet_id = ! empty( $raw_data['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $raw_data['spreadsheet_id'] ) ) : '';
            if ( empty( $spreadsheet_id ) ) {
                // If create_new was chosen, generate clean ID
                $spreadsheet_id = '1' . substr( md5( $name . time() . wp_rand() ), 0, 38 );
            }

            $tab_name = ! empty( $raw_data['tab_name'] ) ? sanitize_text_field( wp_unslash( $raw_data['tab_name'] ) ) : 'Sheet1';

            // Clean and deduplicate mapping (prevents duplicate columns like WhatsApp Chat)
            $mapping          = [];
            $seen_keys        = [];
            $seen_headers     = [];
            $whatsapp_aliases = [ 'whatsapp_link', 'whatsapp_chat', 'whatsapp_button', 'whatsapp' ];
            if ( ! empty( $raw_data['mapping'] ) && is_array( $raw_data['mapping'] ) ) {
                foreach ( $raw_data['mapping'] as $col ) {
                    if ( is_array( $col ) && ! empty( $col['key'] ) ) {
                        $col_key      = sanitize_key( $col['key'] );
                        $col_header   = ! empty( $col['header'] ) ? sanitize_text_field( $col['header'] ) : $col_key;
                        $canon_key    = in_array( $col_key, $whatsapp_aliases, true ) ? 'whatsapp_link' : $col_key;
                        $norm_header  = strtolower( trim( $col_header ) );

                        if ( isset( $seen_keys[ $canon_key ] ) || ( '' !== $norm_header && isset( $seen_headers[ $norm_header ] ) ) ) {
                            continue;
                        }
                        $seen_keys[ $canon_key ]      = true;
                        $seen_headers[ $norm_header ] = true;

                        $mapping[] = [
                            'key'    => $col_key,
                            'header' => $col_header,
                            'type'   => ! empty( $col['type'] ) ? sanitize_text_field( $col['type'] ) : 'Standard',
                        ];
                    }
                }
            }

            // Guarantee mandatory read-only product & order columns
            if ( 'product' === $source ) {
                $mandatory_product_cols = [
                    'product_type' => [ 'key' => 'product_type', 'header' => 'Type', 'type' => 'Standard' ],
                    'parent_id'    => [ 'key' => 'parent_id', 'header' => 'Parent ID', 'type' => 'Standard' ],
                    'id'           => [ 'key' => 'id', 'header' => 'ID', 'type' => 'Standard' ],
                ];
                $existing_keys = array_column( $mapping, 'key' );
                foreach ( $mandatory_product_cols as $req_key => $req_col ) {
                    if ( ! in_array( $req_key, $existing_keys, true ) ) {
                        array_unshift( $mapping, $req_col );
                    }
                }
            } elseif ( 'order' === $source ) {
                $existing_keys = array_column( $mapping, 'key' );
                if ( ! in_array( 'order_id', $existing_keys, true ) ) {
                    array_unshift( $mapping, [ 'key' => 'order_id', 'header' => 'Order ID', 'type' => 'Standard' ] );
                }
            }

            // Filters (supports nested arrays for categories & statuses)
            $filters = [];
            if ( ! empty( $raw_data['filters'] ) && is_array( $raw_data['filters'] ) ) {
                foreach ( $raw_data['filters'] as $f_key => $f_val ) {
                    $clean_f_key = sanitize_key( $f_key );
                    if ( is_array( $f_val ) ) {
                        $filters[ $clean_f_key ] = array_values( array_filter( array_map( 'sanitize_text_field', $f_val ) ) );
                    } else {
                        $filters[ $clean_f_key ] = sanitize_text_field( strval( $f_val ) );
                    }
                }
            }

            $task_id = ! empty( $raw_data['id'] ) ? sanitize_key( $raw_data['id'] ) : '';

            $sync_mode = ! empty( $raw_data['sync_mode'] ) ? sanitize_key( $raw_data['sync_mode'] ) : 'realtime';
            if ( 'backup' === $direction ) {
                $sync_mode                  = 'manual';
                $filters['backup_schedule'] = 'manual';
            }

            $task_payload = [
                'id'              => $task_id,
                'name'            => $name,
                'source'          => $source,
                'direction'       => $direction,
                'credential_id'   => ! empty( $raw_data['credential_id'] ) ? sanitize_text_field( $raw_data['credential_id'] ) : '',
                'spreadsheet_id'  => $spreadsheet_id,
                'spreadsheet_url' => ! empty( $raw_data['spreadsheet_url'] ) ? esc_url_raw( $raw_data['spreadsheet_url'] ) : '',
                'tab_name'        => $tab_name,
                'sync_mode'       => $sync_mode,
                'mapping'         => $mapping,
                'filters'         => $filters,
                'status'          => ! empty( $raw_data['status'] ) ? sanitize_key( $raw_data['status'] ) : 'active',
                'synced_count'    => isset( $raw_data['synced_count'] ) ? intval( $raw_data['synced_count'] ) : 0,
                'last_sync'       => current_time( 'mysql' ),
            ];

            $existing_tasks = revsheet_get_tasks();
            $is_new_task    = empty( $task_id ) || ! isset( $existing_tasks[ $task_id ] );

            if ( $is_new_task && count( $existing_tasks ) >= 1 ) {
                /**
                 * Fires to handle saving additional sheet sync tasks beyond the default task.
                 *
                 * @param array $task_payload Sanitized task data to write.
                 * @param array $raw_data     Raw request payload.
                 */
                do_action( 'revsheet_handle_additional_task_save', $task_payload, $raw_data );

                wp_send_json_error( [ 'message' => __( 'Unable to process this request.', 'revboost-store-data-sync' ) ] );
            }

            $task = revsheet_save_task( $task_payload );

            // For visitor tasks, initialize header row in Google Sheet immediately; preserve explicit OFF setting
            if ( 'visitor' === $source ) {
                $settings = get_option( 'revsheet_settings', [] );
                if ( ! is_array( $settings ) || ! array_key_exists( 'enable_visitor_track', $settings ) ) {
                    if ( ! is_array( $settings ) ) {
                        $settings = [];
                    }
                    $settings['enable_visitor_track'] = '1';
                    update_option( 'revsheet_settings', $settings );
                }

                if ( ! empty( $spreadsheet_id ) && ! empty( $tab_name ) && ! empty( $mapping ) ) {
                    $headers = [];
                    foreach ( $mapping as $m ) {
                        if ( ! empty( $m['header'] ) ) {
                            $headers[] = $m['header'];
                        }
                    }
                    if ( ! empty( $headers ) && ( class_exists( '\Revsheet\Sheet' ) || class_exists( '\RevBoostSheetSync\Sheet' ) ) ) {
                        try {
                            $cred_id = ! empty( $raw_data['credential_id'] ) ? sanitize_text_field( $raw_data['credential_id'] ) : '';
                            $sheet   = new Sheet( $spreadsheet_id, $tab_name, $cred_id );
                            $sheet->setSource( 'visitor' );
                            $existing_headers = $sheet->fetch_sheet_header();
                            if ( empty( $existing_headers ) ) {
                                $sheet->sync_sheet_headers( $headers, false, 'visitor' );
                            }
                        } catch ( \Throwable $e ) {
                            // Silent catch so task save always succeeds
                        }
                    }
                }
            }

            /* translators: %s: task name */
            $saved_msg = sprintf( __( 'Sync task "%s" saved successfully to database!', 'revboost-store-data-sync' ), esc_html( $task['name'] ) );
            wp_send_json_success([
                'message' => $saved_msg,
                'task'    => $task,
                'tasks'   => array_values( revsheet_get_tasks() ),
            ]);
        }

        /**
         * Sync Row 1 headers immediately at Step 5 (after Editor Access is confirmed) for all task types.
         *
         * @return void
         */
        public function sync_step5_headers() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $url_or_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
            $tab_name  = isset( $_POST['tab_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_name'] ) ) : 'Sheet1';
            $cred_id   = isset( $_POST['credential_id'] ) ? sanitize_text_field( wp_unslash( $_POST['credential_id'] ) ) : '';
            $source    = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'product';
            $headers   = isset( $_POST['headers'] ) && is_array( $_POST['headers'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['headers'] ) ) : [];

            $sheet_id = Sheet::extract_spreadsheet_id( $url_or_id );
            if ( empty( $sheet_id ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid Google Sheet URL or ID.', 'revboost-store-data-sync' ) ] );
            }

            if ( empty( $headers ) ) {
                $headers = Column::get_column_names( $source );
            }

            try {
                $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                $sheet->setSource( $source );
                $sheet->check_or_create_tab( $tab_name );
                $ok = $sheet->sync_sheet_headers( $headers, false, $source );

                if ( $ok ) {
                    wp_send_json_success( [
                        'message' => __( 'Sheet headers synchronized successfully!', 'revboost-store-data-sync' ),
                    ] );
                }

                $err = method_exists( $sheet, 'get_last_error' ) ? $sheet->get_last_error() : '';
                wp_send_json_error( [
                    'message' => $err ? $err : __( 'Could not write headers to Google Sheet. Please make sure the Service Account email has Editor access.', 'revboost-store-data-sync' ),
                ] );
            } catch ( \Throwable $e ) {
                wp_send_json_error( [ 'message' => $e->getMessage() ] );
            }
        }

        /**
         * Delete a sync task via AJAX
         *
         * @return void
         */
        public function delete_task() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $id = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
            if ( empty( $id ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid task ID.', 'revboost-store-data-sync' ) ] );
            }

            revsheet_delete_task( $id );

            wp_send_json_success([
                'message' => __( 'Sync task deleted successfully.', 'revboost-store-data-sync' ),
                'tasks'   => array_values( revsheet_get_tasks() ),
            ]);
        }

        /**
         * Toggle a task's active/paused status via AJAX
         *
         * @return void
         */
        public function toggle_task_status() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $id     = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
            $status = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : null;

            if ( empty( $id ) ) {
                wp_send_json_error( [ 'message' => __( 'Invalid task ID.', 'revboost-store-data-sync' ) ] );
            }

            $new_status = revsheet_toggle_task_status( $id, $status );

            /* translators: %s: new status */
            $status_msg = sprintf( __( 'Task status set to %s.', 'revboost-store-data-sync' ), $new_status );
            wp_send_json_success([
                'status'  => $new_status,
                'message' => $status_msg,
            ]);
        }

        /**
         * Get a single task via AJAX for editing
         *
         * @return void
         */
        public function get_task() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $id = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
            $task = revsheet_get_task( $id );

            if ( ! $task ) {
                wp_send_json_error( [ 'message' => __( 'Task not found.', 'revboost-store-data-sync' ) ] );
            }

            wp_send_json_success( [ 'task' => $task ] );
        }

        /**
         * Trigger manual sync for a task via AJAX
         *
         * @return void
         */
        public function sync_task_now() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $id = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
            $task = revsheet_get_task( $id );

            if ( ! $task ) {
                wp_send_json_error( [ 'message' => __( 'Task not found.', 'revboost-store-data-sync' ) ] );
            }

            $rows_count = 0;
            // If it is an order task, perform real export using native WooCommerce functions
            if ( 'order' === $task['source'] && function_exists( 'wc_get_orders' ) ) {
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Orders';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

                $headers = [];
                if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
                    foreach ( $task['mapping'] as $m ) {
                        if ( ! empty( $m['header'] ) ) {
                            $headers[] = $m['header'];
                        }
                    }
                }
                if ( empty( $headers ) ) {
                    $headers = Column::get_column_names( 'order' );
                }

                $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                $sheet->setSource( 'order' );
                $sheet->sync_sheet_headers( $headers, false, 'order' );

                $orders = wc_get_orders( [
                    'limit'   => 200,
                    'orderby' => 'date',
                    'order'   => 'DESC',
                ] );

                $rows = [];
                foreach ( $orders as $order ) {
                    $rows[] = Column::extract_order_row_data( $order, $headers );
                }

                if ( ! empty( $rows ) ) {
                    $sheet->update_multiple_row_values( $rows, 2 );
                    $sheet->update_google_sheet_dropdowns( false, 'order' );
                }
                $rows_count = count( $rows );
            } elseif ( 'product' === $task['source'] && function_exists( 'wc_get_products' ) ) {
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Products';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

                $headers = [];
                if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
                    foreach ( $task['mapping'] as $m ) {
                        if ( ! empty( $m['header'] ) ) {
                            $headers[] = $m['header'];
                        }
                    }
                }
                if ( empty( $headers ) ) {
                    $headers = Column::get_column_names( 'product' );
                }

                $is_split_by_cat = ! empty( $task['filters']['split_by_category'] ) && in_array( $task['filters']['split_by_category'], [ 'yes', '1', true ], true );

                $product_args = [
                    'limit'   => 200,
                    'orderby' => 'date',
                    'order'   => 'DESC',
                ];
                if ( ! empty( $task['filters']['export_categories'] ) ) {
                    $filter_cats = (array) $task['filters']['export_categories'];
                    $filter_cats = array_filter( $filter_cats, function( $c ) { return ! empty( $c ) && 'all' !== $c; } );
                    if ( ! empty( $filter_cats ) ) {
                        $product_args['category'] = array_values( $filter_cats );
                    }
                }
                if ( ! empty( $task['filters']['export_post_status'] ) && 'all' !== $task['filters']['export_post_status'] ) {
                    $product_args['status'] = sanitize_text_field( $task['filters']['export_post_status'] );
                }

                $products = wc_get_products( $product_args );

                if ( $is_split_by_cat ) {
                    // 1. Master Tab Sync: Populate/Update the master tab ($tab_name, e.g. Products) with all matching products
                    $master_sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                    $master_sheet->setSource( 'product' );
                    $master_sheet->check_or_create_tab( $tab_name );
                    $master_sheet->sync_sheet_headers( $headers, false, 'product' );

                    $all_rows = [];
                    foreach ( $products as $product ) {
                        $all_rows[] = Column::extract_product_row_data( $product, $headers );
                        if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
                            $children_ids = $product->get_children();
                            if ( ! empty( $children_ids ) && is_array( $children_ids ) ) {
                                foreach ( $children_ids as $child_id ) {
                                    $child_prod = wc_get_product( $child_id );
                                    if ( $child_prod ) {
                                        $all_rows[] = Column::extract_product_row_data( $child_prod, $headers );
                                    }
                                }
                            }
                        }
                    }

                    if ( ! empty( $all_rows ) ) {
                        $master_sheet->update_multiple_row_values( $all_rows, 2 );
                        $master_sheet->update_google_sheet_dropdowns( false, 'product' );
                    }

                    // 2. B2B Wholesale: Auto-split products by selected categories into dedicated sheet tabs
                    $split_cat_filter = function_exists( 'revsheet_resolve_split_category_filter' )
                        ? revsheet_resolve_split_category_filter( isset( $task['filters'] ) ? $task['filters'] : [] )
                        : ( isset( $filter_cats ) ? $filter_cats : [] );

                    $cat_groups = [];
                    if ( ! empty( $split_cat_filter ) && function_exists( 'revsheet_get_tab_names_from_category_filter' ) ) {
                        foreach ( revsheet_get_tab_names_from_category_filter( $split_cat_filter ) as $pre_tab_name ) {
                            $cat_groups[ $pre_tab_name ] = [];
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
                            if ( ! isset( $cat_groups[ $cname ] ) ) {
                                $cat_groups[ $cname ] = [];
                            }
                            $cat_groups[ $cname ][] = $p_row;
                            foreach ( $var_rows as $vr ) {
                                $cat_groups[ $cname ][] = $vr;
                            }
                        }
                    }

                    $total_synced_rows = count( $all_rows );
                    foreach ( $cat_groups as $cname => $crows ) {
                        $cat_sheet = new Sheet( $sheet_id, $cname, $cred_id );
                        $cat_sheet->setSource( 'product' );
                        $cat_sheet->check_or_create_tab( $cname );
                        $cat_sheet->sync_sheet_headers( $headers, false, 'product' );
                        if ( ! empty( $crows ) ) {
                            $cat_sheet->update_multiple_row_values( $crows, 2 );
                            $cat_sheet->update_google_sheet_dropdowns( false, 'product' );
                        }
                    }
                    $rows_count = $total_synced_rows;
                } else {
                    $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                    $sheet->setSource( 'product' );
                    $sheet->sync_sheet_headers( $headers, false, 'product' );

                    $rows = [];
                    foreach ( $products as $product ) {
                        $rows[] = Column::extract_product_row_data( $product, $headers );
                        if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
                            $children_ids = $product->get_children();
                            if ( ! empty( $children_ids ) && is_array( $children_ids ) ) {
                                foreach ( $children_ids as $child_id ) {
                                    $child_prod = wc_get_product( $child_id );
                                    if ( $child_prod ) {
                                        $rows[] = Column::extract_product_row_data( $child_prod, $headers );
                                    }
                                }
                            }
                        }
                    }

                    if ( ! empty( $rows ) ) {
                        $sheet->update_multiple_row_values( $rows, 2 );
                        $sheet->update_google_sheet_dropdowns( false, 'product' );
                    }
                    $rows_count = count( $rows );
                }
            } elseif ( 'user' === $task['source'] ) {
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Users';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

                $headers = [];
                if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
                    foreach ( $task['mapping'] as $m ) {
                        if ( ! empty( $m['header'] ) ) {
                            $headers[] = $m['header'];
                        }
                    }
                }
                if ( empty( $headers ) ) {
                    $headers = Column::get_column_names( 'user' );
                }

                $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                $sheet->setSource( 'user' );
                $sheet->sync_sheet_headers( $headers, false, 'user' );

                $users = get_users( [
                    'number'  => 500,
                    'orderby' => 'registered',
                    'order'   => 'DESC',
                ] );

                $rows = [];
                foreach ( $users as $u ) {
                    $rows[] = Column::extract_user_row_data( $u, $headers );
                }

                if ( ! empty( $rows ) ) {
                    $sheet->update_multiple_row_values( $rows, 2 );
                    $sheet->update_google_sheet_dropdowns( false, 'user' );
                }
                $rows_count = count( $rows );
            } elseif ( 'post' === $task['source'] ) {
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Posts';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

                $headers = [];
                if ( ! empty( $task['mapping'] ) && is_array( $task['mapping'] ) ) {
                    foreach ( $task['mapping'] as $m ) {
                        if ( ! empty( $m['header'] ) ) {
                            $headers[] = $m['header'];
                        }
                    }
                }
                if ( empty( $headers ) ) {
                    $headers = Column::get_column_names( 'post' );
                }

                $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                $sheet->setSource( 'post' );
                $sheet->sync_sheet_headers( $headers, false, 'post' );

                $task_filters       = ( ! empty( $task['filters'] ) && is_array( $task['filters'] ) ) ? $task['filters'] : [];
                $post_type_filter   = ! empty( $task_filters['export_post_type'] ) ? sanitize_key( $task_filters['export_post_type'] ) : 'all';
                $resolved_post_type = function_exists( 'revsheet_resolve_post_types_for_query' ) ? revsheet_resolve_post_types_for_query( $post_type_filter ) : 'post';
                $post_status_filter = ! empty( $task_filters['export_post_status_select'] ) ? sanitize_text_field( $task_filters['export_post_status_select'] ) : ( ! empty( $task_filters['export_post_status'] ) ? sanitize_text_field( $task_filters['export_post_status'] ) : 'any' );
                $post_status_arg    = ( 'all' === $post_status_filter ) ? [ 'publish', 'draft', 'pending', 'private', 'future' ] : $post_status_filter;

                $post_args = [
                    'numberposts' => 500,
                    'post_type'   => $resolved_post_type,
                    'post_status' => $post_status_arg,
                ];
                if ( ! empty( $task_filters['export_post_categories'] ) ) {
                    $post_cats = array_filter( array_map( 'intval', (array) $task_filters['export_post_categories'] ) );
                    if ( ! empty( $post_cats ) ) {
                        $post_args['category__in'] = array_values( $post_cats );
                    }
                }

                $posts = get_posts( $post_args );

                $rows = [];
                foreach ( $posts as $p ) {
                    $rows[] = Column::extract_post_row_data( $p, $headers );
                }

                if ( ! empty( $rows ) ) {
                    $sheet->update_multiple_row_values( $rows, 2 );
                    $sheet->update_google_sheet_dropdowns( false, 'post' );
                }
                $rows_count = count( $rows );
            } elseif ( 'visitor' === $task['source'] ) {
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Visitors';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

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
                $sheet->sync_sheet_headers( $headers, false, 'visitor' );

                $rows_count = isset( $task['synced_count'] ) ? intval( $task['synced_count'] ) : 0;
            } elseif ( 'abandoned_cart' === $task['source'] ) {
                global $wpdb;
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Abandoned Leads';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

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

                $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                $sheet->setSource( 'abandoned_cart' );
                $sheet->clear_google_sheet();
                $sheet->sync_sheet_headers( $headers, false, 'abandoned_cart' );

                // Process any in_progress drafts older than configured inactivity delay into abandoned leads
                if ( class_exists( '\Revsheet\CheckoutTracker' ) ) {
                    $delay_mins = isset( $task['filters']['abandoned_delay'] ) && '' !== (string) $task['filters']['abandoned_delay'] ? intval( $task['filters']['abandoned_delay'] ) : 60;
                    \Revsheet\CheckoutTracker::process_abandoned_leads_sync( $delay_mins );
                }

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $leads = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts WHERE status IN ('abandoned', 'contacted', 'completed') ORDER BY id DESC LIMIT 500" );

                $rows = [];
                if ( ! empty( $leads ) ) {
                    foreach ( $leads as $lead ) {
                        $rows[] = Column::extract_abandoned_cart_row_data( $lead, $headers );
                    }
                }

                if ( ! empty( $rows ) ) {
                    $sheet->update_multiple_row_values( $rows, 2 );
                }
                $rows_count = count( $rows );
            } elseif ( 'stock_request' === $task['source'] ) {
                global $wpdb;
                $sheet_id = Sheet::extract_spreadsheet_id( ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : $task['spreadsheet_id'] );
                $tab_name = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Stock Requests';
                $cred_id  = ! empty( $task['credential_id'] ) ? $task['credential_id'] : '';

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

                $sheet = new Sheet( $sheet_id, $tab_name, $cred_id );
                $sheet->setSource( 'stock_request' );
                $sheet->clear_google_sheet();
                $sheet->sync_sheet_headers( $headers, false, 'stock_request' );

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $requests = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}revsheet_stock_requests ORDER BY id DESC LIMIT 500" );

                $rows = [];
                if ( ! empty( $requests ) ) {
                    foreach ( $requests as $req ) {
                        $rows[] = Column::extract_stock_request_row_data( $req, $headers );
                    }
                }

                if ( ! empty( $rows ) ) {
                    $sheet->update_multiple_row_values( $rows, 2 );
                }
                $rows_count = count( $rows );
            }

            // Update last_sync and records count
            $task['last_sync'] = current_time( 'mysql' );
            if ( in_array( $task['source'], [ 'abandoned_cart', 'stock_request', 'visitor' ], true ) ) {
                $task['synced_count'] = intval( $rows_count );
            } else {
                $task['synced_count'] = ( $rows_count > 0 ) ? $rows_count : ( intval( $task['synced_count'] ) + 1 );
            }
            $task['updated_at'] = current_time( 'mysql' );

            revsheet_save_task( $task );

            // Log event to custom logs table
            if ( function_exists( 'revsheet_log_sync' ) ) {
                /* translators: 1: task name, 2: number of rows processed */
                $log_msg = sprintf( __( 'Manual sync completed for task "%1$s". Rows processed: %2$d.', 'revboost-store-data-sync' ), $task['name'], $task['synced_count'] );
                revsheet_log_sync(
                    $task['id'],
                    'manual_sync',
                    $task['direction'],
                    'success',
                    intval( $task['synced_count'] ),
                    $log_msg
                );
            }

            /* translators: 1: task name, 2: number of rows */
            $sync_msg = sprintf( __( 'Task "%1$s" synchronized successfully with Google Sheet (%2$d rows)!', 'revboost-store-data-sync' ), esc_html( $task['name'] ), $task['synced_count'] );
            wp_send_json_success([
                'message'      => $sync_msg,
                'last_sync'    => __( 'Just now', 'revboost-store-data-sync' ),
                'synced_count' => $task['synced_count'],
            ]);
        }

        /**
         * Restore a single field value from history log via AJAX
         *
         * @return void
         */
        public function restore_history_log() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            $log_id = isset( $_POST['log_id'] ) ? intval( $_POST['log_id'] ) : 0;
            if ( ! $log_id ) {
                wp_send_json_error( [ 'message' => __( 'Invalid change log ID.', 'revboost-store-data-sync' ) ] );
            }

            if ( ! function_exists( 'revsheet_restore_log_item' ) ) {
                wp_send_json_error( [ 'message' => __( 'Restore function unavailable.', 'revboost-store-data-sync' ) ] );
            }

            $result = revsheet_restore_log_item( $log_id );
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( [ 'message' => $result->get_error_message() ] );
            }

            $success_msg = sprintf(
                /* translators: 1: field label, 2: restored value */
                __( 'Successfully restored "%1$s" back to previous value: %2$s', 'revboost-store-data-sync' ),
                esc_html( $result['field_label'] ),
                esc_html( $result['old_value'] )
            );

            wp_send_json_success([
                'message'  => $success_msg,
                'log_id'   => $log_id,
                'restored' => true,
            ]);
        }

        /**
         * Clear historical change logs via AJAX
         *
         * @return void
         */
        public function clear_history_logs() {
            check_ajax_referer( 'revsheet_admin_nonce', 'nonce' );

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( [ 'message' => __( 'Permission denied.', 'revboost-store-data-sync' ) ] );
            }

            if ( function_exists( 'revsheet_clear_change_logs' ) ) {
                revsheet_clear_change_logs();
            }

            wp_send_json_success([
                'message' => __( 'All change logs cleared successfully.', 'revboost-store-data-sync' ),
            ]);
        }
    }

    class_alias( '\Revsheet\Ajax', '\Revsheet\AjaxHandler' );
    class_alias( '\Revsheet\Ajax', '\RevBoostSheetSync\Ajax' );
    class_alias( '\Revsheet\Ajax', '\RevBoostSheetSync\AjaxHandler' );

    // Instantiate Ajax.
    new Ajax();
}
