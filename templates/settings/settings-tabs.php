<?php
/**
 * Settings Sub-Tabs Navigation (Used ONLY on Settings page)
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$current_subtab = isset( $active_subtab ) ? $active_subtab : 'general';
?>
<div class="revsheet-tabs-wrapper revsheet-settings-subtabs">
    <div class="revsheet-tabs">
        <a href="#general" class="revsheet-tab active" data-tab="general">
            <span class="dashicons dashicons-admin-generic"></span>
            <?php esc_html_e( 'General Configuration', 'revboost-store-data-sync' ); ?>
        </a>
    </div>
</div>
