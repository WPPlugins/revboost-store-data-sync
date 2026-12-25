<?php
/**
 * Sync Logs & History Page Template for RevBoost Store Data Sync
 *
 * Displays audit log of all changes synced from Google Sheets into WordPress
 * with previous value backup and single-click restore functionality.
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$revsheet_active_addon = apply_filters( 'revsheet_check_active_addon', false );
$max_limit             = apply_filters( 'revsheet_max_change_logs_limit', 5 );
$total_count           = function_exists( 'revsheet_get_change_logs_count' ) ? revsheet_get_change_logs_count() : 0;
$fetch_limit           = ( 0 === $max_limit ) ? 250 : $max_limit;
$logs                  = function_exists( 'revsheet_get_change_logs' ) ? revsheet_get_change_logs( $fetch_limit ) : [];

global $wpdb;
$stock_table     = $wpdb->prefix . 'revsheet_stock_requests';
$abandoned_table = $wpdb->prefix . 'revsheet_abandoned_checkouts';

// Ensure tables exist
if ( function_exists( 'revsheet_create_database_tables' ) ) {
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $stock_table ) ) !== $stock_table
        || $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $abandoned_table ) ) !== $abandoned_table ) {
        revsheet_create_database_tables();
    }
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab switch validated against allowlist.
$active_log_tab = isset( $_GET['log_tab'] ) ? sanitize_key( wp_unslash( $_GET['log_tab'] ) ) : 'changes';
if ( ! in_array( $active_log_tab, [ 'changes', 'stock_requests', 'abandoned_checkouts' ], true ) ) {
    $active_log_tab = 'changes';
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$stock_requests_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}revsheet_stock_requests" );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$abandoned_count      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}revsheet_abandoned_checkouts" );
?>

<div class="revsheet-logs-page-container">

    <!-- Sub-tabs Navigation -->
    <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-logs&log_tab=changes' ) ); ?>" class="button <?php echo 'changes' === $active_log_tab ? 'button-primary' : 'button-secondary'; ?>" style="display: inline-flex; align-items: center; gap: 6px;">
            <span class="dashicons dashicons-backup"></span>
            <span><?php esc_html_e( 'Change Logs', 'revboost-store-data-sync' ); ?></span>
            <span class="revsheet-pill" style="font-size: 11px; padding: 1px 7px; border-radius: 999px; background: rgba(0,0,0,0.12); color: inherit;"><?php echo intval( $total_count ); ?></span>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-logs&log_tab=stock_requests' ) ); ?>" class="button <?php echo 'stock_requests' === $active_log_tab ? 'button-primary' : 'button-secondary'; ?>" style="display: inline-flex; align-items: center; gap: 6px;">
            <span class="dashicons dashicons-bell"></span>
            <span><?php esc_html_e( 'Stock Requests (Back-in-Stock)', 'revboost-store-data-sync' ); ?></span>
            <span class="revsheet-pill" style="font-size: 11px; padding: 1px 7px; border-radius: 999px; background: rgba(0,0,0,0.12); color: inherit;"><?php echo intval( $stock_requests_count ); ?></span>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-logs&log_tab=abandoned_checkouts' ) ); ?>" class="button <?php echo 'abandoned_checkouts' === $active_log_tab ? 'button-primary' : 'button-secondary'; ?>" style="display: inline-flex; align-items: center; gap: 6px;">
            <span class="dashicons dashicons-cart"></span>
            <span><?php esc_html_e( 'Abandoned Checkouts', 'revboost-store-data-sync' ); ?></span>
            <span class="revsheet-pill" style="font-size: 11px; padding: 1px 7px; border-radius: 999px; background: rgba(0,0,0,0.12); color: inherit;"><?php echo intval( $abandoned_count ); ?></span>
        </a>
    </div>

    <?php if ( 'stock_requests' === $active_log_tab ) : ?>
        <?php
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $stock_rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}revsheet_stock_requests ORDER BY id DESC LIMIT 250", ARRAY_A );
        ?>
        <div class="revsheet-card revsheet-table-card">
            <div class="revsheet-card-header">
                <div class="revsheet-card-header-left">
                    <h2><?php esc_html_e( 'Back-in-Stock Customer Requests (Database)', 'revboost-store-data-sync' ); ?></h2>
                    <span class="revsheet-card-subtitle">
                        <?php
                        printf(
                            /* translators: %d: number of stock requests */
                            esc_html__( 'Showing %d saved WhatsApp stock request(s) from database.', 'revboost-store-data-sync' ),
                            count( $stock_rows )
                        );
                        ?>
                    </span>
                </div>
            </div>
            <div class="revsheet-table-responsive">
                <table class="wp-list-table widefat fixed striped revsheet-tasks-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;"><?php esc_html_e( 'ID', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 240px;"><?php esc_html_e( 'Product', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 150px;"><?php esc_html_e( 'WhatsApp Phone', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 150px;"><?php esc_html_e( 'Notify Action', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 110px;"><?php esc_html_e( 'Status', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 160px;"><?php esc_html_e( 'Requested Date', 'revboost-store-data-sync' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $stock_rows ) ) : ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 36px; color: #64748b;">
                                    <?php esc_html_e( 'No stock requests recorded in the database yet.', 'revboost-store-data-sync' ); ?>
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $stock_rows as $sr ) : ?>
                                <?php
                                $wa_info = class_exists( '\Revsheet\Column' ) && method_exists( '\Revsheet\Column', 'generate_stock_request_whatsapp_link' )
                                    ? \Revsheet\Column::generate_stock_request_whatsapp_link( $sr['phone'], $sr )
                                    : [ 'url' => '' ];
                                $sr_status = $sr['status'] ?? 'pending';
                                $sr_bg     = 'pending' === $sr_status ? '#fef3c7' : '#dcfce7';
                                $sr_color  = 'pending' === $sr_status ? '#b45309' : '#166534';
                                ?>
                                <tr>
                                    <td><strong>#<?php echo intval( $sr['id'] ); ?></strong></td>
                                    <td>
                                        <?php if ( ! empty( $sr['product_url'] ) ) : ?>
                                            <a href="<?php echo esc_url( $sr['product_url'] ); ?>" target="_blank" rel="noopener noreferrer" style="font-weight: 600; color: #0F9D58; text-decoration: none;">
                                                <?php echo esc_html( $sr['product_title'] ?: '#' . $sr['product_id'] ); ?>
                                            </a>
                                        <?php else : ?>
                                            <strong><?php echo esc_html( $sr['product_title'] ?: '#' . $sr['product_id'] ); ?></strong>
                                        <?php endif; ?>
                                        <?php if ( ! empty( $sr['product_sku'] ) ) : ?>
                                            <div style="font-size: 11px; color: #64748b;">SKU: <?php echo esc_html( $sr['product_sku'] ); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?php echo esc_html( $sr['phone'] ); ?></code></td>
                                    <td>
                                        <?php if ( ! empty( $wa_info['url'] ) ) : ?>
                                            <a href="<?php echo esc_url( $wa_info['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary button-small">
                                                💬 <?php esc_html_e( 'Notify WhatsApp', 'revboost-store-data-sync' ); ?>
                                            </a>
                                        <?php else : ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: <?php echo esc_attr( $sr_bg ); ?>; color: <?php echo esc_attr( $sr_color ); ?>;">
                                            <?php echo esc_html( ucfirst( $sr_status ) ); ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 12px; color: #475569;"><?php echo esc_html( $sr['created_at'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php elseif ( 'abandoned_checkouts' === $active_log_tab ) : ?>
        <?php
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $abandoned_rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}revsheet_abandoned_checkouts ORDER BY id DESC LIMIT 250", ARRAY_A );
        ?>
        <div class="revsheet-card revsheet-table-card">
            <div class="revsheet-card-header">
                <div class="revsheet-card-header-left">
                    <h2><?php esc_html_e( 'Abandoned Checkout Leads (Database)', 'revboost-store-data-sync' ); ?></h2>
                    <span class="revsheet-card-subtitle">
                        <?php
                        printf(
                            /* translators: %d: number of abandoned checkout records */
                            esc_html__( 'Showing %d saved checkout draft / abandoned lead(s) from database.', 'revboost-store-data-sync' ),
                            count( $abandoned_rows )
                        );
                        ?>
                    </span>
                </div>
            </div>
            <div class="revsheet-table-responsive">
                <table class="wp-list-table widefat fixed striped revsheet-tasks-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;"><?php esc_html_e( 'ID', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 160px;"><?php esc_html_e( 'Customer', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 180px;"><?php esc_html_e( 'Phone & Email', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 220px;"><?php esc_html_e( 'Cart Items', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 90px;"><?php esc_html_e( 'Total', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 140px;"><?php esc_html_e( 'Recovery Chat', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 110px;"><?php esc_html_e( 'Status', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 150px;"><?php esc_html_e( 'Updated Date', 'revboost-store-data-sync' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $abandoned_rows ) ) : ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 36px; color: #64748b;">
                                    <?php esc_html_e( 'No abandoned checkout leads recorded in the database yet.', 'revboost-store-data-sync' ); ?>
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $abandoned_rows as $ac ) : ?>
                                <?php
                                $wa_info = class_exists( '\Revsheet\Column' ) && method_exists( '\Revsheet\Column', 'generate_abandoned_cart_whatsapp_link' )
                                    ? \Revsheet\Column::generate_abandoned_cart_whatsapp_link( $ac['phone'], $ac )
                                    : [ 'url' => '' ];
                                $ac_status = $ac['status'] ?? 'in_progress';
                                $ac_bg     = 'completed' === $ac_status ? '#dcfce7' : ( 'abandoned' === $ac_status ? '#fee2e2' : '#fef3c7' );
                                $ac_color  = 'completed' === $ac_status ? '#166534' : ( 'abandoned' === $ac_status ? '#b91c1c' : '#b45309' );
                                ?>
                                <tr>
                                    <td><strong>#<?php echo intval( $ac['id'] ); ?></strong></td>
                                    <td>
                                        <strong><?php echo esc_html( $ac['customer_name'] ?: __( 'Guest', 'revboost-store-data-sync' ) ); ?></strong>
                                        <?php if ( ! empty( $ac['city'] ) ) : ?>
                                            <div style="font-size: 11px; color: #64748b;"><?php echo esc_html( $ac['city'] ); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( ! empty( $ac['phone'] ) ) : ?>
                                            <div><code><?php echo esc_html( $ac['phone'] ); ?></code></div>
                                        <?php endif; ?>
                                        <?php if ( ! empty( $ac['email'] ) ) : ?>
                                            <div style="font-size: 11.5px; color: #475569;"><?php echo esc_html( $ac['email'] ); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 12px;"><?php echo esc_html( $ac['cart_items'] ?: '—' ); ?></td>
                                    <td><strong><?php echo esc_html( $ac['cart_total'] ); ?></strong></td>
                                    <td>
                                        <?php if ( ! empty( $wa_info['url'] ) ) : ?>
                                            <a href="<?php echo esc_url( $wa_info['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary button-small">
                                                💬 <?php esc_html_e( 'Recover Chat', 'revboost-store-data-sync' ); ?>
                                            </a>
                                        <?php else : ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: <?php echo esc_attr( $ac_bg ); ?>; color: <?php echo esc_attr( $ac_color ); ?>;">
                                            <?php echo esc_html( ucfirst( str_replace( '_', ' ', $ac_status ) ) ); ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 12px; color: #475569;"><?php echo esc_html( $ac['updated_at'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else : ?>

    <!-- Notice Card -->
    <?php if ( ! $revsheet_active_addon ) : ?>
        <div class="revsheet-card" style="margin-bottom: 24px; background: #f8fafc; border-left: 4px solid #0F9D58;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 42px; height: 42px; border-radius: 10px; background: #e6f4ea; color: #0B8043; display: flex; align-items: center; justify-content: center;">
                        <span class="dashicons dashicons-backup" style="font-size: 22px; width: 22px; height: 22px;"></span>
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <strong style="font-size: 15px; color: #0f172a;"><?php esc_html_e( 'Change History & Rollback (Free Plan)', 'revboost-store-data-sync' ); ?></strong>
                            <span class="revsheet-pill" style="font-size: 11px; padding: 2px 8px; background: #e2e8f0; color: #334155; font-weight: 700; border-radius: 4px;">
                                <?php
                                printf(
                                    /* translators: %d: maximum updates limit */
                                    esc_html__( 'Last %d Updates', 'revboost-store-data-sync' ),
                                    intval( $max_limit )
                                );
                                ?>
                            </span>
                        </div>
                        <p style="margin: 4px 0 0; color: #475569; font-size: 13px;">
                            <?php
                            printf(
                                /* translators: %d: maximum updates limit */
                                esc_html__( 'You are viewing the last %d updates from Google Sheets. Every update saves the previous price and stock so you can restore changes at any time. Upgrade to Pro for unlimited audit logs, automated log clearing, and bulk restore.', 'revboost-store-data-sync' ),
                                intval( $max_limit )
                            );
                            ?>
                        </p>
                    </div>
                </div>
                <div>
                    <a href="https://revboostlab.com/revboost-store-data-sync" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background: #0F9D58; border-color: #0B8043; font-weight: 600; padding: 4px 16px; height: auto;">
                        <span class="dashicons dashicons-star-filled" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px; margin-right: 4px; color: #fde047;"></span>
                        <?php esc_html_e( 'Upgrade to Pro', 'revboost-store-data-sync' ); ?>
                    </a>
                </div>
            </div>
        </div>
    <?php else : ?>
        <?php do_action( 'revsheet_logs_page_pro_header' ); ?>
    <?php endif; ?>

    <!-- History Table Card -->
    <div class="revsheet-card revsheet-table-card">
        <div class="revsheet-card-header">
            <div class="revsheet-card-header-left">
                <h2><?php esc_html_e( 'Google Sheet Updates & Change Logs', 'revboost-store-data-sync' ); ?></h2>
                <span class="revsheet-card-subtitle">
                    <?php
                    printf(
                        /* translators: %d: number of logs */
                        esc_html__( 'Showing %d recorded changes. Click "Restore" on any row to revert the price or stock back to its value before the sheet edit.', 'revboost-store-data-sync' ),
                        count( $logs )
                    );
                    ?>
                </span>
            </div>
            <div class="revsheet-card-header-right">
                <button type="button" class="button button-secondary" id="revsheet-btn-clear-history-logs">
                    <span class="dashicons dashicons-trash"></span>
                    <?php esc_html_e( 'Clear Logs', 'revboost-store-data-sync' ); ?>
                </button>
                <button type="button" class="button button-secondary" id="revsheet-btn-refresh-history-logs">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e( 'Refresh', 'revboost-store-data-sync' ); ?>
                </button>
            </div>
        </div>

        <div class="revsheet-table-responsive">
            <table class="revsheet-data-table revsheet-history-table">
                <thead>
                    <tr>
                        <th style="width: 11%;"><?php esc_html_e( 'Timestamp', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 18%;"><?php esc_html_e( 'Item Modified', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 7%;"><?php esc_html_e( 'Type', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 11%;"><?php esc_html_e( 'Field Changed', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 13%;">
                            <?php esc_html_e( 'Previous Value (Backup)', 'revboost-store-data-sync' ); ?>
                            <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px; color: #64748b; cursor: help;" title="<?php esc_attr_e( 'Pre-edit backup value: The original store value before Google Sheet updated this field.', 'revboost-store-data-sync' ); ?>"></span>
                        </th>
                        <th style="width: 12%;"><?php esc_html_e( 'Updated Value (Sheet)', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 8%;"><?php esc_html_e( 'Status', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 20%; text-align: right;">
                            <?php esc_html_e( 'Action', 'revboost-store-data-sync' ); ?>
                            <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px; color: #64748b; cursor: help;" title="<?php esc_attr_e( 'Click "Restore Previous Price" to revert this field back to its pre-sheet backup value in WordPress.', 'revboost-store-data-sync' ); ?>"></span>
                        </th>
                    </tr>
                </thead>
                <tbody id="revsheet-history-table-body">
                    <?php if ( empty( $logs ) ) : ?>
                        <tr class="revsheet-empty-row">
                            <td colspan="8" style="text-align: center; padding: 48px 20px;">
                                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px;">
                                    <span class="dashicons dashicons-editor-ul" style="font-size: 38px; width: 38px; height: 38px; color: #94a3b8;"></span>
                                    <strong style="font-size: 15px; color: #475569;"><?php esc_html_e( 'No Google Sheet update logs recorded yet.', 'revboost-store-data-sync' ); ?></strong>
                                    <p style="margin: 0; color: #94a3b8; font-size: 13px; max-width: 480px;">
                                        <?php esc_html_e( 'When you edit prices, stock quantities, or statuses in your connected Google Sheet, the changes and previous backup values will appear here automatically with single-click restore.', 'revboost-store-data-sync' ); ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ( $logs as $entry ) :
                            $is_restored = ! empty( $entry['restored'] );
                            $item_link   = '';
                            if ( 'product' === $entry['item_type'] ) {
                                $item_link = get_edit_post_link( $entry['item_id'] );
                            } elseif ( 'order' === $entry['item_type'] ) {
                                $item_link = function_exists( 'wc_get_order' ) ? admin_url( 'post.php?post=' . intval( $entry['item_id'] ) . '&action=edit' ) : '';
                            } elseif ( 'post' === $entry['item_type'] ) {
                                $item_link = get_edit_post_link( $entry['item_id'] );
                            }
                        ?>
                            <tr id="revsheet-log-row-<?php echo esc_attr( $entry['id'] ); ?>" class="<?php echo $is_restored ? 'revsheet-row-restored' : ''; ?>">
                                <td>
                                    <div style="display: flex; flex-direction: column;">
                                        <code style="font-size: 11.5px;"><?php echo esc_html( $entry['created_at'] ); ?></code>
                                        <span style="font-size: 11px; color: #64748b; margin-top: 2px;">#<?php echo esc_html( $entry['id'] ); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <strong>
                                        <?php if ( ! empty( $item_link ) ) : ?>
                                            <a href="<?php echo esc_url( $item_link ); ?>" target="_blank" style="text-decoration: none; color: #0F9D58;">
                                                <?php
                                                /* translators: %s: item ID */
                                                echo esc_html( $entry['item_title'] ?: sprintf( __( 'Item #%s', 'revboost-store-data-sync' ), $entry['item_id'] ) );
                                                ?>
                                                <span class="dashicons dashicons-external" style="font-size: 12px; width: 12px; height: 12px; vertical-align: -1px;"></span>
                                            </a>
                                        <?php else : ?>
                                            <?php
                                            /* translators: %s: item ID */
                                            echo esc_html( $entry['item_title'] ?: sprintf( __( 'Item #%s', 'revboost-store-data-sync' ), $entry['item_id'] ) );
                                            ?>
                                        <?php endif; ?>
                                    </strong>
                                    <span class="revsheet-log-sub" style="display: block; font-size: 11px; color: #64748b;">ID: <?php echo esc_html( $entry['item_id'] ); ?> (<?php echo esc_html( $entry['source'] ); ?>)</span>
                                </td>
                                <td>
                                    <?php
                                    $type_color = '#0F9D58';
                                    $type_bg    = '#e6f4ea';
                                    if ( 'order' === $entry['item_type'] ) {
                                        $type_color = '#8b5cf6';
                                        $type_bg    = '#f5f3ff';
                                    } elseif ( 'post' === $entry['item_type'] ) {
                                        $type_color = '#10b981';
                                        $type_bg    = '#ecfdf5';
                                    }
                                    ?>
                                    <span class="revsheet-pill" style="font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700; text-transform: capitalize; background: <?php echo esc_attr( $type_bg ); ?>; color: <?php echo esc_attr( $type_color ); ?>;">
                                        <?php echo esc_html( $entry['item_type'] ); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: #334155; font-size: 13px;">
                                        <?php echo esc_html( ! empty( $entry['field_label'] ) ? $entry['field_label'] : $entry['field_name'] ); ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php
                                    $field_title = ! empty( $entry['field_label'] ) ? $entry['field_label'] : $entry['field_name'];
                                    $old_val_str = '' === $entry['old_value'] ? __( '(empty)', 'revboost-store-data-sync' ) : $entry['old_value'];
                                    $backup_tooltip = sprintf(
                                        /* translators: 1: field name, 2: old value */
                                        __( 'Backup of %1$s before Google Sheet changed it: %2$s', 'revboost-store-data-sync' ),
                                        $field_title,
                                        $old_val_str
                                    );
                                    ?>
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 4px; font-family: monospace; font-size: 12px; cursor: help;" title="<?php echo esc_attr( $backup_tooltip ); ?>">
                                        <span class="dashicons dashicons-backup" style="font-size: 13px; width: 13px; height: 13px; color: #64748b;"></span>
                                        <?php echo '' === $entry['old_value'] ? '<em>(empty)</em>' : esc_html( $entry['old_value'] ); ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="display: inline-block; padding: 3px 8px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 4px; font-family: monospace; font-size: 12px; font-weight: 600;" title="<?php esc_attr_e( 'Value updated from Google Sheet', 'revboost-store-data-sync' ); ?>">
                                        <?php echo '' === $entry['new_value'] ? '<em>(empty)</em>' : esc_html( $entry['new_value'] ); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="revsheet-status-tag-cell">
                                        <?php if ( $is_restored ) : ?>
                                            <span class="revsheet-status-tag" style="background: #e0e7ff; color: #4338ca;" title="<?php esc_attr_e( 'This field was restored to its pre-sheet backup value.', 'revboost-store-data-sync' ); ?>">
                                                <?php esc_html_e( 'Restored', 'revboost-store-data-sync' ); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="revsheet-status-tag tag-success" title="<?php esc_attr_e( 'Active change synced from Google Sheet.', 'revboost-store-data-sync' ); ?>">
                                                <?php esc_html_e( 'Updated', 'revboost-store-data-sync' ); ?>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <?php if ( $is_restored ) : ?>
                                        <?php
                                        $restored_tooltip = sprintf(
                                            /* translators: 1: field name, 2: restored value */
                                            __( 'Restored: This %1$s has been restored back to its pre-sheet backup value ("%2$s").', 'revboost-store-data-sync' ),
                                            $field_title,
                                            $old_val_str
                                        );
                                        ?>
                                        <button type="button" class="button button-small" disabled="disabled" style="opacity: 0.75; cursor: not-allowed;" title="<?php echo esc_attr( $restored_tooltip ); ?>">
                                            <span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px; color: #10b981;"></span>
                                            <?php esc_html_e( 'Restored', 'revboost-store-data-sync' ); ?>
                                        </button>
                                    <?php else : ?>
                                        <?php
                                        $btn_label = __( 'Restore Previous Price', 'revboost-store-data-sync' );
                                        if ( false !== strpos( strtolower( $entry['field_name'] ), 'stock' ) ) {
                                            $btn_label = __( 'Restore Previous Stock', 'revboost-store-data-sync' );
                                        } elseif ( 'status' === $entry['field_name'] ) {
                                            $btn_label = __( 'Restore Previous Status', 'revboost-store-data-sync' );
                                        } elseif ( false === strpos( strtolower( $entry['field_name'] ), 'price' ) ) {
                                            $btn_label = __( 'Restore Previous Value', 'revboost-store-data-sync' );
                                        }

                                        $restore_btn_tooltip = sprintf(
                                            /* translators: 1: field name, 2: old backup value */
                                            __( 'Click to restore pre-sheet backup: Reverts %1$s back to "%2$s" in WordPress and syncs back to Google Sheet.', 'revboost-store-data-sync' ),
                                            $field_title,
                                            $old_val_str
                                        );
                                        ?>
                                        <button type="button" class="button button-secondary button-small revsheet-btn-restore-log" data-id="<?php echo esc_attr( $entry['id'] ); ?>" data-item="<?php echo esc_attr( $entry['item_title'] ); ?>" data-field="<?php echo esc_attr( $field_title ); ?>" data-val="<?php echo esc_attr( $entry['old_value'] ); ?>" title="<?php echo esc_attr( $restore_btn_tooltip ); ?>">
                                            <span class="dashicons dashicons-undo" style="font-size: 13px; width: 13px; height: 13px; vertical-align: -1px; margin-right: 3px;"></span>
                                            <?php echo esc_html( $btn_label ); ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
