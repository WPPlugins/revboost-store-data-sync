<?php
/**
 * Header Section for RevBoost Store Data Sync Settings
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$page = isset( $active_page ) ? $active_page : 'tasks';
?>
<div class="revsheet-settings-header">
    <div class="revsheet-header-left">
        <div class="revsheet-logo-badge">
            <img src="<?php echo esc_url( REVSHEET_PUBLIC . 'org-assets/icon.svg' ); ?>" alt="<?php esc_attr_e( 'RevBoost Store Data Sync', 'revboost-store-data-sync' ); ?>" class="revsheet-header-logo-img">
        </div>
        <div class="revsheet-title-group">
            <div class="revsheet-title-row">
                <span class="revsheet-header-title">
                    <?php
                    if ( 'import' === $page ) {
                        esc_html_e( 'Universal Sheet Importer', 'revboost-store-data-sync' );
                    } elseif ( 'google-api' === $page ) {
                        esc_html_e( 'Google API Credentials', 'revboost-store-data-sync' );
                    } elseif ( 'logs' === $page ) {
                        esc_html_e( 'Sync Logs & History', 'revboost-store-data-sync' );
                    } elseif ( 'docs' === $page ) {
                        esc_html_e( 'Documentation & Field Guide', 'revboost-store-data-sync' );
                    } elseif ( 'settings' === $page ) {
                        esc_html_e( 'Settings & Maintenance', 'revboost-store-data-sync' );
                    } elseif ( 'support' === $page ) {
                        esc_html_e( 'Help & Support Center', 'revboost-store-data-sync' );
                    } else {
                        esc_html_e( 'RevBoost Store Data Sync for Google Sheets', 'revboost-store-data-sync' );
                    }
                    ?>
                </span>
                <span class="revsheet-version">v<?php echo esc_html( REVSHEET_VERSION ); ?></span>
                <span class="revsheet-badge-realtime"><span class="revsheet-pulse-dot"></span> <?php esc_html_e( 'Real-time Engine', 'revboost-store-data-sync' ); ?></span>
            </div>
            <p class="revsheet-tagline">
                <?php
                if ( 'import' === $page ) {
                    esc_html_e( 'Directly import products, stock, prices, or orders from ANY external Google Sheet into your store with smart column mapping', 'revboost-store-data-sync' );
                } elseif ( 'google-api' === $page ) {
                    esc_html_e( 'Manage Google Cloud Service Accounts and JSON keys for seamless sync authentication', 'revboost-store-data-sync' );
                } elseif ( 'logs' === $page ) {
                    esc_html_e( 'Audit trail of all changes synced from Google Sheets to WordPress with previous value backups and single-click restore', 'revboost-store-data-sync' );
                } elseif ( 'docs' === $page ) {
                    esc_html_e( 'Field editability matrix, syntax guidelines, bulk quota limits, and two-way sync architecture reference', 'revboost-store-data-sync' );
                } elseif ( 'settings' === $page ) {
                    esc_html_e( 'System performance configuration, batch throttling, and real-time audit logs', 'revboost-store-data-sync' );
                } elseif ( 'support' === $page ) {
                    esc_html_e( 'Step-by-step setup guides, trigger configurations, FAQs, and dedicated 1-on-1 support for SheetSync', 'revboost-store-data-sync' );
                } else {
                    esc_html_e( 'Multi-Sheet Realtime Sync, Two-Way Automation, and Data Export for WooCommerce & WordPress', 'revboost-store-data-sync' );
                }
                ?>
            </p>
        </div>
    </div>
    <div class="revsheet-header-nav-tabs" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; width: 100%; border-top: 1px solid #f1f5f9; padding-top: 14px;">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revboost-store-data-sync' ) ); ?>" class="button <?php echo 'tasks' === $page ? 'button-primary' : 'button-secondary'; ?>">
            <span class="dashicons dashicons-list-view" style="vertical-align: middle; margin-top: -2px;"></span>
            <?php esc_html_e( 'Sync Tasks', 'revboost-store-data-sync' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-import' ) ); ?>" class="button <?php echo 'import' === $page ? 'button-primary' : 'button-secondary'; ?>">
            <span class="dashicons dashicons-upload" style="vertical-align: middle; margin-top: -2px;"></span>
            <?php esc_html_e( 'Sheet Importer', 'revboost-store-data-sync' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-google-api' ) ); ?>" class="button <?php echo 'google-api' === $page ? 'button-primary' : 'button-secondary'; ?>">
            <span class="dashicons dashicons-cloud" style="vertical-align: middle; margin-top: -2px;"></span>
            <?php esc_html_e( 'Google Credentials', 'revboost-store-data-sync' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-logs' ) ); ?>" class="button <?php echo 'logs' === $page ? 'button-primary' : 'button-secondary'; ?>">
            <span class="dashicons dashicons-backup" style="vertical-align: middle; margin-top: -2px;"></span>
            <?php esc_html_e( 'Sync Logs', 'revboost-store-data-sync' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-settings' ) ); ?>" class="button <?php echo 'settings' === $page ? 'button-primary' : 'button-secondary'; ?>">
            <span class="dashicons dashicons-admin-generic" style="vertical-align: middle; margin-top: -2px;"></span>
            <?php esc_html_e( 'Settings', 'revboost-store-data-sync' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-docs' ) ); ?>" class="button <?php echo in_array( $page, [ 'docs', 'support' ], true ) ? 'button-primary' : 'button-secondary'; ?>">
            <span class="dashicons dashicons-book" style="vertical-align: middle; margin-top: -2px;"></span>
            <?php esc_html_e( 'Docs & Support', 'revboost-store-data-sync' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-compare' ) ); ?>" class="button <?php echo 'compare' === $page ? 'button-primary' : 'button-secondary'; ?>" style="<?php echo 'compare' !== $page ? 'color: #7c3aed; border-color: #ddd6fe; background: #faf5ff;' : ''; ?>">
            <span class="dashicons dashicons-star-filled" style="vertical-align: middle; margin-top: -2px; color: #f59e0b;"></span>
            <?php esc_html_e( 'Comparison Feature', 'revboost-store-data-sync' ); ?>
        </a>
        <?php $revsheet_video_tutorial_url = function_exists( 'revsheet_get_video_tutorial_url' ) ? revsheet_get_video_tutorial_url() : '#'; ?>
        <a href="<?php echo esc_url( $revsheet_video_tutorial_url ); ?>" <?php echo '#' !== $revsheet_video_tutorial_url ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="button button-secondary revsheet-nav-video-tutorial" style="color: #dc2626; border-color: #fecaca; background: #fef2f2;">
            <span class="dashicons dashicons-video-alt3" style="vertical-align: middle; margin-top: -2px; color: #dc2626;"></span>
            <?php esc_html_e( 'Video Tutorial', 'revboost-store-data-sync' ); ?>
        </a>
    </div>
</div>
