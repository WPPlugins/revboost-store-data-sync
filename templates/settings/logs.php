<?php
/**
 * Activity & Logs Tab for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="logs" class="revsheet-tab-content">
    <div class="revsheet-card revsheet-table-card">
        <div class="revsheet-card-header">
            <div class="revsheet-card-header-left">
                <h2><?php esc_html_e( 'Real-time Activity & Sync Audit Logs', 'revboost-store-data-sync' ); ?></h2>
                <span class="revsheet-card-subtitle"><?php esc_html_e( 'Monitor live sync events, Webhook payloads, batch imports, and system status.', 'revboost-store-data-sync' ); ?></span>
            </div>
            <div class="revsheet-card-header-right">
                <button type="button" class="button button-secondary" id="revsheet-btn-clear-logs">
                    <span class="dashicons dashicons-trash"></span>
                    <?php esc_html_e( 'Clear Logs', 'revboost-store-data-sync' ); ?>
                </button>
                <button type="button" class="button button-secondary" id="revsheet-btn-refresh-logs">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e( 'Refresh', 'revboost-store-data-sync' ); ?>
                </button>
            </div>
        </div>

        <div class="revsheet-table-responsive">
            <table class="revsheet-data-table revsheet-logs-table">
                <thead>
                    <tr>
                        <th style="width: 15%;"><?php esc_html_e( 'Timestamp', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 25%;"><?php esc_html_e( 'Task & Trigger Type', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 15%;"><?php esc_html_e( 'Status', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 15%;"><?php esc_html_e( 'Rows Processed', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 12%;"><?php esc_html_e( 'Duration', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 18%; text-align: right;"><?php esc_html_e( 'Details', 'revboost-store-data-sync' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>2026-10-03 10:58:12</code></td>
                        <td>
                            <strong>WooCommerce Live Products</strong>
                            <span class="revsheet-log-sub">Apps Script onEdit Webhook (Row 24)</span>
                        </td>
                        <td><span class="revsheet-status-tag tag-success">Success</span></td>
                        <td>1 item updated (SKU: BP-902)</td>
                        <td>0.34s</td>
                        <td style="text-align: right;">
                            <button type="button" class="button button-small"><?php esc_html_e( 'Payload', 'revboost-store-data-sync' ); ?></button>
                        </td>
                    </tr>
                    <tr>
                        <td><code>2026-10-03 10:45:00</code></td>
                        <td>
                            <strong>Live Visitor & Traffic Data</strong>
                            <span class="revsheet-log-sub">Scheduled Batch Push</span>
                        </td>
                        <td><span class="revsheet-status-tag tag-success">Success</span></td>
                        <td>120 visitor records appended</td>
                        <td>1.12s</td>
                        <td style="text-align: right;">
                            <button type="button" class="button button-small"><?php esc_html_e( 'Payload', 'revboost-store-data-sync' ); ?></button>
                        </td>
                    </tr>
                    <tr>
                        <td><code>2026-10-03 10:12:44</code></td>
                        <td>
                            <strong>WooCommerce Realtime Orders</strong>
                            <span class="revsheet-log-sub">Hook: woocommerce_new_order (#10482)</span>
                        </td>
                        <td><span class="revsheet-status-tag tag-success">Success</span></td>
                        <td>1 new row appended (Sheet: Store_Orders)</td>
                        <td>0.48s</td>
                        <td style="text-align: right;">
                            <button type="button" class="button button-small"><?php esc_html_e( 'Payload', 'revboost-store-data-sync' ); ?></button>
                        </td>
                    </tr>
                    <tr>
                        <td><code>2026-10-03 02:00:15</code></td>
                        <td>
                            <strong>WordPress Posts & Articles Sync</strong>
                            <span class="revsheet-log-sub">Hook: publish_post (#312)</span>
                        </td>
                        <td><span class="revsheet-status-tag tag-success">Success</span></td>
                        <td>1 new row appended (Sheet: Content_Calendar)</td>
                        <td>0.31s</td>
                        <td style="text-align: right;">
                            <button type="button" class="button button-small"><?php esc_html_e( 'Payload', 'revboost-store-data-sync' ); ?></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
