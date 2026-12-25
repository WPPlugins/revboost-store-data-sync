<?php
/**
 * Helper functions for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Returns default settings for the plugin
 *
 * @return array
 */
function revsheet_get_defaults() {
    return [
        'google_service_account' => '',
        'spreadsheet_id'         => '',
        'sync_frequency'         => 'instant',
        'enable_product_sync'    => '1',
        'enable_order_sync'      => '1',
        'enable_post_sync'           => '1',
        'enable_user_sync'           => '1',
        'enable_visitor_track'       => '1',
        'enable_abandoned_cart_sync' => '1',
        'enable_stock_request_sync'    => '1',
        'default_whatsapp_country'     => 'US',
        'stock_alert_title'            => 'Out of Stock? Get notified on WhatsApp when back in stock!',
        'stock_alert_subtitle'         => 'Enter your WhatsApp number below. We will send you a direct message as soon as this product is back in stock.',
        'stock_alert_placeholder'      => 'WhatsApp number (e.g. 5551234567)...',
        'stock_alert_button_text'      => 'Notify Me on WhatsApp',
        'stock_alert_invalid_phone_msg'=> 'Please enter a valid phone / WhatsApp number.',
        'stock_alert_success_msg'      => 'Thank you! We will message you on WhatsApp as soon as this product is back in stock.',
        'stock_alert_duplicate_msg'    => 'You have already requested a stock alert for this product. We will message you on WhatsApp as soon as it is back in stock!',
        'stock_alert_error_msg'        => 'Something went wrong. Please try again.',
        'stock_alert_server_error_msg' => 'Server error. Please try again in a moment.',
        'backup_retention_days'        => '30',
        'batch_size'             => '100',
        'api_timeout'            => '30',
    ];
}

/**
 * Get setting value with fallback to default
 *
 * @param string $key Setting key.
 * @param mixed  $default Optional default fallback.
 * @return mixed
 */
function revsheet_get_setting( $key, $default = null ) {
    $settings = get_option( 'revsheet_settings', revsheet_get_defaults() );
    if ( isset( $settings[ $key ] ) ) {
        return $settings[ $key ];
    }
    return $default;
}

/**
 * Render template file
 *
 * @param string $template_name Relative template file path.
 * @param array  $args          Data arguments to extract.
 */
function revsheet_get_template( $template_name, $args = [] ) {
    if ( ! empty( $args ) && is_array( $args ) ) {
        extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
    }

    $file = REVSHEET_TEMPLATES . $template_name;

    if ( file_exists( $file ) ) {
        include $file;
    }
}

/**
 * Check if WooCommerce is active
 *
 * @return bool
 */
function revsheet_is_woocommerce_active() {
    return class_exists( 'WooCommerce' );
}

/**
 * Get all stored Google Service Account credentials from database
 *
 * @return array
 */
function revsheet_get_credentials() {
    $credentials = get_option( 'revsheet_google_credentials', [] );
    if ( empty( $credentials ) || ! is_array( $credentials ) ) {
        return [];
    }

    // Never allow default dummy or legacy test credentials to persist
    $modified = false;
    foreach ( $credentials as $id => $cred ) {
        if ( 'cred_primary_1' === $id 
            || ( isset( $cred['client_email'] ) && 'revsheet-sync-service@revboost-store-data-sync.iam.gserviceaccount.com' === $cred['client_email'] )
            || ( isset( $cred['name'] ) && false !== stripos( $cred['name'], 'Store Main' ) )
        ) {
            unset( $credentials[ $id ] );
            $modified = true;
        }
    }

    if ( $modified ) {
        update_option( 'revsheet_google_credentials', $credentials );
    }

    if ( empty( $credentials ) ) {
        return [];
    }

    // Auto-deduplicate by client_email to guarantee no duplicates exist in database
    $unique = [];
    $has_duplicates = false;
    foreach ( $credentials as $id => $cred ) {
        if ( ! is_array( $cred ) || empty( $cred['client_email'] ) ) {
            continue;
        }
        $email_key = strtolower( trim( $cred['client_email'] ) );
        if ( isset( $unique[ $email_key ] ) ) {
            // Duplicate found! Keep the latest one
            $has_duplicates = true;
            $existing_item = $unique[ $email_key ];
            $existing_time = isset( $existing_item['created_at'] ) ? strtotime( $existing_item['created_at'] ) : 0;
            $current_time_val = isset( $cred['created_at'] ) ? strtotime( $cred['created_at'] ) : 0;
            if ( $current_time_val >= $existing_time ) {
                $unique[ $email_key ] = $cred;
            }
        } else {
            $unique[ $email_key ] = $cred;
        }
    }

    if ( $has_duplicates ) {
        $clean_credentials = [];
        foreach ( $unique as $cred ) {
            $clean_credentials[ $cred['id'] ] = $cred;
        }
        update_option( 'revsheet_google_credentials', $clean_credentials );
        return $clean_credentials;
    }

    return $credentials;
}

/**
 * Save or update a Google Service Account credential
 *
 * @param array $data Credential data.
 * @return array Saved credential.
 */
function revsheet_save_credential( $data ) {
    $credentials  = revsheet_get_credentials();
    $target_email = ! empty( $data['client_email'] ) ? sanitize_email( $data['client_email'] ) : '';
    $id           = ! empty( $data['id'] ) ? sanitize_key( $data['id'] ) : '';

    // If ID is not explicitly provided, search by client_email to prevent duplicate records
    if ( empty( $id ) && ! empty( $target_email ) ) {
        foreach ( $credentials as $existing_id => $existing_cred ) {
            if ( isset( $existing_cred['client_email'] ) && strtolower( trim( $existing_cred['client_email'] ) ) === strtolower( trim( $target_email ) ) ) {
                $id = $existing_id;
                break;
            }
        }
    }

    if ( empty( $id ) ) {
        $id = 'cred_' . time() . '_' . wp_rand( 100, 999 );
    }

    $existing_item = isset( $credentials[ $id ] ) ? $credentials[ $id ] : [];

    $credentials[ $id ] = [
        'id'           => $id,
        'name'         => ! empty( $data['name'] ) ? sanitize_text_field( $data['name'] ) : ( ! empty( $existing_item['name'] ) ? $existing_item['name'] : __( 'Service Account', 'revboost-store-data-sync' ) ),
        'client_email' => $target_email,
        'project_id'   => ! empty( $data['project_id'] ) ? sanitize_text_field( $data['project_id'] ) : ( ! empty( $existing_item['project_id'] ) ? $existing_item['project_id'] : '' ),
        'private_key'  => ! empty( $data['private_key'] ) ? $data['private_key'] : ( ! empty( $existing_item['private_key'] ) ? $existing_item['private_key'] : '' ),
        'created_at'   => isset( $existing_item['created_at'] ) ? $existing_item['created_at'] : current_time( 'mysql' ),
        'updated_at'   => current_time( 'mysql' ),
    ];

    update_option( 'revsheet_google_credentials', $credentials );
    return $credentials[ $id ];
}

/**
 * Delete a credential by ID
 *
 * @param string $id Credential ID.
 * @return bool
 */
function revsheet_delete_credential( $id ) {
    $credentials = revsheet_get_credentials();
    if ( isset( $credentials[ $id ] ) ) {
        unset( $credentials[ $id ] );
        update_option( 'revsheet_google_credentials', $credentials );
        return true;
    }
    return false;
}

/**
 * Get a specific credential by ID
 *
 * @param string $id Credential ID.
 * @return array|null
 */
function revsheet_get_credential( $id ) {
    $credentials = revsheet_get_credentials();
    return isset( $credentials[ $id ] ) ? $credentials[ $id ] : null;
}

/**
 * Create custom database tables for RevBoost Store Data Sync
 *
 * @return void
 */
function revsheet_create_database_tables() {
    global $wpdb;

    $table_tasks          = $wpdb->prefix . 'revsheet_tasks';
    $table_logs           = $wpdb->prefix . 'revsheet_logs';
    $table_change_logs    = $wpdb->prefix . 'revsheet_change_logs';
    $table_abandoned      = $wpdb->prefix . 'revsheet_abandoned_checkouts';
    $table_stock_requests = $wpdb->prefix . 'revsheet_stock_requests';
    $charset_collate      = $wpdb->get_charset_collate();

    if ( ! function_exists( 'dbDelta' ) ) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    }

    $sql_tasks = "CREATE TABLE {$table_tasks} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        task_uid varchar(64) NOT NULL,
        name varchar(255) NOT NULL,
        source varchar(50) NOT NULL DEFAULT 'product',
        direction varchar(50) NOT NULL DEFAULT 'two_way',
        credential_id varchar(100) DEFAULT '',
        spreadsheet_id varchar(150) NOT NULL DEFAULT '',
        spreadsheet_url text,
        tab_name varchar(100) NOT NULL DEFAULT 'Sheet1',
        sync_mode varchar(50) NOT NULL DEFAULT 'realtime',
        mapping longtext,
        filters longtext,
        status varchar(20) NOT NULL DEFAULT 'active',
        synced_count bigint(20) unsigned NOT NULL DEFAULT 0,
        last_sync datetime DEFAULT NULL,
        fields_count int(11) NOT NULL DEFAULT 0,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY task_uid (task_uid),
        KEY source (source),
        KEY direction (direction),
        KEY status (status)
    ) {$charset_collate};";

    $sql_logs = "CREATE TABLE {$table_logs} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        task_id varchar(64) NOT NULL,
        event varchar(50) NOT NULL DEFAULT 'sync',
        direction varchar(50) NOT NULL DEFAULT 'two_way',
        status varchar(20) NOT NULL DEFAULT 'success',
        rows_processed int(11) NOT NULL DEFAULT 0,
        details text,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY task_id (task_id),
        KEY created_at (created_at)
    ) {$charset_collate};";

    $sql_change_logs = "CREATE TABLE {$table_change_logs} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        item_id bigint(20) unsigned NOT NULL,
        item_title varchar(255) NOT NULL DEFAULT '',
        item_type varchar(50) NOT NULL DEFAULT 'product',
        field_name varchar(100) NOT NULL DEFAULT '',
        field_label varchar(100) NOT NULL DEFAULT '',
        old_value longtext,
        new_value longtext,
        source varchar(100) NOT NULL DEFAULT 'Google Sheet',
        status varchar(50) NOT NULL DEFAULT 'updated',
        restored tinyint(1) NOT NULL DEFAULT 0,
        restored_at datetime DEFAULT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY item_id (item_id),
        KEY item_type (item_type),
        KEY restored (restored),
        KEY created_at (created_at)
    ) {$charset_collate};";

    $sql_abandoned = "CREATE TABLE {$table_abandoned} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        session_id varchar(64) NOT NULL,
        customer_name varchar(255) NOT NULL DEFAULT '',
        phone varchar(50) NOT NULL DEFAULT '',
        email varchar(100) NOT NULL DEFAULT '',
        city varchar(100) NOT NULL DEFAULT '',
        address text,
        cart_items text,
        cart_total varchar(50) NOT NULL DEFAULT '0.00',
        items_count int(11) NOT NULL DEFAULT 0,
        status varchar(30) NOT NULL DEFAULT 'in_progress',
        order_id bigint(20) unsigned NOT NULL DEFAULT 0,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY session_id (session_id),
        KEY phone (phone),
        KEY status (status),
        KEY created_at (created_at)
    ) {$charset_collate};";

    $sql_stock_requests = "CREATE TABLE {$table_stock_requests} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        product_id bigint(20) unsigned NOT NULL DEFAULT 0,
        variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
        product_title varchar(255) NOT NULL DEFAULT '',
        product_sku varchar(100) NOT NULL DEFAULT '',
        product_url text,
        phone varchar(50) NOT NULL DEFAULT '',
        status varchar(30) NOT NULL DEFAULT 'pending',
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY product_id (product_id),
        KEY variation_id (variation_id),
        KEY phone (phone),
        KEY status (status),
        KEY created_at (created_at)
    ) {$charset_collate};";

    dbDelta( $sql_tasks );
    dbDelta( $sql_logs );
    dbDelta( $sql_change_logs );
    dbDelta( $sql_abandoned );
    dbDelta( $sql_stock_requests );

    // Verify tables exist before setting installed status
    $tasks_exists     = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_tasks ) ) === $table_tasks;
    $logs_exists      = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_logs ) ) === $table_logs;
    $change_exists    = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_change_logs ) ) === $table_change_logs;
    $abandoned_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_abandoned ) ) === $table_abandoned;
    $stock_req_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_stock_requests ) ) === $table_stock_requests;

    if ( $tasks_exists && $logs_exists && $change_exists && $abandoned_exists && $stock_req_exists ) {
        update_option( 'revsheet_db_installed', '1.3.0' );
    }
}

function revsheet_maybe_create_tables() {
    global $wpdb;
    $table_change_logs    = $wpdb->prefix . 'revsheet_change_logs';
    $table_abandoned      = $wpdb->prefix . 'revsheet_abandoned_checkouts';
    $table_stock_requests = $wpdb->prefix . 'revsheet_stock_requests';
    $installed            = get_option( 'revsheet_db_installed' );

    if ( ! $installed || version_compare( (string) $installed, '1.3.0', '<' ) ) {
        revsheet_create_database_tables();
        return;
    }

    $change_exists    = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_change_logs ) ) === $table_change_logs;
    $abandoned_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_abandoned ) ) === $table_abandoned;
    if ( ! $change_exists || ! $abandoned_exists ) {
        revsheet_create_database_tables();
    }
}
add_action( 'plugins_loaded', 'revsheet_maybe_create_tables' );

/**
 * Get all sync tasks from custom database table with sensible starter defaults
 *
 * @return array
 */
function revsheet_get_tasks() {
    global $wpdb;
    $table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );

    // Verify table exists; if not, create it
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_tasks ) ) !== $table_tasks ) {
        revsheet_create_database_tables();
    }

    // Purge legacy hardcoded dummy tasks if present
    if ( ! get_option( 'revsheet_purged_dummy_seeds_v1' ) ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query( "DELETE FROM {$table_tasks} WHERE task_uid IN ('task_prod_live', 'task_order_feed', 'task_analytics_logs', 'task_posts_backup') OR spreadsheet_id = '1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms'" );
        update_option( 'revsheet_purged_dummy_seeds_v1', '1' );
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $results = $wpdb->get_results( "SELECT * FROM {$table_tasks} ORDER BY id ASC", ARRAY_A );


    $tasks = [];
    if ( ! empty( $results ) ) {
        foreach ( $results as $row ) {
            $key = ! empty( $row['task_uid'] ) ? $row['task_uid'] : 'task_' . $row['id'];
            $tasks[ $key ] = [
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
                'mapping'         => revsheet_dedupe_mapping( ! empty( $row['mapping'] ) ? ( is_array( $row['mapping'] ) ? $row['mapping'] : json_decode( $row['mapping'], true ) ) : [] ),
                'filters'         => ! empty( $row['filters'] ) ? ( is_array( $row['filters'] ) ? $row['filters'] : json_decode( $row['filters'], true ) ) : [],
                'status'          => $row['status'],
                'synced_count'    => intval( $row['synced_count'] ),
                'last_sync'       => $row['last_sync'],
                'fields_count'    => intval( $row['fields_count'] ),
                'created_at'      => $row['created_at'],
                'updated_at'      => $row['updated_at'],
            ];
        }
    }

    /**
     * Filter the full list of sync tasks loaded from the database.
     *
     * @param array $tasks Associative array of tasks keyed by task ID, ordered by id ASC.
     */
    $tasks = apply_filters( 'revsheet_tasks_list', $tasks );

    // When Premium plugin & license are not active, keep only the first task active/visible;
    // remaining tasks stay safely in the database but are unset from the active list and cannot run.
    if ( ! apply_filters( 'revsheet_check_active_addon', false ) && count( $tasks ) > 1 ) {
        $max_free_tasks = max( 1, intval( apply_filters( 'revsheet_max_free_tasks', 1 ) ) );
        $tasks          = array_slice( $tasks, 0, $max_free_tasks, true );
    }

    return $tasks;
}

/**
 * Get a single sync task by ID from custom database table
 *
 * @param string $id Task ID or task_uid.
 * @return array|null
 */
function revsheet_get_task( $id ) {
    global $wpdb;
    $table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $row = $wpdb->get_row(
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->prepare( "SELECT * FROM {$table_tasks} WHERE task_uid = %s OR id = %d LIMIT 1", $id, is_numeric( $id ) ? intval( $id ) : 0 ),
        ARRAY_A
    );

    if ( ! $row ) {
        return null;
    }

    $key           = ! empty( $row['task_uid'] ) ? $row['task_uid'] : 'task_' . $row['id'];
    $allowed_tasks = revsheet_get_tasks();
    if ( ! isset( $allowed_tasks[ $key ] ) ) {
        return null;
    }

    return [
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
        'mapping'         => revsheet_dedupe_mapping( ! empty( $row['mapping'] ) ? ( is_array( $row['mapping'] ) ? $row['mapping'] : json_decode( $row['mapping'], true ) ) : [] ),
        'filters'         => ! empty( $row['filters'] ) ? ( is_array( $row['filters'] ) ? $row['filters'] : json_decode( $row['filters'], true ) ) : [],
        'status'          => $row['status'],
        'synced_count'    => intval( $row['synced_count'] ),
        'last_sync'       => $row['last_sync'],
        'fields_count'    => intval( $row['fields_count'] ),
        'created_at'      => $row['created_at'],
        'updated_at'      => $row['updated_at'],
    ];
}

/**
 * Save or update a sync task in custom database table
 *
 * @param array $data Task configuration data.
 * @return array Saved task.
 */
function revsheet_save_task( $data ) {
    global $wpdb;
    $table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );

    $id = ! empty( $data['id'] ) ? sanitize_key( $data['id'] ) : '';
    if ( empty( $id ) ) {
        $id = 'task_' . time() . '_' . wp_rand( 100, 999 );
    }

    $existing = revsheet_get_task( $id );

    // Extract spreadsheet ID from URL or input
    $sheet_input = ! empty( $data['spreadsheet_id'] ) ? sanitize_text_field( $data['spreadsheet_id'] ) : ( ! empty( $existing['spreadsheet_id'] ) ? $existing['spreadsheet_id'] : '' );
    $sheet_id    = $sheet_input;
    if ( preg_match( '/\/d\/([a-zA-Z0-9-_]+)/', $sheet_input, $matches ) ) {
        $sheet_id = $matches[1];
    }

    $sheet_url = ! empty( $data['spreadsheet_url'] ) ? esc_url_raw( $data['spreadsheet_url'] ) : '';
    if ( empty( $sheet_url ) && ! empty( $sheet_id ) ) {
        $sheet_url = 'https://docs.google.com/spreadsheets/d/' . $sheet_id . '/edit#gid=0';
    }

    $source = ! empty( $data['source'] ) ? sanitize_key( $data['source'] ) : ( ! empty( $existing['source'] ) ? $existing['source'] : 'product' );
    $valid_sources = [ 'product', 'order', 'user', 'post', 'visitor', 'abandoned_cart', 'stock_request' ];
    if ( ! in_array( $source, $valid_sources, true ) ) {
        $source = 'product';
    }

    $direction = ! empty( $data['direction'] ) ? sanitize_key( $data['direction'] ) : ( ! empty( $existing['direction'] ) ? $existing['direction'] : 'two_way' );
    $valid_directions = [ 'two_way', 'wp_to_sheet', 'sheet_to_wp', 'backup' ];
    if ( ! in_array( $direction, $valid_directions, true ) ) {
        $direction = 'two_way';
    }

    $mapping      = isset( $data['mapping'] ) && is_array( $data['mapping'] ) ? $data['mapping'] : ( isset( $existing['mapping'] ) ? $existing['mapping'] : [] );
    $fields_count = ! empty( $mapping ) ? count( $mapping ) : ( isset( $existing['fields_count'] ) ? intval( $existing['fields_count'] ) : 8 );
    $filters      = isset( $data['filters'] ) && is_array( $data['filters'] ) ? $data['filters'] : ( isset( $existing['filters'] ) ? $existing['filters'] : [] );

    $row_data = [
        'task_uid'        => $id,
        'name'            => ! empty( $data['name'] ) ? sanitize_text_field( $data['name'] ) : ( ! empty( $existing['name'] ) ? $existing['name'] : __( 'Sheet Sync Task', 'revboost-store-data-sync' ) ),
        'source'          => $source,
        'direction'       => $direction,
        'credential_id'   => ! empty( $data['credential_id'] ) ? sanitize_text_field( $data['credential_id'] ) : ( ! empty( $existing['credential_id'] ) ? $existing['credential_id'] : '' ),
        'spreadsheet_id'  => $sheet_id,
        'spreadsheet_url' => $sheet_url,
        'tab_name'        => ! empty( $data['tab_name'] ) ? sanitize_text_field( $data['tab_name'] ) : ( ! empty( $existing['tab_name'] ) ? $existing['tab_name'] : 'Sheet1' ),
        'sync_mode'       => ! empty( $data['sync_mode'] ) ? sanitize_key( $data['sync_mode'] ) : 'realtime',
        'mapping'         => wp_json_encode( $mapping ),
        'filters'         => wp_json_encode( $filters ),
        'status'          => ! empty( $data['status'] ) && in_array( $data['status'], [ 'active', 'paused' ], true ) ? $data['status'] : ( isset( $existing['status'] ) ? $existing['status'] : 'active' ),
        'synced_count'    => isset( $data['synced_count'] ) ? intval( $data['synced_count'] ) : ( isset( $existing['synced_count'] ) ? intval( $existing['synced_count'] ) : 0 ),
        'last_sync'       => ! empty( $data['last_sync'] ) ? sanitize_text_field( $data['last_sync'] ) : ( ! empty( $existing['last_sync'] ) ? $existing['last_sync'] : current_time( 'mysql' ) ),
        'fields_count'    => $fields_count,
        'updated_at'      => current_time( 'mysql' ),
    ];

    if ( $existing && ! empty( $existing['db_id'] ) ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->update( $table_tasks, $row_data, [ 'id' => intval( $existing['db_id'] ) ] );
    } elseif ( $existing ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->update( $table_tasks, $row_data, [ 'task_uid' => $id ] );
    } else {
        $row_data['created_at'] = current_time( 'mysql' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->insert( $table_tasks, $row_data );
    }

    return revsheet_get_task( $id );
}

/**
 * Delete a sync task from custom database table
 *
 * @param string $id Task ID or task_uid.
 * @return bool
 */
function revsheet_delete_task( $id ) {
    global $wpdb;
    $table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $result = $wpdb->delete( $table_tasks, [ 'task_uid' => $id ] );
    if ( ! $result && is_numeric( $id ) ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete( $table_tasks, [ 'id' => intval( $id ) ] );
    }
    return ( false !== $result );
}

/**
 * Toggle active/paused status of a task in database table
 *
 * @param string      $id     Task ID or task_uid.
 * @param string|null $status Explicit status ('active'|'paused') or null to toggle.
 * @return string New status.
 */
function revsheet_toggle_task_status( $id, $status = null ) {
    global $wpdb;
    $table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );

    $task = revsheet_get_task( $id );
    if ( ! $task ) {
        return 'inactive';
    }

    if ( null !== $status && in_array( $status, [ 'active', 'paused' ], true ) ) {
        $new_status = $status;
    } else {
        $new_status = ( 'active' === $task['status'] ) ? 'paused' : 'active';
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->update(
        $table_tasks,
        [
            'status'     => $new_status,
            'updated_at' => current_time( 'mysql' ),
        ],
        [ 'task_uid' => $id ]
    );

    return $new_status;
}

/**
 * Record a sync log entry into custom database table
 *
 * @param string $task_id        Task UID.
 * @param string $event          Event type.
 * @param string $direction      Direction.
 * @param string $status         Status (success|error).
 * @param int    $rows_processed Number of rows processed.
 * @param mixed  $details        Additional details or error message.
 * @return int|bool Inserted log ID or false.
 */
function revsheet_log_sync( $task_id, $event = 'sync', $direction = 'two_way', $status = 'success', $rows_processed = 0, $details = '' ) {
    global $wpdb;
    $table_logs = esc_sql( $wpdb->prefix . 'revsheet_logs' );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $result = $wpdb->insert( $table_logs, [
        'task_id'        => sanitize_key( $task_id ),
        'event'          => sanitize_key( $event ),
        'direction'      => sanitize_key( $direction ),
        'status'         => sanitize_key( $status ),
        'rows_processed' => intval( $rows_processed ),
        'details'        => is_array( $details ) ? wp_json_encode( $details ) : sanitize_textarea_field( $details ),
        'created_at'     => current_time( 'mysql' ),
    ] );

    return false !== $result ? $wpdb->insert_id : false;
}

/**
 * Retrieve sync logs from database table
 *
 * @param string|int|null $task_id Optional filter by task ID.
 * @param int             $limit   Max records to return.
 * @return array
 */
function revsheet_get_sync_logs( $task_id = null, $limit = 50 ) {
    global $wpdb;
    $table_logs = esc_sql( $wpdb->prefix . 'revsheet_logs' );

    $limit = max( 1, min( 500, intval( $limit ) ) );

    if ( ! empty( $task_id ) ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT * FROM {$table_logs} WHERE task_id = %s ORDER BY id DESC LIMIT %d",
                sanitize_key( $task_id ),
                $limit
            ),
            ARRAY_A
        );
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return (array) $wpdb->get_results(
        $wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT * FROM {$table_logs} ORDER BY id DESC LIMIT %d",
            $limit
        ),
        ARRAY_A
    );
}

/**
 * Record a single field change made from Google Sheets to WordPress.
 *
 * Implements filter hooks for Pro extensions:
 * - 'revsheet_before_record_change_log': Filter log payload before save.
 * - 'revsheet_max_change_logs_limit': Controls max retained logs (Free: default 5, Pro: 0 or unlimited).
 * - 'revsheet_is_premium': Check if premium add-on is active.
 *
 * @param array $log_data Change log payload (item_id, item_title, item_type, field_name, field_label, old_value, new_value, source).
 * @return int|bool Inserted log ID or false.
 */
function revsheet_record_change_log( $log_data = [] ) {
    global $wpdb;

    // Filter hook to allow modification or short-circuiting
    $log_data = apply_filters( 'revsheet_before_record_change_log', $log_data );
    if ( empty( $log_data ) || ! is_array( $log_data ) ) {
        return false;
    }

    $table = esc_sql( $wpdb->prefix . 'revsheet_change_logs' );

    $item_id     = ! empty( $log_data['item_id'] ) ? intval( $log_data['item_id'] ) : 0;
    $item_title  = ! empty( $log_data['item_title'] ) ? sanitize_text_field( $log_data['item_title'] ) : '';
    $item_type   = ! empty( $log_data['item_type'] ) ? sanitize_key( $log_data['item_type'] ) : 'product';
    $field_name  = ! empty( $log_data['field_name'] ) ? sanitize_key( $log_data['field_name'] ) : '';
    $field_label = ! empty( $log_data['field_label'] ) ? sanitize_text_field( $log_data['field_label'] ) : '';
    $old_value   = isset( $log_data['old_value'] ) ? sanitize_textarea_field( (string) $log_data['old_value'] ) : '';
    $new_value   = isset( $log_data['new_value'] ) ? sanitize_textarea_field( (string) $log_data['new_value'] ) : '';
    $source      = ! empty( $log_data['source'] ) ? sanitize_text_field( $log_data['source'] ) : 'Google Sheet';

    // Optimize DB storage: Deduplication per product/field.
    // If a record already exists for this item and field (e.g., sale_price on product 174),
    // update that row with the latest new value while preserving the original pre-sheet backup!
    $update_existing = apply_filters( 'revsheet_update_existing_change_log', true, $log_data );

    if ( $update_existing && $item_id > 0 && ! empty( $field_name ) ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $existing = $wpdb->get_row(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT * FROM {$table} WHERE item_id = %d AND field_name = %s ORDER BY id DESC LIMIT 1",
                $item_id,
                $field_name
            ),
            ARRAY_A
        );

        if ( ! empty( $existing ) ) {
            $update_fields = [
                'new_value'   => $new_value,
                'source'      => $source,
                'created_at'  => current_time( 'mysql' ),
                'status'      => 'updated',
            ];

            if ( ! empty( $item_title ) ) {
                $update_fields['item_title'] = $item_title;
            }

            // If the row was previously restored, the old_value must now record the current pre-sheet value
            if ( ! empty( $existing['restored'] ) ) {
                $update_fields['old_value']   = $old_value;
                $update_fields['restored']    = 0;
                $update_fields['restored_at'] = null;
            }
            // If restored == 0, we intentionally PRESERVE $existing['old_value'] so rollback always reverts to the true initial pre-sheet price!

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->update(
                $table,
                $update_fields,
                [ 'id' => intval( $existing['id'] ) ]
            );

            do_action( 'revsheet_after_update_existing_change_log', $existing['id'], $existing, $new_value );

            return intval( $existing['id'] );
        }
    }

    $insert_data = [
        'item_id'     => $item_id,
        'item_title'  => $item_title,
        'item_type'   => $item_type,
        'field_name'  => $field_name,
        'field_label' => $field_label,
        'old_value'   => $old_value,
        'new_value'   => $new_value,
        'source'      => $source,
        'status'      => 'updated',
        'restored'    => 0,
        'restored_at' => null,
        'created_at'  => current_time( 'mysql' ),
    ];

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $result = $wpdb->insert( $table, $insert_data );
    if ( false === $result ) {
        return false;
    }

    $insert_id = $wpdb->insert_id;

    // Action hook after change log recorded
    do_action( 'revsheet_after_record_change_log', $insert_id, $insert_data );

    // Enforce log limit (Default: 5 recent records)
    $max_limit = apply_filters( 'revsheet_max_change_logs_limit', 5 );

    if ( $max_limit > 0 ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $cutoff_id = $wpdb->get_var( $wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT id FROM {$table} ORDER BY id DESC LIMIT 1 OFFSET %d",
            $max_limit - 1
        ) );

        if ( $cutoff_id ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->query( $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "DELETE FROM {$table} WHERE id < %d",
                $cutoff_id
            ) );
        }
    }

    return $insert_id;
}

/**
 * Retrieve change history logs from database.
 *
 * @param int $limit  Max records to return.
 * @param int $offset Records offset for pagination.
 * @return array
 */
function revsheet_get_change_logs( $limit = 50, $offset = 0 ) {
    global $wpdb;
    $table = esc_sql( $wpdb->prefix . 'revsheet_change_logs' );

    $max_limit = apply_filters( 'revsheet_max_change_logs_limit', 5 );

    if ( $max_limit > 0 ) {
        $limit = min( intval( $limit ), $max_limit );
    } else {
        $limit = max( 1, min( 250, intval( $limit ) ) );
    }

    $offset = max( 0, intval( $offset ) );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return (array) $wpdb->get_results(
        $wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        ),
        ARRAY_A
    );
}

/**
 * Get total count of change logs in database.
 *
 * @return int
 */
function revsheet_get_change_logs_count() {
    global $wpdb;
    $table = esc_sql( $wpdb->prefix . 'revsheet_change_logs' );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return intval( $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) );
}

/**
 * Restore a specific field value from a historical change log entry.
 *
 * @param int $log_id ID of the change log to restore.
 * @return array|\WP_Error Result array or WP_Error on failure.
 */
function revsheet_restore_log_item( $log_id ) {
    global $wpdb;
    $table = esc_sql( $wpdb->prefix . 'revsheet_change_logs' );

    $log_id = intval( $log_id );
    if ( ! $log_id ) {
        return new \WP_Error( 'invalid_id', __( 'Invalid change log ID.', 'revboost-store-data-sync' ) );
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $item = $wpdb->get_row(
        $wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT * FROM {$table} WHERE id = %d",
            $log_id
        ),
        ARRAY_A
    );

    if ( empty( $item ) ) {
        return new \WP_Error( 'not_found', __( 'Change log entry not found.', 'revboost-store-data-sync' ) );
    }

    if ( ! empty( $item['restored'] ) ) {
        return new \WP_Error( 'already_restored', __( 'This change has already been restored.', 'revboost-store-data-sync' ) );
    }

    $item_id     = intval( $item['item_id'] );
    $item_type   = $item['item_type'];
    $field_name  = $item['field_name'];
    $field_label = ! empty( $item['field_label'] ) ? $item['field_label'] : $field_name;
    $old_value   = $item['old_value'];

    // Hook before restore
    do_action( 'revsheet_before_restore_change_log', $log_id, $item );

    $restored_successfully = false;

    // 1. PRODUCT RESTORATION
    if ( 'product' === $item_type && function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( $item_id );
        if ( ! $product ) {
            return new \WP_Error( 'product_missing', __( 'Target product does not exist in store.', 'revboost-store-data-sync' ) );
        }

        switch ( $field_name ) {
            case 'regular_price':
                $product->set_regular_price( '' === $old_value ? '' : wc_format_decimal( $old_value ) );
                break;
            case 'sale_price':
                $product->set_sale_price( '' === $old_value ? '' : wc_format_decimal( $old_value ) );
                break;
            case 'stock':
            case 'stock_quantity':
            case 'stock_qty':
            case 'stock_status':
                if ( class_exists( '\Revsheet\Rest_Handler' ) ) {
                    \Revsheet\Rest_Handler::apply_merged_stock_to_product( $product, $old_value );
                } elseif ( '' !== trim( (string) $old_value ) && is_numeric( trim( (string) $old_value ) ) ) {
                    $qty = intval( trim( (string) $old_value ) );
                    $product->set_manage_stock( true );
                    $product->set_stock_quantity( $qty );
                    $product->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
                } else {
                    $product->set_manage_stock( false );
                    $product->set_stock_quantity( '' );
                    $product->set_stock_status( sanitize_key( $old_value ) ?: 'instock' );
                }
                break;
            case 'name':
            case 'title':
                $product->set_name( sanitize_text_field( $old_value ) );
                break;
            default:
                do_action( 'revsheet_restore_product_field', $product, $item_id, $field_name, $old_value );
                break;
        }

        $product->save();
        $restored_successfully = true;

    // 2. ORDER RESTORATION
    } elseif ( 'order' === $item_type && function_exists( 'wc_get_order' ) ) {
        $order = wc_get_order( $item_id );
        if ( ! $order ) {
            return new \WP_Error( 'order_missing', __( 'Target order does not exist in store.', 'revboost-store-data-sync' ) );
        }

        switch ( $field_name ) {
            case 'status':
                $clean_st = preg_replace( '/^wc-/', '', sanitize_key( $old_value ) );
                $order->update_status( $clean_st, __( 'Restored from Google Sheet audit log.', 'revboost-store-data-sync' ) );
                break;
            case 'customer_note':
                $order->set_customer_note( sanitize_textarea_field( $old_value ) );
                $order->save();
                break;
            default:
                if ( function_exists( 'revsheet_save_meta_field' ) ) {
                    revsheet_save_meta_field( $item_id, $field_name, $old_value, 'order' );
                }
                break;
        }

        $restored_successfully = true;

    // 3. POST / PAGE RESTORATION
    } elseif ( 'post' === $item_type || 'page' === $item_type ) {
        $post_args = [ 'ID' => $item_id ];
        switch ( $field_name ) {
            case 'title':
            case 'post_title':
                $post_args['post_title'] = sanitize_text_field( $old_value );
                break;
            case 'status':
            case 'post_status':
                $post_args['post_status'] = sanitize_key( $old_value );
                break;
            case 'content':
            case 'post_content':
                $post_args['post_content'] = wp_kses_post( $old_value );
                break;
        }

        wp_update_post( $post_args );
        $restored_successfully = true;
    }

    if ( ! $restored_successfully ) {
        return new \WP_Error( 'restore_failed', __( 'Could not restore this field value.', 'revboost-store-data-sync' ) );
    }

    // Mark as restored in database
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->update(
        $table,
        [
            'restored'    => 1,
            'restored_at' => current_time( 'mysql' ),
            'status'      => 'restored',
        ],
        [ 'id' => $log_id ]
    );

    // Sync restored value back to Google Sheets if event hooks active
    if ( class_exists( '\Revsheet\EventHooks' ) ) {
        try {
            $event_hooks = new \Revsheet\EventHooks();
            $event_hooks->handle_single_sync( $item_type, $item_id, true );
        } catch ( \Throwable $e ) {
            // Non-blocking catch
        }
    }

    // Hook after restore
    do_action( 'revsheet_after_restore_change_log', $log_id, $item );

    return [
        'success'     => true,
        'log_id'      => $log_id,
        'item_id'     => $item_id,
        'field_name'  => $field_name,
        'field_label' => $field_label,
        'old_value'   => $old_value,
    ];
}

/**
 * Clear all historical change logs from database.
 *
 * @return bool
 */
function revsheet_clear_change_logs() {
    global $wpdb;
    $table = esc_sql( $wpdb->prefix . 'revsheet_change_logs' );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $deleted = $wpdb->query( "TRUNCATE TABLE {$table}" );
    return false !== $deleted;
}

/**
 * Format Google Sheet rows into an ID => row index map using array_flip.
 *
 * Example Usage:
 * $sheets_info = [
 *     [1001, 'Product A'],
 *     [1002, 'Product B'],
 *     [1003, 'Product C'],
 * ];
 * $product_id = 1002;
 * $sheet_index = revsheet_format_index_number( $sheets_info );
 * $row_number = revsheet_get_index_number_option( $product_id, $sheet_index );
 * // Output: 3 (1-based row in Google Sheet)
 *
 * @param array $sheets_info Multi-dimensional array where each sub-array contains the ID at index 0.
 * @return array Array flipped with [ (string) ID => index ]
 */
function revsheet_format_index_number( $sheets_info = [] ) {
    if ( is_array( $sheets_info ) && ! empty( $sheets_info ) ) {
        $cleaned = array_map( function ( $subArray ) {
            return [ is_array( $subArray ) && isset( $subArray[0] ) ? (string) $subArray[0] : '' ];
        }, $sheets_info );

        $flattened_array = array_merge( ...$cleaned );
        return array_flip( $flattened_array );
    }
    return [];
}

/**
 * Retrieve the Google Sheet row number (1-based) for a given item ID from index data.
 *
 * @param mixed $id         Item ID (Product ID, Order ID, Post ID).
 * @param array $index_data Array formatted by revsheet_format_index_number().
 * @return int|false 1-based row number in Google Sheet, or false if not found.
 */
function revsheet_get_index_number_option( $id, $index_data ) {
    if ( empty( $index_data ) || ! is_array( $index_data ) ) {
        return false;
    }
    $id_str = (string) $id;
    if ( isset( $index_data[ $id_str ] ) ) {
        return intval( $index_data[ $id_str ] ) + 1;
    }
    if ( isset( $index_data[ $id ] ) ) {
        return intval( $index_data[ $id ] ) + 1;
    }
    return false;
}

/**
 * Retrieve the previous key's value from an index data array.
 *
 * @param array $array Array to search.
 * @param mixed $key   Key to find previous value for.
 * @return mixed|false Previous value or false.
 */
function revsheet_get_previous_value( $array, $key ) {
    if ( empty( $array ) || ! is_array( $array ) ) {
        return false;
    }
    $keys  = array_keys( $array );
    $index = array_search( (string) $key, array_map( 'strval', $keys ), true );
    if ( false === $index || 0 === $index ) {
        return false;
    }
    $previous_key = $keys[ $index - 1 ];
    return isset( $array[ $previous_key ] ) ? $array[ $previous_key ] : false;
}

/**
 * Fix UTC date by adjusting with the WordPress GMT offset.
 *
 * @param DateTime $utc_date A UTC DateTime object.
 * @param float|int|null $offset GMT offset in hours (defaults to WordPress gmt_offset option).
 * @return int Corrected Unix timestamp.
 */
function revsheet_fix_utc_with_offset( DateTime $utc_date, $offset = null ) {
    if ( null === $offset ) {
        $offset = (float) get_option( 'gmt_offset', 0 );
    }
    if ( 0.0 !== (float) $offset ) {
        $formatted_offset = sprintf( '%+d hours', (int) $offset );
        $utc_date->modify( $formatted_offset );
    }
    return $utc_date->getTimestamp();
}

/**
 * Check if a given key is a registered WooCommerce Product Attribute or attribute taxonomy.
 *
 * @param string $key Attribute key or header name.
 * @return bool
 */
function revsheet_is_product_attribute( $key ) {
    return (bool) apply_filters( 'revsheet_is_product_attribute', false, $key );
}

/**
 * Update a WooCommerce Product Attribute (delegated via filter hook).
 *
 * @param int    $product_id Product ID.
 * @param string $key        Attribute key.
 * @param mixed  $value      Value from Google Sheet.
 * @return bool
 */
function revsheet_save_product_attribute( $product_id, $key, $value ) {
    return (bool) apply_filters( 'revsheet_save_product_attribute', false, $product_id, $key, $value );
}

/**
 * Save custom metadata / ACF fields for WordPress & WooCommerce entities (delegated via filter hook).
 *
 * @param int|string $id          Entity ID.
 * @param string     $meta_key    Meta key or sheet header.
 * @param mixed      $value       Value to save from Google Sheet.
 * @param string     $entity_type Entity type: 'product', 'order', 'post', or 'user'.
 * @return bool
 */
function revsheet_save_meta_field( $id, $meta_key, $value, $entity_type = 'post' ) {
    return (bool) apply_filters( 'revsheet_save_meta_field', false, $id, $meta_key, $value, $entity_type );
}

/**
 * Retrieve or initialize persistent Google Apps Script Webhook Token.
 *
 * @return string Persistent webhook token.
 */
function revsheet_get_webhook_token() {
    $token = get_option( 'revsheet_webhook_token', '' );
    if ( empty( $token ) ) {
        // Generate a secure 32-character webhook token by default
        $token = wp_generate_password( 32, false );
        update_option( 'revsheet_webhook_token', $token );
    }
    return (string) $token;
}

/**
 * Update Google Apps Script Webhook Token.
 *
 * @param string $token Token string.
 * @return bool
 */
function revsheet_update_webhook_token( $token ) {
    return update_option( 'revsheet_webhook_token', sanitize_text_field( $token ) );
}

/**
 * Dispatches an asynchronous cross-sheet reflection sync via transient and single-event background WP-Cron.
 * When Sheet 1 updates WordPress, any OTHER active tasks connected to the same source type (Sheet 2, Sheet 3)
 * will have their corresponding rows updated in the background without delaying the active API response.
 *
 * @param string $source          Entity type ('product', 'order', 'post', 'user').
 * @param array  $item_ids        List of updated entity IDs.
 * @param string $origin_sheet_id Spreadsheet ID where the change originated (to exclude from redundant re-sync).
 * @param string $origin_tab_name Sheet tab name where the change originated.
 * @return bool True if background reflection job was queued, false otherwise.
 */
function revsheet_dispatch_cross_sheet_sync( $source, $item_ids, $origin_sheet_id = '', $origin_tab_name = '' ) {
    if ( empty( $item_ids ) || ! is_array( $item_ids ) ) {
        return false;
    }

    $all_tasks = function_exists( 'revsheet_get_tasks' ) ? revsheet_get_tasks() : [];
    if ( empty( $all_tasks ) || count( $all_tasks ) < 2 ) {
        // Only 1 or 0 tasks exist, no other sheets to reflect to
        return false;
    }

    $clean_origin_id  = sanitize_text_field( (string) $origin_sheet_id );
    $clean_origin_tab = sanitize_text_field( (string) $origin_tab_name );

    $other_tasks = [];
    foreach ( $all_tasks as $task ) {
        if ( empty( $task['status'] ) || 'active' !== $task['status'] || empty( $task['spreadsheet_id'] ) ) {
            continue;
        }

        $task_source = ! empty( $task['source'] ) ? $task['source'] : 'product';
        if ( $task_source !== $source ) {
            if ( ! ( 'page' === $source && 'post' === $task_source ) ) {
                continue;
            }
        }

        // ONLY allow WP to Sheet sync if direction is strictly 'two_way' or 'wp_to_sheet'
        $direction = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
        if ( ! in_array( $direction, [ 'two_way', 'wp_to_sheet' ], true ) ) {
            continue;
        }

        $sync_mode = ! empty( $task['sync_mode'] ) ? $task['sync_mode'] : 'realtime';
        if ( 'manual' === $sync_mode ) {
            continue;
        }

        // Exclude the originating sheet & tab!
        if ( ! empty( $clean_origin_id ) && $task['spreadsheet_id'] === $clean_origin_id ) {
            if ( empty( $clean_origin_tab ) || ( $task['tab_name'] ?? 'Sheet1' ) === $clean_origin_tab ) {
                continue; // Skip the originating sheet
            }
        }

        $other_tasks[] = $task['id'];
    }

    if ( empty( $other_tasks ) ) {
        return false;
    }

    $clean_ids = array_values( array_unique( array_filter( array_map( 'intval', $item_ids ) ) ) );
    if ( empty( $clean_ids ) ) {
        return false;
    }

    // Store in transient for background worker
    $queue_id = 'revsheet_cross_' . md5( uniqid( (string) wp_rand(), true ) );
    set_transient( $queue_id, [
        'source'        => $source,
        'item_ids'      => $clean_ids,
        'task_ids'      => $other_tasks,
        'origin_sheet'  => $clean_origin_id,
        'origin_tab'    => $clean_origin_tab,
        'created_at'    => time(),
    ], HOUR_IN_SECONDS );

    // 1. Immediately process queued sync on request shutdown so secondary sheets update instantly
    add_action( 'shutdown', function() use ( $queue_id ) {
        if ( class_exists( '\Revsheet\EventHooks' ) ) {
            try {
                $event_hooks = new \Revsheet\EventHooks();
                if ( method_exists( $event_hooks, 'process_cross_sheet_sync_cron' ) ) {
                    $event_hooks->process_cross_sheet_sync_cron( $queue_id );
                }
            } catch ( \Throwable $e ) {
                // Non-blocking catch
            }
        }
    }, 999 );

    // 2. Schedule single-event background WP-Cron as safety net
    if ( function_exists( 'wp_schedule_single_event' ) ) {
        wp_schedule_single_event( time() + 60, 'revsheet_cross_sheet_sync_cron', [ $queue_id ] );
        if ( function_exists( 'spawn_cron' ) ) {
            spawn_cron();
        }
    }

    return true;
}

/**
 * Generates tailor-made Google Apps Script code for a specific sync mode and tab.
 * Keeps only the active mode's menu item and appends only that mode's UX modal code.
 *
 * @param string $mode 'product', 'order', 'post', or 'user'.
 * @param string $tab_name Sheet tab name (e.g. 'Products', 'Orders').
 * @return string Compiled Google Apps Script code.
 */
function revsheet_sanitize_sheet_tab_name( $name ) {
    $name = trim( wp_strip_all_tags( (string) $name ) );
    $name = str_replace( [ '*', '?', ':', '/', '\\', '[', ']' ], '-', $name );
    $name = trim( $name, "' \t\n\r\0\x0B" );
    if ( empty( $name ) ) {
        $name = 'General';
    }
    if ( mb_strlen( $name ) > 90 ) {
        $name = mb_substr( $name, 0, 90 );
    }
    return $name;
}

/**
 * Resolve effective category filter for B2B Auto-Create Sheet Tabs by Category.
 * Prioritizes dedicated `split_categories` selection, falling back to `export_categories`.
 *
 * @param array $task_filters Saved task filters.
 * @param array $post_data    Optional POST override data.
 * @return array List of category slugs/IDs, or empty array for all categories.
 */
function revsheet_resolve_split_category_filter( $task_filters = [], $post_data = [] ) {
    $raw_split = [];
    if ( ! empty( $post_data['split_categories'] ) ) {
        $raw_split = array_map( 'sanitize_text_field', (array) wp_unslash( $post_data['split_categories'] ) );
    } elseif ( ! empty( $task_filters['split_categories'] ) ) {
        $raw_split = array_map( 'sanitize_text_field', (array) $task_filters['split_categories'] );
    }

    $split_clean = array_values( array_filter( $raw_split, function( $c ) {
        return ! empty( $c ) && 'all' !== $c;
    } ) );

    if ( ! empty( $split_clean ) ) {
        return $split_clean;
    }

    $raw_export = [];
    if ( ! empty( $post_data['export_categories'] ) ) {
        $raw_export = array_map( 'sanitize_text_field', (array) wp_unslash( $post_data['export_categories'] ) );
    } elseif ( ! empty( $task_filters['export_categories'] ) ) {
        $raw_export = array_map( 'sanitize_text_field', (array) $task_filters['export_categories'] );
    }

    return array_values( array_filter( $raw_export, function( $c ) {
        return ! empty( $c ) && 'all' !== $c;
    } ) );
}

/**
 * Resolve sanitized tab names for a given category slug/ID filter array.
 *
 * @param array $cat_filter List of category slugs or term IDs.
 * @return array Sanitized tab names.
 */
function revsheet_get_tab_names_from_category_filter( $cat_filter = [] ) {
    if ( empty( $cat_filter ) || ! taxonomy_exists( 'product_cat' ) ) {
        return [];
    }
    $tab_names = [];
    foreach ( (array) $cat_filter as $cat_val ) {
        $term = is_numeric( $cat_val ) ? get_term( intval( $cat_val ), 'product_cat' ) : get_term_by( 'slug', sanitize_text_field( $cat_val ), 'product_cat' );
        if ( $term && ! is_wp_error( $term ) && ! empty( $term->name ) ) {
            $tab_names[] = revsheet_sanitize_sheet_tab_name( $term->name );
        }
    }
    return array_values( array_unique( $tab_names ) );
}

/**
 * Resolve which category tab names a product belongs to, respecting the split category filter.
 *
 * @param int|WC_Product $product_or_id Product ID or WC_Product object.
 * @param array          $cat_filter    Allowed category slugs/IDs (empty = all categories).
 * @return array Sanitized tab names for this product.
 */
function revsheet_get_product_split_tab_names( $product_or_id, $cat_filter = [] ) {
    $p_id = 0;
    if ( is_object( $product_or_id ) && method_exists( $product_or_id, 'get_id' ) ) {
        $p_id = ( method_exists( $product_or_id, 'is_type' ) && $product_or_id->is_type( 'variation' ) )
            ? $product_or_id->get_parent_id()
            : $product_or_id->get_id();
    } else {
        $p_id = intval( $product_or_id );
        if ( $p_id > 0 && function_exists( 'wc_get_product' ) ) {
            $prod = wc_get_product( $p_id );
            if ( $prod && method_exists( $prod, 'is_type' ) && $prod->is_type( 'variation' ) ) {
                $p_id = $prod->get_parent_id();
            }
        }
    }

    $terms     = $p_id > 0 ? wp_get_post_terms( $p_id, 'product_cat' ) : [];
    $cat_names = [];

    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            if ( ! empty( $cat_filter ) ) {
                if ( ! in_array( $term->slug, $cat_filter, true ) && ! in_array( (string) $term->term_id, $cat_filter, true ) ) {
                    continue;
                }
            }
            $cat_names[] = revsheet_sanitize_sheet_tab_name( $term->name );
        }
    }

    if ( empty( $cat_names ) && empty( $cat_filter ) ) {
        $cat_names[] = 'Uncategorized';
    }

    return array_values( array_unique( $cat_names ) );
}

/**
 * Get the global Video Tutorial URL for header tab and empty-state CTA.
 *
 * @return string
 */
function revsheet_get_video_tutorial_url() {
    return apply_filters( 'revsheet_video_tutorial_url', 'https://www.youtube.com/watch?v=xazOr4stfEM&list=PLQEZsl_HJRl0&index=5' );
}

function revsheet_get_tailored_appscript( $mode = 'product', $tab_name = 'Sheet1', $split_by_category = false ) {
    $file = REVSHEET_PATH . 'assets/js/revsheet-appscript.js';
    if ( ! file_exists( $file ) ) {
        return '';
    }
    $raw = file_get_contents( $file );
    $token = function_exists( 'revsheet_get_webhook_token' ) ? revsheet_get_webhook_token() : get_option( 'revsheet_webhook_token', '758deaf421' );
    $mode = strtolower( trim( $mode ?: 'product' ) );
    $tab_name = trim( $tab_name ?: 'Sheet1' );
    $is_split = ( $split_by_category && ( 'product' === $mode || 'products' === $mode ) ) ? 'true' : 'false';

    // 1. Synchronize basic configuration constants
    $script = str_replace(
        array( '{site_url}', '{token}', '{sheet_tab}', '{mode}', '{split_by_category}' ),
        array( esc_url( home_url() ), esc_js( $token ), $tab_name, $mode, $is_split ),
        $raw
    );
    $script = preg_replace( '/const\s+baseURL\s*=\s*"[^"]*";/', 'const baseURL     = "' . esc_url( home_url() ) . '";', $script );
    $script = preg_replace( '/const\s+accessToken\s*=\s*"[^"]*";/', 'const accessToken = "' . esc_js( $token ) . '";', $script );
    $script = preg_replace( '/const\s+syncMode\s*=\s*"[^"]*";/', 'const syncMode    = "' . $mode . '";', $script );
    $script = preg_replace( '/const\s+sheetTab\s*=\s*"[^"]*";/', 'const sheetTab    = "' . $tab_name . '";', $script );
    $script = preg_replace( '/const\s+splitByCategory\s*=\s*[^;]+;/', 'const splitByCategory = ' . $is_split . ';', $script );
    $script = preg_replace( '/if\s*\(\s*sheetName\s*!==\s*"[^"]*"\s*\)/', 'if (sheetName !== "' . $tab_name . '")', $script );

    // 2. Conditionally generate the toolbar menu item
    $menu_item_code = '';
    if ( $mode === 'product' || $mode === 'products' ) {
        $menu_item_code = '    menu.addItem("➕ Create Product (WooCommerce UX)", "revsheet_show_create_product_modal");' . "\n" . '    menu.addSeparator();';
    } elseif ( $mode === 'order' || $mode === 'orders' ) {
        $menu_item_code = '    menu.addItem("➕ Create Order (WooCommerce UX)", "revsheet_show_create_order_modal");' . "\n" . '    menu.addSeparator();';
    } elseif ( $mode === 'post' || $mode === 'posts' ) {
        $menu_item_code = '    menu.addItem("➕ Create Post (Site UX)", "revsheet_show_create_post_modal");' . "\n" . '    menu.addSeparator();';
    } elseif ( $mode === 'user' || $mode === 'users' ) {
        $menu_item_code = '    menu.addItem("➕ Create User (Site UX)", "revsheet_show_create_user_modal");' . "\n" . '    menu.addSeparator();';
    }

    if ( preg_match( '/\/\*\s*\[REVSHEET_MENU_MODE_START\]\s*\*\/[\s\S]*?\/\*\s*\[REVSHEET_MENU_MODE_END\]\s*\*\//', $script ) ) {
        $script = preg_replace(
            '/\/\*\s*\[REVSHEET_MENU_MODE_START\]\s*\*\/[\s\S]*?\/\*\s*\[REVSHEET_MENU_MODE_END\]\s*\*\//',
            $menu_item_code,
            $script
        );
    }

    // 3. Extract the Base Engine (up to [REVSHEET_BASE_ENGINE_END])
    $base_engine = $script;
    if ( strpos( $script, '/* [REVSHEET_BASE_ENGINE_END] */' ) !== false ) {
        $parts = explode( '/* [REVSHEET_BASE_ENGINE_END] */', $script );
        $base_engine = trim( $parts[0] );
    }

    // 4. Extract ONLY the UX section for $mode
    $ux_code = '';
    $pattern = '/\/\*\s*\[REVSHEET_UX_START:' . preg_quote( $mode, '/' ) . '\]\s*\*\/([\s\S]*?)\/\*\s*\[REVSHEET_UX_END:' . preg_quote( $mode, '/' ) . '\]\s*\*\//i';
    if ( preg_match( $pattern, $raw, $matches ) ) {
        $ux_code = trim( $matches[1] );
    }

    // Combine Base Engine + only this mode's UX code
    if ( ! empty( $ux_code ) ) {
        return $base_engine . "\n\n" . $ux_code;
    }

    return $base_engine;
}

/**
 * Get all public WordPress post types eligible for Post/CPT sync.
 *
 * Excludes pages, media attachments, internal WP types, and WooCommerce
 * core post types that have dedicated sync sources.
 *
 * @return array<string, \WP_Post_Type> Map of post type slug => WP_Post_Type object.
 */
function revsheet_get_syncable_post_types() {
    $excluded = [
        'page',
        'attachment',
        'product',
        'product_variation',
        'shop_order',
        'shop_order_refund',
        'revision',
        'nav_menu_item',
        'wp_navigation',
        'custom_css',
        'customize_changeset',
        'oembed_cache',
        'user_request',
        'wp_block',
        'wp_template',
        'wp_template_part',
        'wp_global_styles',
    ];

    $raw_types = get_post_types( [ 'public' => true ], 'objects' );
    $result    = [];

    if ( isset( $raw_types['post'] ) && ! in_array( 'post', $excluded, true ) ) {
        $result['post'] = $raw_types['post'];
    }

    if ( is_array( $raw_types ) ) {
        $cpts = [];
        foreach ( $raw_types as $slug => $obj ) {
            if ( 'post' === $slug || in_array( $slug, $excluded, true ) ) {
                continue;
            }
            $cpts[ $slug ] = $obj;
        }
        uasort( $cpts, function ( $a, $b ) {
            $label_a = isset( $a->labels->name ) ? $a->labels->name : $a->name;
            $label_b = isset( $b->labels->name ) ? $b->labels->name : $b->name;
            return strcasecmp( $label_a, $label_b );
        } );
        $result = array_merge( $result, $cpts );
    }

    return apply_filters( 'revsheet_syncable_post_types', $result );
}

/**
 * Resolve a post type filter value ('all' or specific CPT slug) for WP queries.
 *
 * @param string $post_type_filter Filter value ('all' or post type slug).
 * @return string|string[] Post type slug or array of allowed post type slugs.
 */
function revsheet_resolve_post_types_for_query( $post_type_filter = 'all' ) {
    $filter    = is_string( $post_type_filter ) ? sanitize_key( $post_type_filter ) : '';
    $syncable  = revsheet_get_syncable_post_types();
    $all_slugs = ! empty( $syncable ) ? array_keys( $syncable ) : [ 'post' ];

    if ( '' === $filter || 'all' === $filter ) {
        return $all_slugs;
    }

    if ( isset( $syncable[ $filter ] ) ) {
        return $filter;
    }

    return 'post';
}

/**
 * Check if a feature toggle in General Settings is enabled (defaults to ON).
 *
 * @param string $setting_key Option key inside revsheet_settings.
 * @return bool
 */
function revsheet_is_feature_setting_enabled( $setting_key ) {
    $settings = get_option( 'revsheet_settings', [] );
    if ( ! is_array( $settings ) || ! array_key_exists( $setting_key, $settings ) ) {
        return true;
    }

    return '1' === (string) $settings[ $setting_key ];
}

/**
 * Check if at least one active sync task with a connected Google Sheet exists for a source.
 *
 * @param string $source Task source slug ('stock_request', 'abandoned_cart', 'visitor').
 * @return bool
 */
function revsheet_has_active_connected_sheet_task( $source ) {
    $source = sanitize_key( (string) $source );
    if ( '' === $source ) {
        return false;
    }

    if ( function_exists( 'revsheet_get_tasks' ) ) {
        $tasks = revsheet_get_tasks();
        if ( ! is_array( $tasks ) || empty( $tasks ) ) {
            return false;
        }

        foreach ( $tasks as $task ) {
            if ( empty( $task['status'] ) || 'active' !== $task['status'] ) {
                continue;
            }
            if ( ( $task['source'] ?? '' ) !== $source ) {
                continue;
            }

            $has_sheet = ! empty( trim( (string) ( $task['spreadsheet_url'] ?? '' ) ) )
                || ! empty( trim( (string) ( $task['spreadsheet_id'] ?? '' ) ) );

            if ( $has_sheet ) {
                return true;
            }
        }

        return false;
    }

    global $wpdb;
    $table_tasks = esc_sql( $wpdb->prefix . 'revsheet_tasks' );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_tasks ) ) !== $table_tasks ) {
        return false;
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $row_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}revsheet_tasks WHERE source = %s AND status = 'active' AND ( (spreadsheet_id IS NOT NULL AND spreadsheet_id != '') OR (spreadsheet_url IS NOT NULL AND spreadsheet_url != '') ) LIMIT 1",
            $source
        )
    );

    return ! empty( $row_id );
}

/**
 * Determine whether a collector feature is allowed to collect data and sync to Google Sheets.
 * Requires both: (1) Settings toggle ON (default ON) AND (2) at least one active connected Sheet task.
 *
 * @param string $source      Task source slug ('stock_request', 'abandoned_cart', 'visitor').
 * @param string $setting_key Setting key in revsheet_settings.
 * @return bool
 */
function revsheet_can_collect_and_sync( $source, $setting_key ) {
    if ( ! revsheet_is_feature_setting_enabled( $setting_key ) ) {
        return false;
    }

    return revsheet_has_active_connected_sheet_task( $source );
}

/**
 * Get supported country dial codes for the Out-of-Stock WhatsApp request form.
 *
 * @return array<string, array{dial: string, short: string, label: string}>
 */
function revsheet_get_whatsapp_country_codes() {
    static $cached_countries = null;
    if ( null !== $cached_countries ) {
        return apply_filters( 'revsheet_whatsapp_country_codes', $cached_countries );
    }

    $countries = [];

    // Use WooCommerce's built-in global countries & calling codes library (240+ countries).
    if ( function_exists( 'WC' ) && WC() && isset( WC()->countries ) && is_object( WC()->countries ) ) {
        $wc_countries = WC()->countries->get_countries();
        if ( is_array( $wc_countries ) && ! empty( $wc_countries ) ) {
            // Ensure United States appears first as the default option.
            if ( isset( $wc_countries['US'] ) ) {
                $us_name      = wp_strip_all_tags( html_entity_decode( $wc_countries['US'], ENT_QUOTES, 'UTF-8' ) );
                $countries['US'] = [
                    'dial'  => '+1',
                    'short' => 'US (+1)',
                    'label' => $us_name . ' (+1)',
                ];
            }

            foreach ( $wc_countries as $iso => $raw_name ) {
                $iso = strtoupper( (string) $iso );
                if ( isset( $countries[ $iso ] ) ) {
                    continue;
                }

                $raw_dial = WC()->countries->get_country_calling_code( $iso );
                if ( is_array( $raw_dial ) ) {
                    $raw_dial = reset( $raw_dial );
                }
                $dial = preg_replace( '/[^0-9+]/', '', (string) $raw_dial );
                if ( empty( $dial ) ) {
                    continue;
                }
                if ( 0 !== strpos( $dial, '+' ) ) {
                    $dial = '+' . $dial;
                }

                $clean_name       = wp_strip_all_tags( html_entity_decode( (string) $raw_name, ENT_QUOTES, 'UTF-8' ) );
                $countries[ $iso ] = [
                    'dial'  => $dial,
                    'short' => $iso . ' (' . $dial . ')',
                    'label' => $clean_name . ' (' . $dial . ')',
                ];
            }
        }
    }

    // Fallback list if WooCommerce countries object is unavailable.
    if ( empty( $countries ) ) {
        $countries = [
            'US' => [ 'dial' => '+1',   'short' => 'US (+1)',   'label' => 'United States (+1)' ],
            'CA' => [ 'dial' => '+1',   'short' => 'CA (+1)',   'label' => 'Canada (+1)' ],
            'GB' => [ 'dial' => '+44',  'short' => 'GB (+44)',  'label' => 'United Kingdom (+44)' ],
            'AU' => [ 'dial' => '+61',  'short' => 'AU (+61)',  'label' => 'Australia (+61)' ],
            'BD' => [ 'dial' => '+880', 'short' => 'BD (+880)', 'label' => 'Bangladesh (+880)' ],
            'IN' => [ 'dial' => '+91',  'short' => 'IN (+91)',  'label' => 'India (+91)' ],
        ];
    }

    $cached_countries = $countries;
    return apply_filters( 'revsheet_whatsapp_country_codes', $cached_countries );
}

/**
 * Get the configured default WhatsApp country ISO code (defaults to 'US').
 *
 * @return string
 */
function revsheet_get_default_whatsapp_country() {
    $settings  = get_option( 'revsheet_settings', [] );
    $countries = revsheet_get_whatsapp_country_codes();
    $selected  = ! empty( $settings['default_whatsapp_country'] ) ? strtoupper( sanitize_text_field( $settings['default_whatsapp_country'] ) ) : 'US';

    return isset( $countries[ $selected ] ) ? $selected : 'US';
}

/**
 * Deduplicate a list of sheet header strings (case-insensitive, preserving first occurrence).
 *
 * @param array $headers Header strings.
 * @return array
 */
function revsheet_dedupe_headers( $headers ) {
    if ( empty( $headers ) || ! is_array( $headers ) ) {
        return [];
    }

    $unique_headers = [];
    $seen_headers   = [];
    foreach ( $headers as $h ) {
        $h_str = trim( (string) $h );
        $h_key = strtolower( $h_str );
        if ( '' === $h_str || isset( $seen_headers[ $h_key ] ) ) {
            continue;
        }
        $seen_headers[ $h_key ] = true;
        $unique_headers[]       = $h_str;
    }

    return $unique_headers;
}

/**
 * Deduplicate task field mappings by canonical key (including WhatsApp aliases) and header label.
 *
 * @param array $mapping Task mapping rows.
 * @return array
 */
function revsheet_dedupe_mapping( $mapping ) {
    if ( empty( $mapping ) || ! is_array( $mapping ) ) {
        return [];
    }

    $clean            = [];
    $seen_keys        = [];
    $seen_headers     = [];
    $whatsapp_aliases = [ 'whatsapp_link', 'whatsapp_chat', 'whatsapp_button', 'whatsapp' ];

    foreach ( $mapping as $col ) {
        if ( ! is_array( $col ) || empty( $col['key'] ) ) {
            continue;
        }
        $col_key     = sanitize_key( $col['key'] );
        $col_header  = ! empty( $col['header'] ) ? sanitize_text_field( $col['header'] ) : $col_key;
        $canon_key   = in_array( $col_key, $whatsapp_aliases, true ) ? 'whatsapp_link' : $col_key;
        $norm_header = strtolower( trim( $col_header ) );

        if ( isset( $seen_keys[ $canon_key ] ) || ( '' !== $norm_header && isset( $seen_headers[ $norm_header ] ) ) ) {
            continue;
        }
        $seen_keys[ $canon_key ]      = true;
        $seen_headers[ $norm_header ] = true;
        $clean[]                      = $col;
    }

    return $clean;
}






