<?php
/**
 * Plugin Name:             RevBoost Store Data Sync for Google Sheets
 * Plugin URI:              https://revboostlab.com/revboost-store-data-sync
 * Description:             Two-Way Google Sheets Sync, Automated Backup, and Data Export for WooCommerce Products, Orders, WhatsApp Buttons, Abandoned Cart Leads, Stock Alerts, Users, Posts & Visitors.
 * Version:                 1.0.0
 * Requires at least:       5.8
 * Requires PHP:            7.4
 * Author:                  RevBoostLab
 * Author URI:              https://revboostlab.com/
 * Text Domain:             revboost-store-data-sync
 * Domain Path:             /languages
 *
 * License:                 GPLv2 or later
 * License URI:             http://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants.
define( 'REVSHEET_FILE', __FILE__ );
define( 'REVSHEET_VERSION', '1.0.0' );
define( 'REVSHEET_MIN_PHP', '7.4' );
define( 'REVSHEET_MIN_WP', '5.8' );

/**
 * Check PHP and WordPress version compatibility before loading plugin files.
 */
function revsheet_check_compatibility() {
	if ( version_compare( PHP_VERSION, REVSHEET_MIN_PHP, '<' ) ) {
		return new WP_Error(
			'php_incompatible',
			sprintf(
				/* translators: 1: Required PHP version, 2: Current PHP version */
				__( 'RevBoost Store Data Sync requires PHP version %1$s or higher. Your site is running PHP version %2$s.', 'revboost-store-data-sync' ),
				REVSHEET_MIN_PHP,
				PHP_VERSION
			)
		);
	}

	global $wp_version;
	if ( version_compare( $wp_version, REVSHEET_MIN_WP, '<' ) ) {
		return new WP_Error(
			'wp_incompatible',
			sprintf(
				/* translators: 1: Required WordPress version, 2: Current WordPress version */
				__( 'RevBoost Store Data Sync requires WordPress version %1$s or higher. Your site is running WordPress version %2$s.', 'revboost-store-data-sync' ),
				REVSHEET_MIN_WP,
				$wp_version
			)
		);
	}

	return true;
}

$revsheet_compat = revsheet_check_compatibility();
if ( is_wp_error( $revsheet_compat ) ) {
	add_action( 'admin_notices', function() use ( $revsheet_compat ) {
		?>
		<div class="notice notice-error">
			<p><strong><?php esc_html_e( 'RevBoost Store Data Sync:', 'revboost-store-data-sync' ); ?></strong> <?php echo esc_html( $revsheet_compat->get_error_message() ); ?></p>
		</div>
		<?php
	} );
	return;
}

/**
 * Polyfill for array_key_first() for environments running PHP < 7.3 (compatibility guard).
 */
if ( ! function_exists( 'array_key_first' ) ) {
	function array_key_first( array $arr ) {
		foreach ( $arr as $key => $unused ) {
			return $key;
		}
		return null;
	}
}

/**
 * Loading base file
 * If you are a developer, please don't change this file location
 */

if ( file_exists( dirname( __FILE__ ) . '/includes/init.php' ) ) {
    include_once dirname( __FILE__ ) . '/includes/init.php';
}

/**
 * Main plugin activation routine
 *
 * @return void
 */
function revsheet_activate_plugin() {
    if ( ! function_exists( 'dbDelta' ) ) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    }
    if ( ! function_exists( 'revsheet_create_database_tables' ) && file_exists( dirname( __FILE__ ) . '/includes/utils/helpers.php' ) ) {
        require_once dirname( __FILE__ ) . '/includes/utils/helpers.php';
    }
    if ( function_exists( 'revsheet_create_database_tables' ) ) {
        revsheet_create_database_tables();
    }
    if ( false === get_option( 'revsheet_settings' ) && function_exists( 'revsheet_get_defaults' ) ) {
        add_option( 'revsheet_settings', revsheet_get_defaults() );
    }
    update_option( 'revsheet_version', REVSHEET_VERSION );
}
register_activation_hook( __FILE__, 'revsheet_activate_plugin' );
