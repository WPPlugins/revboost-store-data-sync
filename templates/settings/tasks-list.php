<?php
/**
 * Tasks List Table for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$all_tasks              = revsheet_get_tasks();
$revsheet_active_addon  = apply_filters( 'revsheet_check_active_addon', false );
$is_tasks_limit_reached = ( ! $revsheet_active_addon && count( $all_tasks ) >= 1 );

// Dynamically calculate KPI statistics
$total_tasks      = count( $all_tasks );
$active_feeds     = 0;
$total_synced     = 0;
$connected_sheets = [];

foreach ( $all_tasks as $t ) {
    if ( ! empty( $t['status'] ) && 'active' === $t['status'] ) {
        $active_feeds++;
    }
    if ( ! empty( $t['synced_count'] ) ) {
        $total_synced += intval( $t['synced_count'] );
    }
    if ( ! empty( $t['spreadsheet_id'] ) ) {
        $connected_sheets[ $t['spreadsheet_id'] ] = true;
    }
}
$sheets_count = count( $connected_sheets );
?>
<div id="tasks" class="revsheet-tab-content active">
    <!-- Top KPI / Stat Badges -->
    <div class="revsheet-stats-grid">
        <div class="revsheet-stat-card">
            <div class="revsheet-stat-icon stat-icon-blue">
                <span class="dashicons dashicons-media-spreadsheet"></span>
            </div>
            <div class="revsheet-stat-data">
                <span class="revsheet-stat-value" id="revsheet-stat-sheets-count"><?php echo esc_html( $sheets_count ); ?></span>
                <span class="revsheet-stat-label"><?php esc_html_e( 'Connected Sheets', 'revboost-store-data-sync' ); ?></span>
            </div>
        </div>

        <div class="revsheet-stat-card">
            <div class="revsheet-stat-icon stat-icon-green">
                <span class="dashicons dashicons-update"></span>
            </div>
            <div class="revsheet-stat-data">
                <span class="revsheet-stat-value" id="revsheet-stat-active-feeds"><?php echo esc_html( $active_feeds ); ?></span>
                <span class="revsheet-stat-label"><?php esc_html_e( 'Active Real-time Feeds', 'revboost-store-data-sync' ); ?></span>
            </div>
        </div>

        <div class="revsheet-stat-card">
            <div class="revsheet-stat-icon stat-icon-purple">
                <span class="dashicons dashicons-database-export"></span>
            </div>
            <div class="revsheet-stat-data">
                <span class="revsheet-stat-value" id="revsheet-stat-total-synced"><?php echo esc_html( number_format_i18n( $total_synced ) ); ?></span>
                <span class="revsheet-stat-label"><?php esc_html_e( 'Total Records Synced', 'revboost-store-data-sync' ); ?></span>
            </div>
        </div>

        <div class="revsheet-stat-card">
            <div class="revsheet-stat-icon stat-icon-amber">
                <span class="dashicons dashicons-shield"></span>
            </div>
            <div class="revsheet-stat-data">
                <span class="revsheet-stat-value">100%</span>
                <span class="revsheet-stat-label"><?php esc_html_e( 'Sync Health & Uptime', 'revboost-store-data-sync' ); ?></span>
            </div>
        </div>
    </div>

    <!-- Table Action Bar -->
    <div class="revsheet-card revsheet-table-card">
        <div class="revsheet-card-header">
            <div class="revsheet-card-header-left">
                <h2><?php esc_html_e( 'Active Sheet Sync Tasks', 'revboost-store-data-sync' ); ?></h2>
                <span class="revsheet-card-subtitle"><?php esc_html_e( 'Manage all your multi-sheet realtime sync tasks, directions, and automated workflows.', 'revboost-store-data-sync' ); ?></span>
            </div>
            <div class="revsheet-card-header-right">
                <?php if ( $revsheet_active_addon || count( $all_tasks ) < 1 ) : ?>
                <button type="button" class="button button-primary revsheet-btn-create-trigger" id="revsheet-btn-new-feed">
                    <svg class="revsheet-btn-svg-icon" width="15" height="15" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M8 2.5V13.5M2.5 8H13.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span><?php esc_html_e( 'Create New Sheet Sync', 'revboost-store-data-sync' ); ?></span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ( ! $revsheet_active_addon ) : ?>
        <div class="revsheet-pro-notice-box" style="background: #fffdf6; border: 1px solid #f59e0b; padding: 14px 18px; border-radius: 8px; margin: 16px 24px 0 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 18px;">👑</span>
                <p style="margin: 0; font-size: 13.5px; color: #b45309; font-weight: 500; line-height: 1.5;">
                    <strong><?php esc_html_e( 'Available in Premium Extension:', 'revboost-store-data-sync' ); ?></strong>
                    <?php esc_html_e( 'Connect multiple Google Sheets simultaneously, multi-sheet mesh sync, full audit rollback, and automated cron sync.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>
            <?php if ( defined( 'REVSHEET_PREM_FILE' ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-premium-license' ) ); ?>" class="button button-primary" style="background: #7c3aed; border-color: #6d28d9; color: #fff; font-weight: 700; text-decoration: none; border-radius: 6px; padding: 6px 16px; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;">
                    <span>🔑</span> <?php esc_html_e( 'Activate License', 'revboost-store-data-sync' ); ?>
                </a>
            <?php else : ?>
                <a href="https://revboostlab.com/revboost-store-data-sync" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background: #f59e0b; border-color: #d97706; color: #fff; font-weight: 700; text-decoration: none; border-radius: 6px; padding: 6px 16px; font-size: 13px; display: inline-flex; align-items: center; gap: 5px;">
                    <span>👑</span> <?php esc_html_e( 'Get Premium', 'revboost-store-data-sync' ); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Filter & Search Bar -->
        <div class="revsheet-table-toolbar">
            <div class="revsheet-toolbar-left">
                <select class="revsheet-filter-select" id="revsheet-filter-type">
                    <option value="all"><?php esc_html_e( 'All Data Types', 'revboost-store-data-sync' ); ?></option>
                    <option value="product"><?php esc_html_e( 'Products', 'revboost-store-data-sync' ); ?></option>
                    <option value="order"><?php esc_html_e( 'Orders', 'revboost-store-data-sync' ); ?></option>
                    <option value="user"><?php esc_html_e( 'Users', 'revboost-store-data-sync' ); ?></option>
                    <option value="post"><?php esc_html_e( 'Posts', 'revboost-store-data-sync' ); ?></option>
                    <option value="visitor"><?php esc_html_e( 'Visitor Tracking', 'revboost-store-data-sync' ); ?></option>
                    <option value="abandoned_cart"><?php esc_html_e( 'Abandoned Leads (WhatsApp)', 'revboost-store-data-sync' ); ?></option>
                    <option value="stock_request"><?php esc_html_e( 'Stock Requests (WhatsApp)', 'revboost-store-data-sync' ); ?></option>
                </select>

                <select class="revsheet-filter-select" id="revsheet-filter-direction">
                    <option value="all"><?php esc_html_e( 'All Directions', 'revboost-store-data-sync' ); ?></option>
                    <option value="two_way"><?php esc_html_e( '2-Way Realtime', 'revboost-store-data-sync' ); ?></option>
                    <option value="wp_to_sheet"><?php esc_html_e( 'WP ➔ Google Sheet', 'revboost-store-data-sync' ); ?></option>
                    <option value="sheet_to_wp"><?php esc_html_e( 'Google Sheet ➔ WP', 'revboost-store-data-sync' ); ?></option>
                    <option value="backup"><?php esc_html_e( 'Backup: WP ➔ Google Sheet', 'revboost-store-data-sync' ); ?></option>
                </select>
            </div>

            <div class="revsheet-toolbar-right">
                <div class="revsheet-search-box">
                    <span class="dashicons dashicons-search"></span>
                    <input type="text" placeholder="<?php esc_attr_e( 'Search sheet tasks...', 'revboost-store-data-sync' ); ?>" id="revsheet-search-input">
                </div>
            </div>
        </div>

        <!-- Tasks Data Table -->
        <div class="revsheet-table-responsive">
            <table class="revsheet-data-table">
                <thead>
                    <tr>
                        <th style="width: 28%;"><?php esc_html_e( 'Task & Data Type', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 17%;"><?php esc_html_e( 'Sync Mode & Direction', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 25%;"><?php esc_html_e( 'Connected Google Sheet & Tab', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 10%; text-align: center;"><?php esc_html_e( 'Status', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 10%;"><?php esc_html_e( 'Last Sync', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 10%; text-align: right;"><?php esc_html_e( 'Actions', 'revboost-store-data-sync' ); ?></th>
                    </tr>
                </thead>
                <tbody id="revsheet-tasks-tbody">
                    <?php if ( empty( $all_tasks ) ) : ?>
                        <tr id="revsheet-no-tasks-row">
                            <td colspan="6" style="text-align: center; padding: 48px 20px;">
                                <div style="max-width: 440px; margin: 0 auto;">
                                    <div style="width: 54px; height: 54px; margin: 0 auto 14px; background: var(--rev-primary-50); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--rev-primary);">
                                        <span class="dashicons dashicons-media-spreadsheet" style="font-size: 26px; width: 26px; height: 26px;"></span>
                                    </div>
                                    <h3 style="margin: 0 0 6px; font-size: 16px; font-weight: 600; color: var(--rev-slate-800);"><?php esc_html_e( 'No Sheet Sync Tasks Yet', 'revboost-store-data-sync' ); ?></h3>
                                    <p style="margin: 0 0 18px; color: var(--rev-slate-500); font-size: 13px; line-height: 1.5;"><?php esc_html_e( 'Create your first Google Sheet synchronization feed with two-way realtime updates or automated backups.', 'revboost-store-data-sync' ); ?></p>
                                    <?php $revsheet_video_tutorial_url = function_exists( 'revsheet_get_video_tutorial_url' ) ? revsheet_get_video_tutorial_url() : '#'; ?>
                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; flex-wrap: wrap;">
                                        <button type="button" class="button button-primary revsheet-btn-create-trigger" id="revsheet-btn-empty-create">
                                            <span class="dashicons dashicons-plus-alt2" style="vertical-align: middle; margin-top: -2px;"></span>
                                            <?php esc_html_e( 'Create New Sheet Sync', 'revboost-store-data-sync' ); ?>
                                        </button>
                                        <a href="<?php echo esc_url( $revsheet_video_tutorial_url ); ?>" <?php echo '#' !== $revsheet_video_tutorial_url ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="button button-secondary revsheet-btn-video-tutorial" style="color: #dc2626; border-color: #fecaca; background: #fef2f2; display: inline-flex; align-items: center; gap: 5px;">
                                            <span class="dashicons dashicons-video-alt3" style="vertical-align: middle; margin-top: -1px; color: #dc2626;"></span>
                                            <?php esc_html_e( 'Watch Video Tutorial', 'revboost-store-data-sync' ); ?>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php 
                        $source_icons = [
                            'product'        => 'dashicons-cart',
                            'order'          => 'dashicons-clipboard',
                            'user'           => 'dashicons-admin-users',
                            'post'           => 'dashicons-admin-post',
                            'visitor'        => 'dashicons-visibility',
                            'abandoned_cart' => 'dashicons-undo',
                            'stock_request'  => 'dashicons-bell',
                        ];
                        $source_labels = [
                            'product'        => __( 'Products', 'revboost-store-data-sync' ),
                            'order'          => __( 'Orders', 'revboost-store-data-sync' ),
                            'user'           => __( 'Users', 'revboost-store-data-sync' ),
                            'post'           => __( 'Posts', 'revboost-store-data-sync' ),
                            'visitor'        => __( 'Visitors', 'revboost-store-data-sync' ),
                            'abandoned_cart' => __( 'Abandoned Leads', 'revboost-store-data-sync' ),
                            'stock_request'  => __( 'Stock Requests', 'revboost-store-data-sync' ),
                        ];

                        foreach ( $all_tasks as $task_id => $task ) : 
                            $src        = ! empty( $task['source'] ) ? $task['source'] : 'product';
                            $dir        = ! empty( $task['direction'] ) ? $task['direction'] : 'two_way';
                            $status     = ! empty( $task['status'] ) ? $task['status'] : 'active';
                            $icon_class = isset( $source_icons[ $src ] ) ? $source_icons[ $src ] : 'dashicons-media-spreadsheet';
                            $src_label  = isset( $source_labels[ $src ] ) ? $source_labels[ $src ] : ucfirst( $src );
                            $f_count    = ! empty( $task['mapping'] ) ? count( $task['mapping'] ) : ( ! empty( $task['fields_count'] ) ? intval( $task['fields_count'] ) : 8 );
                            $sheet_id   = ! empty( $task['spreadsheet_id'] ) ? $task['spreadsheet_id'] : '';
                            $sheet_url  = ! empty( $task['spreadsheet_url'] ) ? $task['spreadsheet_url'] : ( $sheet_id ? 'https://docs.google.com/spreadsheets/d/' . $sheet_id . '/edit#gid=0' : '#' );
                            $sheet_disp = ! empty( $sheet_id ) ? ( strlen( $sheet_id ) > 22 ? substr( $sheet_id, 0, 18 ) . '...' : $sheet_id ) : 'revboost-store-data-sync';
                            $tab_name   = ! empty( $task['tab_name'] ) ? $task['tab_name'] : 'Sheet1';
                            $synced_cnt = ! empty( $task['synced_count'] ) ? intval( $task['synced_count'] ) : 0;
                            $last_sync  = ! empty( $task['last_sync'] ) ? $task['last_sync'] : '';
                        ?>
                            <tr class="revsheet-task-row" data-task-id="<?php echo esc_attr( $task_id ); ?>" data-type="<?php echo esc_attr( $src ); ?>" data-direction="<?php echo esc_attr( $dir ); ?>">
                                <td>
                                    <div class="revsheet-task-title-cell">
                                        <div class="revsheet-type-icon type-icon-<?php echo esc_attr( $src ); ?>">
                                            <span class="dashicons <?php echo esc_attr( $icon_class ); ?>"></span>
                                        </div>
                                        <div class="revsheet-task-title-info">
                                            <strong class="revsheet-task-name"><?php echo esc_html( $task['name'] ); ?></strong>
                                            <span class="revsheet-task-sub">
                                                <span class="revsheet-badge badge-<?php echo esc_attr( $src ); ?>"><?php echo esc_html( $src_label ); ?></span>
                                                <span class="revsheet-field-count">
                                                    <?php
                                                    /* translators: %d: number of mapped fields */
                                                    $f_count_text = sprintf( __( '%d Fields Mapped', 'revboost-store-data-sync' ), absint( $f_count ) );
                                                    echo esc_html( $f_count_text );
                                                    ?>
                                                </span>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ( 'two_way' === $dir ) : ?>
                                        <span class="revsheet-direction-badge dir-two-way">
                                            <span class="dashicons dashicons-randomize"></span>
                                            <?php esc_html_e( '2-Way Realtime', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php esc_html_e( 'Apps Script onEdit Trigger Active', 'revboost-store-data-sync' ); ?></span>
                                    <?php elseif ( 'sheet_to_wp' === $dir ) : ?>
                                        <span class="revsheet-direction-badge dir-sheet-to-wp">
                                            <span class="dashicons dashicons-arrow-left-alt"></span>
                                            <?php esc_html_e( 'Sheet ➔ WordPress', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php esc_html_e( 'Direct Fetch / Import', 'revboost-store-data-sync' ); ?></span>
                                    <?php elseif ( 'backup' === $dir ) : ?>
                                        <span class="revsheet-direction-badge dir-backup">
                                            <span class="dashicons dashicons-database"></span>
                                            <?php esc_html_e( 'Backup: WP ➔ Sheet', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php esc_html_e( 'Cloud Snapshot & Disaster Recovery', 'revboost-store-data-sync' ); ?></span>
                                    <?php elseif ( 'visitor' === $src ) : 
                                        $filters_arr  = ! empty( $task['filters'] ) ? ( is_array( $task['filters'] ) ? $task['filters'] : json_decode( $task['filters'], true ) ) : [];
                                        $v_scope      = ! empty( $filters_arr['visitor_track_scope'] ) ? $filters_arr['visitor_track_scope'] : 'frontend';
                                        $scope_labels = [
                                            'frontend' => __( 'Frontend Only (Products, Shop, Pages)', 'revboost-store-data-sync' ),
                                            'admin'    => __( 'Dashboard Only (/wp-admin/)', 'revboost-store-data-sync' ),
                                            'both'     => __( 'Both Frontend & Dashboard', 'revboost-store-data-sync' ),
                                        ];
                                        $scope_desc   = isset( $scope_labels[ $v_scope ] ) ? $scope_labels[ $v_scope ] : ucfirst( $v_scope );
                                        /* translators: %s: visitor scope description */
                                        $scope_attr_title = sprintf( __( 'Scope: %s', 'revboost-store-data-sync' ), $scope_desc );
                                    ?>
                                        <span class="revsheet-direction-badge dir-wp-to-sheet" style="background: rgba(16, 185, 129, 0.1); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);" title="<?php echo esc_attr( $scope_attr_title ); ?>">
                                            <span class="dashicons dashicons-visibility"></span>
                                            <?php esc_html_e( 'Live Visitor Stream', 'revboost-store-data-sync' ); ?>
                                            <span class="revsheet-tooltip-wrap" style="margin-left: 4px;">
                                                <span class="revsheet-info-icon" style="font-size: 11px;">ⓘ</span>
                                                <span class="revsheet-tooltip-box">
                                                    <strong><?php esc_html_e( 'Visitor Collection Scope', 'revboost-store-data-sync' ); ?></strong>
                                                    <?php echo esc_html( $scope_desc ); ?>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php echo esc_html( $scope_desc ); ?></span>
                                    <?php elseif ( 'abandoned_cart' === $src ) : ?>
                                        <span class="revsheet-direction-badge dir-wp-to-sheet" style="background: rgba(245, 158, 11, 0.1); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.25);" title="<?php esc_attr_e( 'Checkout Drafts with WhatsApp Link', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-undo"></span>
                                            <?php esc_html_e( 'Abandoned Recovery', 'revboost-store-data-sync' ); ?>
                                            <span class="revsheet-badge-tag" style="background: #10b981; color: #fff; font-size: 9.5px; padding: 1px 5px; border-radius: 8px; margin-left: 4px;">WhatsApp</span>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php esc_html_e( 'Realtime Checkout Capture', 'revboost-store-data-sync' ); ?></span>
                                    <?php elseif ( 'stock_request' === $src ) : ?>
                                        <span class="revsheet-direction-badge dir-wp-to-sheet" style="background: rgba(16, 185, 129, 0.1); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);" title="<?php esc_attr_e( 'Out-of-Stock Alert Leads with WhatsApp Link', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-bell"></span>
                                            <?php esc_html_e( 'Back-in-Stock Alert', 'revboost-store-data-sync' ); ?>
                                            <span class="revsheet-badge-tag" style="background: #10b981; color: #fff; font-size: 9.5px; padding: 1px 5px; border-radius: 8px; margin-left: 4px;">WhatsApp</span>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php esc_html_e( 'Customer Restock Requests', 'revboost-store-data-sync' ); ?></span>
                                    <?php else : ?>
                                        <span class="revsheet-direction-badge dir-wp-to-sheet">
                                            <span class="dashicons dashicons-arrow-right-alt"></span>
                                            <?php esc_html_e( 'WP ➔ Google Sheet', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-trigger-sub"><?php esc_html_e( 'Instant Event Direct Push', 'revboost-store-data-sync' ); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="revsheet-sheet-target-info">
                                        <a href="<?php echo esc_url( $sheet_url ); ?>" target="_blank" rel="noopener noreferrer" class="revsheet-link-sheet" title="<?php esc_attr_e( 'Open in Google Sheets', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-external"></span>
                                            <strong><?php echo esc_html( $sheet_disp ); ?></strong>
                                        </a>
                                        <span class="revsheet-tab-chip">
                                            <span class="dashicons dashicons-media-text"></span>
                                            <?php
                                            /* translators: %s: tab name */
                                            $tab_name_text = sprintf( __( 'Tab: %s', 'revboost-store-data-sync' ), $tab_name );
                                            echo esc_html( $tab_name_text );
                                            ?>
                                        </span>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <label class="revsheet-switch">
                                        <input type="checkbox" class="revsheet-toggle-status" data-task-id="<?php echo esc_attr( $task_id ); ?>" <?php checked( $status, 'active' ); ?>>
                                        <span class="revsheet-slider round"></span>
                                    </label>
                                </td>
                                <td>
                                    <span class="revsheet-time-badge time-success task-last-sync-badge">
                                        <span class="dashicons dashicons-yes-alt"></span>
                                        <span class="last-sync-text">
                                            <?php 
                                            if ( ! empty( $last_sync ) ) {
                                                $ts = strtotime( $last_sync );
                                                if ( time() - $ts < 120 ) {
                                                    esc_html_e( 'Just now', 'revboost-store-data-sync' );
                                                } else {
                                                    /* translators: %s: human-readable time difference */
                                                    $task_time_ago = sprintf( __( '%s ago', 'revboost-store-data-sync' ), human_time_diff( $ts ) );
                                                    echo esc_html( $task_time_ago );
                                                }
                                            } else {
                                                esc_html_e( 'Ready', 'revboost-store-data-sync' );
                                            }
                                            ?>
                                        </span>
                                    </span>
                                    <span class="revsheet-rows-count task-synced-rows">
                                        <?php
                                        /* translators: %s: number of records */
                                        $synced_rows_text = sprintf( __( '%s records', 'revboost-store-data-sync' ), number_format_i18n( $synced_cnt ) );
                                        echo esc_html( $synced_rows_text );
                                        ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="revsheet-row-actions">
                                        <?php
                                        $pending_imports       = get_option( 'revsheet_pending_import_sync', [] );
                                        $pending_import_count  = ( is_array( $pending_imports ) && ! empty( $pending_imports[ $src ] ) ) ? intval( $pending_imports[ $src ] ) : 0;
                                        if ( 'visitor' !== $src ) :
                                            ?>
                                            <?php if ( $pending_import_count > 0 ) : ?>
                                                <span class="revsheet-pending-import-badge" style="display: inline-flex; align-items: center; gap: 4px; background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; border-radius: 999px; padding: 2px 8px; font-size: 11px; font-weight: 600; margin-right: 4px;" title="<?php esc_attr_e( 'You have newly imported records. Click Sync to push them to Google Sheets.', 'revboost-store-data-sync' ); ?>">
                                                    <?php
                                                    /* translators: %d: number of newly imported records */
                                                    echo esc_html( sprintf( __( 'New import (%d) — Sync', 'revboost-store-data-sync' ), $pending_import_count ) );
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                            <button type="button" class="button button-small revsheet-btn-action-sync" data-task-id="<?php echo esc_attr( $task_id ); ?>" data-type="<?php echo esc_attr( $src ); ?>" title="<?php esc_attr_e( 'Sync Now', 'revboost-store-data-sync' ); ?>"<?php echo $pending_import_count > 0 ? ' style="border-color: #f59e0b; background: #fffbeb; color: #92400e; font-weight: 600;"' : ''; ?>>
                                                <span class="dashicons dashicons-update"></span>
                                                <?php esc_html_e( 'Sync', 'revboost-store-data-sync' ); ?>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="button button-small revsheet-btn-action-edit" data-task-id="<?php echo esc_attr( $task_id ); ?>" title="<?php esc_attr_e( 'Edit Settings', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-edit"></span>
                                        </button>
                                        <button type="button" class="button button-small revsheet-btn-action-delete" data-task-id="<?php echo esc_attr( $task_id ); ?>" title="<?php esc_attr_e( 'Delete Task', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-trash"></span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Table Footer Pagination / Quick Summary -->
        <div class="revsheet-table-footer">
            <span class="revsheet-footer-text" id="revsheet-footer-task-count">
                <?php
                /* translators: 1: active tasks count, 2: total tasks count */
                $footer_text = sprintf( __( 'Showing %1$d active sheet sync tasks out of %2$d total', 'revboost-store-data-sync' ), absint( $active_feeds ), absint( $total_tasks ) );
                echo esc_html( $footer_text );
                ?>
            </span>
        </div>
    </div>

    <!-- Dedicated Real-time Batch Sync Modal Popup -->
    <div id="revsheet-sync-modal" class="revsheet-modal-backdrop" style="display: none;">
        <div class="revsheet-modal-content" style="max-width: 580px; border-radius: 12px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
            <div class="revsheet-modal-header" style="background: #0f172a; padding: 18px 24px;">
                <h3 style="display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; color: #fff; margin: 0;">
                    <span class="dashicons dashicons-update revsheet-spin" id="revsheet-modal-header-icon" style="color: #38bdf8; font-size: 20px; width: 20px; height: 20px;"></span>
                    <span id="revsheet-modal-title"><?php esc_html_e( 'Synchronizing with Google Sheet...', 'revboost-store-data-sync' ); ?></span>
                </h3>
                <button type="button" class="revsheet-modal-close" id="revsheet-close-sync-modal" style="color: #94a3b8; font-size: 24px; line-height: 1; border: none; background: transparent; cursor: pointer;">&times;</button>
            </div>
            <div class="revsheet-modal-body" style="padding: 24px; background: #ffffff;">
                
                <!-- Task Info Header Box -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                        <div>
                            <strong id="revsheet-sync-modal-task-name" style="font-size: 15px; color: #0f172a; display: block; margin-bottom: 4px;">Task Name</strong>
                            <span id="revsheet-sync-modal-task-badge" class="revsheet-badge" style="font-size: 11px; padding: 2px 8px;">Source</span>
                        </div>
                        <div style="text-align: right; font-size: 12px; color: #64748b;">
                            <span id="revsheet-sync-modal-tab-name" style="display: block; font-weight: 600; color: #334155;">Tab: Sheet1</span>
                            <a id="revsheet-sync-modal-sheet-link" href="#" target="_blank" rel="noopener noreferrer" style="color: #0F9D58; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 4px; margin-top: 2px;">
                                <span><?php esc_html_e( 'Open Google Sheet', 'revboost-store-data-sync' ); ?></span>
                                <span class="dashicons dashicons-external" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Animated Progress Bar -->
                <div style="margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                    <span id="revsheet-sync-modal-status-text" style="font-size: 13px; font-weight: 600; color: #334155;">
                        <?php esc_html_e( 'Initializing batch export...', 'revboost-store-data-sync' ); ?>
                    </span>
                    <span id="revsheet-sync-modal-percent-text" style="font-size: 15px; font-weight: 800; color: #0F9D58;">
                        0%
                    </span>
                </div>
                
                <div style="height: 14px; background: #e2e8f0; border-radius: 999px; overflow: hidden; position: relative; margin-bottom: 16px;">
                    <div id="revsheet-sync-modal-progress-bar" style="height: 100%; width: 0%; background: #0284c7; border-radius: 999px; transition: width 0.35s ease;"></div>
                </div>

                <!-- Real-time Activity Terminal / Log -->
                <div id="revsheet-sync-modal-log" style="background: #0f172a; color: #e2e8f0; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 12px; line-height: 1.6; padding: 12px 14px; border-radius: 8px; height: 90px; overflow-y: auto; border: 1px solid #1e293b;">
                    <div style="color: #38bdf8;">[Connecting] Connecting to Google Sheets API...</div>
                </div>

                <!-- Stats Counter Row -->
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 16px;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; text-align: center;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;"><?php esc_html_e( 'Total Records', 'revboost-store-data-sync' ); ?></div>
                        <div id="revsheet-sync-modal-stat-total" style="font-size: 18px; font-weight: 700; color: #0f172a; margin-top: 2px;">--</div>
                    </div>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 10px; text-align: center;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #166534; font-weight: 600;"><?php esc_html_e( 'Processed', 'revboost-store-data-sync' ); ?></div>
                        <div id="revsheet-sync-modal-stat-processed" style="font-size: 18px; font-weight: 700; color: #16a34a; margin-top: 2px;">0</div>
                    </div>
                    <div style="background: #e6f4ea; border: 1px solid #bfdbfe; border-radius: 8px; padding: 10px; text-align: center;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #1e40af; font-weight: 600;"><?php esc_html_e( 'Batch Size', 'revboost-store-data-sync' ); ?></div>
                        <div id="revsheet-sync-modal-stat-batch" style="font-size: 18px; font-weight: 700; color: #0284c7; margin-top: 2px;">50 rows</div>
                    </div>
                </div>

            </div>
            <div class="revsheet-modal-footer" style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
                <button type="button" class="button" id="revsheet-sync-modal-cancel-btn" style="height: 38px; padding: 0 16px; border-radius: 6px;">
                    <?php esc_html_e( 'Close', 'revboost-store-data-sync' ); ?>
                </button>
                <button type="button" class="button button-primary" id="revsheet-sync-modal-done-btn" style="height: 38px; padding: 0 20px; font-weight: 600; border-radius: 6px; display: none;">
                    <span class="dashicons dashicons-yes-alt" style="margin-top: 2px;"></span>
                    <?php esc_html_e( 'Done & Close', 'revboost-store-data-sync' ); ?>
                </button>
            </div>
        </div>
    </div>

    <?php if ( ! $revsheet_active_addon ) : ?>
    <!-- Pro Limit Popup Modal -->
    <div id="revsheet-pro-limit-modal" class="revsheet-modal-backdrop" style="display: none;">
        <div class="revsheet-modal-content" style="max-width: 520px; border-radius: 14px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35);">
            <div style="background: #1e293b; padding: 28px 24px 22px; color: #fff; text-align: center; position: relative;">
                <button type="button" class="revsheet-modal-close" id="revsheet-close-pro-limit-modal" style="position: absolute; top: 16px; right: 16px; color: #94a3b8; font-size: 24px; cursor: pointer; background: transparent; border: none; line-height: 1;">&times;</button>
                <div style="width: 56px; height: 56px; margin: 0 auto 12px; border-radius: 50%; background: #0F9D58; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 16px rgba(15, 157, 88, 0.4);">
                    <span class="dashicons dashicons-star-filled" style="font-size: 28px; width: 28px; height: 28px; color: #fde047;"></span>
                </div>
                <span class="revsheet-pill" style="font-size: 11px; padding: 3px 10px; background: rgba(253, 224, 71, 0.2); color: #fde047; font-weight: 800; border-radius: 20px; letter-spacing: 0.5px; border: 1px solid rgba(253, 224, 71, 0.4); text-transform: uppercase;">
                    <?php esc_html_e( 'Pro Feature', 'revboost-store-data-sync' ); ?>
                </span>
                <h3 style="margin: 12px 0 6px; font-size: 20px; font-weight: 700; color: #ffffff;">
                    <?php esc_html_e( 'Unlock Multiple Google Sheets Sync', 'revboost-store-data-sync' ); ?>
                </h3>
                <p style="margin: 0; color: #94a3b8; font-size: 13px; line-height: 1.5;">
                    <?php esc_html_e( 'Free plan allows syncing 1 Google Sheet. Upgrade to Pro to connect unlimited Google Sheets and automate multi-sheet workflows!', 'revboost-store-data-sync' ); ?>
                </p>
            </div>

            <div style="padding: 24px 28px; background: #ffffff;">
                <p style="margin: 0 0 16px; font-size: 13px; font-weight: 600; color: #334155;">
                    <?php esc_html_e( 'Everything you get with Pro:', 'revboost-store-data-sync' ); ?>
                </p>
                <ul style="margin: 0 0 24px; padding: 0; list-style: none;">
                    <li style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; font-size: 13px; color: #1e293b;">
                        <span class="dashicons dashicons-yes" style="color: #10b981; font-weight: bold; margin-top: 1px;"></span>
                        <span><strong><?php esc_html_e( 'Unlimited Google Sheets', 'revboost-store-data-sync' ); ?></strong> – <?php esc_html_e( 'Connect as many spreadsheets and tabs as you need.', 'revboost-store-data-sync' ); ?></span>
                    </li>
                    <li style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; font-size: 13px; color: #1e293b;">
                        <span class="dashicons dashicons-yes" style="color: #10b981; font-weight: bold; margin-top: 1px;"></span>
                        <span><strong><?php esc_html_e( 'Independent Feeds', 'revboost-store-data-sync' ); ?></strong> – <?php esc_html_e( 'Separate sheets for Products, Orders, Customers, and Posts.', 'revboost-store-data-sync' ); ?></span>
                    </li>
                    <li style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; font-size: 13px; color: #1e293b;">
                        <span class="dashicons dashicons-yes" style="color: #10b981; font-weight: bold; margin-top: 1px;"></span>
                        <span><strong><?php esc_html_e( 'Unlimited Change Backups', 'revboost-store-data-sync' ); ?></strong> – <?php esc_html_e( 'Instant single-click restore for prices and stock.', 'revboost-store-data-sync' ); ?></span>
                    </li>
                    <li style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; font-size: 13px; color: #1e293b;">
                        <span class="dashicons dashicons-yes" style="color: #10b981; font-weight: bold; margin-top: 1px;"></span>
                        <span><strong><?php esc_html_e( 'Background Sale & Stock Sync', 'revboost-store-data-sync' ); ?></strong> – <?php esc_html_e( 'Auto-syncs sold products and updated stock levels to Google Sheets via background cron.', 'revboost-store-data-sync' ); ?></span>
                    </li>
                </ul>

                <div style="display: flex; gap: 12px; align-items: center; justify-content: flex-end;">
                    <button type="button" class="button button-secondary" id="revsheet-btn-cancel-pro-limit" style="height: 38px; padding: 0 16px;">
                        <?php esc_html_e( 'Maybe Later', 'revboost-store-data-sync' ); ?>
                    </button>
                    <a href="https://revboostlab.com/revboost-store-data-sync" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background: #0F9D58; border-color: #0B8043; height: 38px; padding: 0 20px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        <span class="dashicons dashicons-star-filled" style="font-size: 15px; width: 15px; height: 15px; color: #fde047;"></span>
                        <?php esc_html_e( 'Upgrade to Pro', 'revboost-store-data-sync' ); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
