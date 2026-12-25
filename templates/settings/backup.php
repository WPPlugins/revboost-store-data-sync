<?php
/**
 * Manual Backup & Restore Tab for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$credentials = revsheet_get_credentials();
?>
<div id="backup" class="revsheet-tab-content">
    <div class="revsheet-card">
        <div class="revsheet-card-header">
            <div class="revsheet-card-header-left">
                <h2><?php esc_html_e( 'Manual Backup & On-Demand Sheet Restore', 'revboost-store-data-sync' ); ?></h2>
                <span class="revsheet-card-subtitle"><?php esc_html_e( 'No automatic triggers or cron jobs. Back up your store data to Google Sheets whenever you wish, and import/fetch rows back into WordPress anytime.', 'revboost-store-data-sync' ); ?></span>
            </div>
            <div class="revsheet-card-header-right">
                <span class="revsheet-status-pill status-connected">
                    <span class="revsheet-dot-pulse-green"></span>
                    <?php esc_html_e( 'On-Demand Engine Ready', 'revboost-store-data-sync' ); ?>
                </span>
            </div>
        </div>

        <!-- 2-Column Action Hub: One-Click Backup vs One-Click Import/Fetch -->
        <div class="revsheet-grid-2col" style="margin-top: 20px;">
            
            <!-- Left Card: Push Backup to Sheet -->
            <div class="revsheet-card revsheet-inner-card" style="border-left: 4px solid var(--rev-sheet-green);">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div class="revsheet-card-icon card-icon-order" style="background: var(--rev-sheet-green-light); color: var(--rev-sheet-green);">
                        <span class="dashicons dashicons-database-export"></span>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 16px; color: var(--rev-slate-900);"><?php esc_html_e( '1. Push Backup to Google Sheet', 'revboost-store-data-sync' ); ?></h3>
                        <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'WordPress ➔ Google Sheet (On-Demand Snapshot)', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </div>
                <p class="description">
                    <?php esc_html_e( 'Export a full snapshot of your chosen data directly into Google Sheet. Perfect before updating plugins or running bulk edits.', 'revboost-store-data-sync' ); ?>
                </p>

                <div class="revsheet-form-group" style="margin-top: 14px;">
                    <label class="revsheet-label"><?php esc_html_e( 'Select Data to Back Up', 'revboost-store-data-sync' ); ?></label>
                    <select id="revsheet-backup-source-type" class="revsheet-select">
                        <option value="product"><?php esc_html_e( 'WooCommerce Products (SKU, Stock, Prices, Categories)', 'revboost-store-data-sync' ); ?></option>
                        <option value="post"><?php esc_html_e( 'WordPress Posts & Pages (Titles, Content, Authors)', 'revboost-store-data-sync' ); ?></option>
                        <option value="order"><?php esc_html_e( 'WooCommerce Orders & Customer Details', 'revboost-store-data-sync' ); ?></option>
                        <option value="user"><?php esc_html_e( 'WordPress Users & Registered Accounts', 'revboost-store-data-sync' ); ?></option>
                    </select>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label"><?php esc_html_e( 'Google Spreadsheet Destination', 'revboost-store-data-sync' ); ?></label>
                    <input type="text" id="revsheet-backup-sheet-name" class="regular-text revsheet-input" value="" placeholder="Spreadsheet Name or ID">
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Target sheet tab will be named automatically based on your data type.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <div style="margin-top: 16px;">
                    <button type="button" class="button button-primary button-large" id="revsheet-btn-run-manual-backup">
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                        <?php esc_html_e( 'Backup to Google Sheet Now', 'revboost-store-data-sync' ); ?>
                    </button>
                    <span id="revsheet-manual-backup-status" class="revsheet-inline-status" style="margin-left: 10px;"></span>
                </div>

                <!-- Backup Progress Bar -->
                <div class="revsheet-sync-progress-box" id="revsheet-manual-backup-progress" style="display: none; margin-top: 15px;">
                    <div class="revsheet-progress-header">
                        <span class="revsheet-progress-status-title">
                            <span class="dashicons dashicons-update revsheet-spin"></span>
                            <?php esc_html_e( 'Writing snapshot to Google Sheet...', 'revboost-store-data-sync' ); ?>
                        </span>
                        <span class="revsheet-progress-percentage" id="revsheet-manual-backup-pct">0%</span>
                    </div>
                    <div class="revsheet-progress-bar-track">
                        <div class="revsheet-progress-bar-fill" id="revsheet-manual-backup-fill" style="width: 0%;"></div>
                    </div>
                </div>
            </div>

            <!-- Right Card: Import / Fetch from Sheet -->
            <div class="revsheet-card revsheet-inner-card" style="border-left: 4px solid var(--rev-primary);">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <div class="revsheet-card-icon card-icon-product" style="background: var(--rev-primary-light); color: var(--rev-primary);">
                        <span class="dashicons dashicons-download"></span>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 16px; color: var(--rev-slate-900);"><?php esc_html_e( '2. Import / Fetch from Google Sheet', 'revboost-store-data-sync' ); ?></h3>
                        <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Google Sheet ➔ WordPress (One-Click Restore)', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </div>
                <p class="description">
                    <?php esc_html_e( 'Fetch data from your Google Sheet and restore or update your WordPress database with the latest changes made in the sheet cells.', 'revboost-store-data-sync' ); ?>
                </p>

                <div class="revsheet-form-group" style="margin-top: 14px;">
                    <label class="revsheet-label"><?php esc_html_e( 'Data Type to Restore / Import', 'revboost-store-data-sync' ); ?></label>
                    <select id="revsheet-restore-source-type" class="revsheet-select">
                        <option value="product"><?php esc_html_e( 'WooCommerce Products (Restore Prices, Stock, SKU)', 'revboost-store-data-sync' ); ?></option>
                        <option value="post"><?php esc_html_e( 'WordPress Posts & Pages', 'revboost-store-data-sync' ); ?></option>
                        <option value="user"><?php esc_html_e( 'WordPress Users & Meta', 'revboost-store-data-sync' ); ?></option>
                    </select>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label"><?php esc_html_e( 'Source Spreadsheet ID or URL', 'revboost-store-data-sync' ); ?></label>
                    <input type="text" id="revsheet-restore-sheet-id" class="regular-text revsheet-input" value="" placeholder="Google Spreadsheet ID or URL">
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Tab name: Products (Starts at row 2)', 'revboost-store-data-sync' ); ?></span>
                </div>

                <div style="margin-top: 16px;">
                    <button type="button" class="button button-primary button-large" id="revsheet-btn-run-manual-restore" style="background: var(--rev-primary);">
                        <span class="dashicons dashicons-download"></span>
                        <?php esc_html_e( 'Import / Fetch from Sheet to WP', 'revboost-store-data-sync' ); ?>
                    </button>
                    <span id="revsheet-manual-restore-status" class="revsheet-inline-status" style="margin-left: 10px;"></span>
                </div>

                <!-- Restore Progress Bar -->
                <div class="revsheet-sync-progress-box" id="revsheet-manual-restore-progress" style="display: none; margin-top: 15px;">
                    <div class="revsheet-progress-header">
                        <span class="revsheet-progress-status-title">
                            <span class="dashicons dashicons-update revsheet-spin"></span>
                            <?php esc_html_e( 'Reading sheet rows and updating site...', 'revboost-store-data-sync' ); ?>
                        </span>
                        <span class="revsheet-progress-percentage" id="revsheet-manual-restore-pct">0%</span>
                    </div>
                    <div class="revsheet-progress-bar-track">
                        <div class="revsheet-progress-bar-fill" id="revsheet-manual-restore-fill" style="width: 0%; background: var(--rev-primary);"></div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Saved Backup Sheets Archive Table -->
        <div class="revsheet-card revsheet-inner-card" style="margin-top: 24px; padding: 0; overflow: hidden;">
            <div class="revsheet-card-header" style="background: var(--rev-slate-50);">
                <div class="revsheet-card-header-left">
                    <h3 style="margin: 0; font-size: 15px; color: var(--rev-slate-800);">
                        <span class="dashicons dashicons-portfolio"></span>
                        <?php esc_html_e( 'Saved Backup Sheets & Snapshot Archives', 'revboost-store-data-sync' ); ?>
                    </h3>
                    <span class="revsheet-card-subtitle"><?php esc_html_e( 'Manage your on-demand backup sheets. Click "Backup Now" to update the sheet or "Import / Fetch" to restore to site.', 'revboost-store-data-sync' ); ?></span>
                </div>
            </div>

            <div class="revsheet-table-responsive">
                <table class="revsheet-data-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;"><?php esc_html_e( 'Data Type', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 30%;"><?php esc_html_e( 'Connected Google Sheet & Tab', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 15%;"><?php esc_html_e( 'Last Backup', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 12%;"><?php esc_html_e( 'Total Rows', 'revboost-store-data-sync' ); ?></th>
                            <th style="width: 18%; text-align: right;"><?php esc_html_e( 'Manual Actions', 'revboost-store-data-sync' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $all_backup_tasks = array_filter( revsheet_get_tasks(), function( $t ) {
                            return ( isset( $t['direction'] ) && 'backup' === $t['direction'] );
                        } );

                        if ( empty( $all_backup_tasks ) ) : ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 36px 20px; color: var(--rev-slate-500);">
                                    <div style="width: 44px; height: 44px; margin: 0 auto 10px; background: var(--rev-slate-100); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--rev-slate-400);">
                                        <span class="dashicons dashicons-database" style="font-size: 22px; width: 22px; height: 22px;"></span>
                                    </div>
                                    <div style="font-weight: 600; font-size: 13px; color: var(--rev-slate-700);"><?php esc_html_e( 'No Backup Feeds Configured', 'revboost-store-data-sync' ); ?></div>
                                    <div style="font-size: 12px; margin-top: 3px; color: var(--rev-slate-400);"><?php esc_html_e( 'Use the form above to run a backup or create a backup task in the Sheet Sync Tasks tab.', 'revboost-store-data-sync' ); ?></div>
                                </td>
                            </tr>
                        <?php else :
                            foreach ( $all_backup_tasks as $btask ) :
                                $b_src        = ! empty( $btask['source'] ) ? $btask['source'] : 'product';
                                $b_sheet_id   = ! empty( $btask['spreadsheet_id'] ) ? $btask['spreadsheet_id'] : '';
                                $b_sheet_url  = ! empty( $btask['spreadsheet_url'] ) ? $btask['spreadsheet_url'] : ( $b_sheet_id ? 'https://docs.google.com/spreadsheets/d/' . $b_sheet_id . '/edit' : '#' );
                                $b_tab_name   = ! empty( $btask['tab_name'] ) ? $btask['tab_name'] : 'Sheet1';
                                $b_last_sync  = ! empty( $btask['last_sync'] ) ? $btask['last_sync'] : '';
                                $b_rows       = ! empty( $btask['synced_count'] ) ? intval( $btask['synced_count'] ) : 0;
                                $b_name       = ! empty( $btask['name'] ) ? $btask['name'] : ucfirst( $b_src ) . ' Backup';
                        ?>
                            <tr>
                                <td>
                                    <div class="revsheet-task-title-cell">
                                        <div class="revsheet-type-icon type-icon-<?php echo esc_attr( $b_src ); ?>">
                                            <span class="dashicons dashicons-database"></span>
                                        </div>
                                        <div>
                                            <strong><?php echo esc_html( $b_name ); ?></strong>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ( $b_sheet_id ) : ?>
                                        <a href="<?php echo esc_url( $b_sheet_url ); ?>" target="_blank" class="revsheet-link-sheet">
                                            <span class="dashicons dashicons-external"></span>
                                            <strong><?php echo esc_html( substr( $b_sheet_id, 0, 16 ) . '...' ); ?></strong>
                                        </a>
                                        <span class="revsheet-tab-chip" style="display: block;">
                                            <span class="dashicons dashicons-media-text"></span>
                                            <?php
                                            /* translators: %s: tab name */
                                            $b_tab_text = sprintf( __( 'Tab: %s', 'revboost-store-data-sync' ), $b_tab_name );
                                            echo esc_html( $b_tab_text );
                                            ?>
                                        </span>
                                    <?php else : ?>
                                        <span style="color: var(--rev-slate-400);"><?php esc_html_e( 'Not connected', 'revboost-store-data-sync' ); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="revsheet-time-badge time-neutral">
                                        <span class="dashicons dashicons-clock"></span>
                                        <?php
                                        if ( ! empty( $b_last_sync ) ) {
                                            $ts = strtotime( $b_last_sync );
                                            if ( time() - $ts < 120 ) {
                                                esc_html_e( 'Just now', 'revboost-store-data-sync' );
                                            } else {
                                                /* translators: %s: human-readable time difference */
                                                $b_time_diff_str = sprintf( __( '%s ago', 'revboost-store-data-sync' ), human_time_diff( $ts ) );
                                                echo esc_html( $b_time_diff_str );
                                            }
                                        } else {
                                            esc_html_e( 'Never', 'revboost-store-data-sync' );
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td><strong><?php echo esc_html( number_format_i18n( $b_rows ) ); ?> <?php esc_html_e( 'rows', 'revboost-store-data-sync' ); ?></strong></td>
                                <td style="text-align: right;">
                                    <div class="revsheet-row-actions">
                                        <button type="button" class="button button-small revsheet-btn-action-sync revsheet-btn-table-backup" data-task-id="<?php echo esc_attr( $btask['id'] ); ?>" title="<?php esc_attr_e( 'Push Backup to Sheet Now', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-arrow-right-alt"></span>
                                            <?php esc_html_e( 'Backup', 'revboost-store-data-sync' ); ?>
                                        </button>
                                        <button type="button" class="button button-small revsheet-btn-table-restore" data-task-id="<?php echo esc_attr( $btask['id'] ); ?>" title="<?php esc_attr_e( 'Import / Fetch from Sheet to WP', 'revboost-store-data-sync' ); ?>" style="color: var(--rev-primary); border-color: var(--rev-primary-light);">
                                            <span class="dashicons dashicons-download"></span>
                                            <?php esc_html_e( 'Import / Fetch', 'revboost-store-data-sync' ); ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php
                            endforeach;
                        endif;
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
