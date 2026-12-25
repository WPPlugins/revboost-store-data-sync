<?php
/**
 * Boot file for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'REVSHEET_DEBUG' ) ) {
    define( 'REVSHEET_DEBUG', defined( 'WP_DEBUG' ) && WP_DEBUG );
}

define( 'REVSHEET_PREFIX', 'revsheet' );

define( 'REVSHEET_PATH', plugin_dir_path( REVSHEET_FILE ) );
define( 'REVSHEET_URL', plugin_dir_url( REVSHEET_FILE ) );

define( 'REVSHEET_INCLUDES', REVSHEET_PATH . 'includes/' );
define( 'REVSHEET_TEMPLATES', REVSHEET_PATH . 'templates/' );
define( 'REVSHEET_PUBLIC', REVSHEET_URL . 'assets/' );

// Load Core Utilities & Helper Functions.
require_once REVSHEET_INCLUDES . 'utils/helpers.php';

// Include and Initialize RevBoostLab SDK for Free Version (if exists)
if ( file_exists( REVSHEET_PATH . 'sdk/class-revboostlab-sdk.php' ) ) {
    require_once REVSHEET_PATH . 'sdk/class-revboostlab-sdk.php';
    new \RevBoostLab\RevBoostLab_SDK([
        'plugin_file'      => REVSHEET_FILE,
        'plugin_slug'      => 'revboost-store-data-sync',
        'plugin_name'      => 'RevBoost Store Data Sync',
        'plugin_version'   => REVSHEET_VERSION,
        'parent_menu'      => 'revboost-store-data-sync',
        'option_status'    => 'revboostlab_store_data_sync_license_status',
        'option_key'       => 'revboostlab_store_data_sync_license_key',
        'text_domain'      => 'revboost-store-data-sync',
        'brand_color'      => '#0F9D58',
        'enable_updates'   => false,
        'enable_licensing' => false,
        'deactive_popup'   => true,
    ]);
}

// Load Schema & Synchronization Engines.
require_once REVSHEET_INCLUDES . 'sync/class-sync-schema.php';
require_once REVSHEET_INCLUDES . 'sync/class-sheet-client.php';

// Load Request Handlers & Listeners.
require_once REVSHEET_INCLUDES . 'handlers/class-ajax-handler.php';
require_once REVSHEET_INCLUDES . 'handlers/class-rest-handler.php';
require_once REVSHEET_INCLUDES . 'handlers/class-batch-importer.php';
require_once REVSHEET_INCLUDES . 'handlers/class-visitor-tracker.php';
require_once REVSHEET_INCLUDES . 'handlers/class-checkout-tracker.php';
require_once REVSHEET_INCLUDES . 'handlers/class-stock-alert-tracker.php';
require_once REVSHEET_INCLUDES . 'handlers/class-admin-hooks.php';
require_once REVSHEET_INCLUDES . 'handlers/class-event-hooks.php';
