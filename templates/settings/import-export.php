<?php
/**
 * Universal Sheet Importer & Exporter Tab
 *
 * Allows importing products, orders, users, and posts from ANY Google Sheet,
 * or exporting WordPress data to Google Sheets.
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$credentials = revsheet_get_credentials();
$is_active   = ! isset( $active_tab ) || 'import-export' === $active_tab || ! empty( $is_standalone );
?>
<div id="import-export" class="revsheet-tab-content <?php echo $is_active ? 'active' : ''; ?>">
    
    <!-- ======================================================== -->
    <!-- 1. IMPORT MODE SECTION                                   -->
    <!-- ======================================================== -->
    <div id="revsheet-import-mode-wrap" class="revsheet-importer-section">

        <!-- Card 1: Select Type & Google Sheet Source -->
        <div class="revsheet-card">
            <div class="revsheet-step-badge-title">
                <span class="revsheet-step-num-badge">1</span>
                <h3><?php esc_html_e( 'Select What to Import & Google Sheet Location', 'revboost-store-data-sync' ); ?></h3>
            </div>

            <!-- Data Source Selection Cards -->
            <div class="revsheet-form-group" style="margin-top: 16px;">
                <label class="revsheet-label">
                    <?php esc_html_e( 'Select Target WordPress Data Type', 'revboost-store-data-sync' ); ?>
                    <span class="required">*</span>
                </label>
                <div class="revsheet-compact-source-grid" style="grid-template-columns: repeat(4, 1fr);">
                    
                    <!-- Products -->
                    <label class="revsheet-compact-card active" data-type="product">
                        <input type="radio" name="revsheet_import_source" value="product" checked class="revsheet-radio-hidden">
                        <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                        <div class="revsheet-compact-card-inner">
                            <div class="revsheet-card-icon card-icon-product"><span class="dashicons dashicons-cart"></span></div>
                            <div class="revsheet-compact-meta">
                                <h4><?php esc_html_e( 'Products', 'revboost-store-data-sync' ); ?></h4>
                                <span class="revsheet-compact-sub"><?php esc_html_e( 'SKU, Stock, Prices, Catalog', 'revboost-store-data-sync' ); ?></span>
                            </div>
                        </div>
                    </label>

                    <!-- Orders -->
                    <label class="revsheet-compact-card" data-type="order">
                        <input type="radio" name="revsheet_import_source" value="order" class="revsheet-radio-hidden">
                        <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                        <div class="revsheet-compact-card-inner">
                            <div class="revsheet-card-icon card-icon-order"><span class="dashicons dashicons-clipboard"></span></div>
                            <div class="revsheet-compact-meta">
                                <h4><?php esc_html_e( 'Orders', 'revboost-store-data-sync' ); ?></h4>
                                <span class="revsheet-compact-sub"><?php esc_html_e( 'Status, Customers, Totals', 'revboost-store-data-sync' ); ?></span>
                            </div>
                        </div>
                    </label>

                    <!-- Users -->
                    <label class="revsheet-compact-card" data-type="user">
                        <input type="radio" name="revsheet_import_source" value="user" class="revsheet-radio-hidden">
                        <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                        <div class="revsheet-compact-card-inner">
                            <div class="revsheet-card-icon card-icon-user"><span class="dashicons dashicons-admin-users"></span></div>
                            <div class="revsheet-compact-meta">
                                <h4><?php esc_html_e( 'Users', 'revboost-store-data-sync' ); ?></h4>
                                <span class="revsheet-compact-sub"><?php esc_html_e( 'Customers & Accounts', 'revboost-store-data-sync' ); ?></span>
                            </div>
                        </div>
                    </label>

                    <!-- Posts -->
                    <label class="revsheet-compact-card" data-type="post">
                        <input type="radio" name="revsheet_import_source" value="post" class="revsheet-radio-hidden">
                        <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                        <div class="revsheet-compact-card-inner">
                            <div class="revsheet-card-icon card-icon-post"><span class="dashicons dashicons-admin-post"></span></div>
                            <div class="revsheet-compact-meta">
                                <h4><?php esc_html_e( 'Posts & Pages', 'revboost-store-data-sync' ); ?></h4>
                                <span class="revsheet-compact-sub"><?php esc_html_e( 'Blog Articles & Content', 'revboost-store-data-sync' ); ?></span>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2-Column Split: Form on Left, Step-by-Step Guide on Right -->
            <div class="revsheet-grid-2col revsheet-import-setup-grid" style="margin-top: 22px; gap: 24px; align-items: start;">
                
                <!-- Left Column: URL & Settings Form -->
                <div class="revsheet-import-form-col">
                    
                    <!-- Google Sheet URL -->
                    <div class="revsheet-form-group">
                        <label for="revsheet_import_sheet_url" class="revsheet-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <span style="font-weight: 600; font-size: 13px; color: var(--rev-slate-800);">
                                <?php esc_html_e( 'Google Sheet URL or ID', 'revboost-store-data-sync' ); ?>
                                <span class="required" style="color: #ef4444;">*</span>
                            </span>
                            <span class="revsheet-badge-tag" style="background: #ecfdf5; color: #059669; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 4px;">
                                <span class="dashicons dashicons-yes-alt" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle;"></span>
                                <?php esc_html_e( 'Public Share Link (No API Key Required)', 'revboost-store-data-sync' ); ?>
                            </span>
                        </label>
                        <input type="text" id="revsheet_import_sheet_url" class="regular-text revsheet-input" placeholder="https://docs.google.com/spreadsheets/d/your-spreadsheet-id/edit#gid=0" value="" style="font-size: 13px; padding: 10px 14px; width: 100%;">
                        <span class="revsheet-field-hint" style="margin-top: 6px; font-size: 12px; color: var(--rev-slate-500); display: block;">
                            <?php esc_html_e( 'Paste your standard Google Sheet URL (from browser address bar or Share link).', 'revboost-store-data-sync' ); ?>
                        </span>
                    </div>

                    <!-- Sheet Tab Name -->
                    <div class="revsheet-form-group" style="margin-top: 16px;">
                        <label for="revsheet_import_tab_name" class="revsheet-label" style="font-weight: 600; font-size: 13px; color: var(--rev-slate-800); margin-bottom: 6px;">
                            <?php esc_html_e( 'Sheet Tab Name', 'revboost-store-data-sync' ); ?>
                            <span class="revsheet-label-badge" style="color: var(--rev-slate-500); font-size: 12px; font-weight: normal; margin-left: 4px;"><?php esc_html_e( '(Matches tab name at bottom of sheet, e.g. Sheet1, Products)', 'revboost-store-data-sync' ); ?></span>
                        </label>
                        <input type="text" id="revsheet_import_tab_name" class="regular-text revsheet-input" value="" placeholder="e.g. Sheet1, Products, Orders" style="font-size: 13px; padding: 10px 14px; width: 100%;">
                    </div>

                    <!-- Optional / Advanced: Private Google Service Account (Collapsed by default) -->
                    <div class="revsheet-private-cred-toggle-wrap" style="margin-top: 18px; padding-top: 14px; border-top: 1px dashed var(--rev-slate-200);">
                        <button type="button" class="button button-link" id="revsheet-toggle-import-creds" style="font-size: 12px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; color: var(--rev-slate-600); padding: 0;">
                            <span class="dashicons dashicons-arrow-right-alt2" id="revsheet-cred-toggle-icon" style="transition: transform 0.2s; font-size: 14px; width: 14px; height: 14px;"></span>
                            <span class="dashicons dashicons-lock" style="font-size: 14px; width: 14px; height: 14px;"></span>
                            <span><?php esc_html_e( 'Using a 100% Private Google Sheet? (Optional Service Account)', 'revboost-store-data-sync' ); ?></span>
                        </button>

                        <div id="revsheet-import-cred-box" style="display: none; margin-top: 10px; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;">
                            <label for="revsheet_import_cred" class="revsheet-label" style="font-size: 12px; margin-bottom: 6px; font-weight: 600;">
                                <?php esc_html_e( 'Google Service Account (Optional for Private Sheets):', 'revboost-store-data-sync' ); ?>
                            </label>
                            <select id="revsheet_import_cred" class="revsheet-select" style="font-size: 12px; width: 100%; height: 38px;">
                                <option value=""><?php esc_html_e( 'No Service Account needed (Sheet is Public / Anyone with link)', 'revboost-store-data-sync' ); ?></option>
                                <?php if ( ! empty( $credentials ) ) : ?>
                                    <?php foreach ( $credentials as $c_id => $cred ) : ?>
                                        <option value="<?php echo esc_attr( $c_id ); ?>" data-email="<?php echo esc_attr( $cred['client_email'] ); ?>">
                                            <?php echo esc_html( $cred['name'] ); ?> (<?php echo esc_html( substr( $cred['client_email'], 0, 28 ) ); ?>...)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <span class="revsheet-field-hint" style="font-size: 11px; margin-top: 6px; display: block; color: var(--rev-slate-500);">
                                <?php esc_html_e( 'Only select an account if your company policy forbids sharing Google Sheets with "Anyone with the link".', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Fetch & Preview Button -->
                    <div style="margin-top: 22px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <button type="button" class="button button-primary button-hero" id="revsheet-btn-fetch-import-preview" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 44px; padding: 0 24px; font-size: 14px; font-weight: 600; border-radius: 6px; cursor: pointer;">
                            <span class="dashicons dashicons-search" style="font-size: 18px; width: 18px; height: 18px; line-height: 18px; margin: 0; display: inline-block;"></span>
                            <span><?php esc_html_e( 'Fetch Sheet Columns & Preview Data', 'revboost-store-data-sync' ); ?></span>
                        </button>
                        <span id="revsheet-import-preview-spinner" class="spinner" style="float: none; vertical-align: middle; margin: 0;"></span>
                        <span id="revsheet-import-preview-msg" style="font-weight: 500; font-size: 13px;"></span>
                    </div>

                </div>

                <!-- Right Column: Video Tutorial Player -->
                <div class="revsheet-import-guide-col">
                    <?php
                    $revsheet_import_video_url = apply_filters( 'revsheet_import_video_url', 'https://www.youtube.com/watch?v=IrJN172gvng' );
                    $revsheet_import_video_id  = '';
                    if ( ! empty( $revsheet_import_video_url ) && preg_match( '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{11})/', (string) $revsheet_import_video_url, $yt_import_matches ) ) {
                        $revsheet_import_video_id = $yt_import_matches[1];
                    }
                    $revsheet_import_thumb_url = $revsheet_import_video_id ? 'https://img.youtube.com/vi/' . $revsheet_import_video_id . '/hqdefault.jpg' : '';
                    ?>
                    <div class="revsheet-video-card revsheet-instruction-card" style="height: auto;">
                        <div class="revsheet-video-card-header">
                            <h4>
                                <span class="dashicons dashicons-video-alt3" style="color: #0F9D58; vertical-align: -2px; margin-right: 4px;"></span>
                                <?php esc_html_e( 'How to Import from Google Sheets?', 'revboost-store-data-sync' ); ?>
                            </h4>
                            <span class="revsheet-guide-pill"><?php esc_html_e( 'Video Guide', 'revboost-store-data-sync' ); ?></span>
                        </div>

                        <!-- Inline YouTube Video Player -->
                        <div class="revsheet-inline-video-player revsheet-video-play-btn" data-video-url="<?php echo esc_url( $revsheet_import_video_url ); ?>" title="<?php esc_attr_e( 'Click to play tutorial video', 'revboost-store-data-sync' ); ?>" role="button" tabindex="0" style="margin-bottom: 0;">
                            <div class="revsheet-thumb-bg-gradient editor-video-bg">
                                <?php if ( $revsheet_import_thumb_url ) : ?>
                                    <img src="<?php echo esc_url( $revsheet_import_thumb_url ); ?>" alt="<?php esc_attr_e( 'How to import from Google Sheets tutorial video', 'revboost-store-data-sync' ); ?>" class="revsheet-yt-thumb-img" onerror="this.style.display='none';">
                                    <div class="revsheet-yt-thumb-scrim"></div>
                                <?php endif; ?>
                                <div class="revsheet-play-circle play-circle-red">
                                    <span class="dashicons dashicons-controls-play"></span>
                                </div>
                                <span class="revsheet-video-overlay-label">
                                    <span class="dashicons dashicons-controls-play" style="font-size: 13px; width: 13px; height: 13px;"></span>
                                    <?php esc_html_e( 'Watch Import Tutorial', 'revboost-store-data-sync' ); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Card 2: Live Preview (Populated via AJAX) -->
        <div class="revsheet-card" id="revsheet-import-mapping-card" style="margin-top: 20px; display: none;">
            <div class="revsheet-step-badge-title">
                <span class="revsheet-step-num-badge">2</span>
                <h3><?php esc_html_e( 'Sheet Data Preview', 'revboost-store-data-sync' ); ?></h3>
            </div>
            <p class="description">
                <?php esc_html_e( 'Review live sample rows fetched directly from your Google Sheet before starting import.', 'revboost-store-data-sync' ); ?>
            </p>

            <!-- Sample Data Preview Box -->
            <div class="revsheet-preview-table-wrap" style="margin-top: 14px; overflow-x: auto;">
                <table class="revsheet-preview-table" id="revsheet-import-sample-table">
                    <thead id="revsheet-import-sample-thead">
                        <!-- Populated by JS -->
                    </thead>
                    <tbody id="revsheet-import-sample-tbody">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>

            <!-- Hidden container for background automatic mapping -->
            <div id="revsheet-import-mapping-tbody" style="display: none;"></div>
        </div>

        <!-- Card 3: Import Rules & Fast Execution (Hidden until fetch) -->
        <div class="revsheet-card" id="revsheet-import-exec-card" style="margin-top: 20px; display: none;">
            <div class="revsheet-step-badge-title">
                <span class="revsheet-step-num-badge">3</span>
                <h3><?php esc_html_e( 'Import Rules & High-Speed Execution', 'revboost-store-data-sync' ); ?></h3>
            </div>

            <!-- Important Instruction Notice: Dynamic per Source Type -->
            <div class="revsheet-sku-instruction-notice" id="revsheet-import-instruction-notice" style="margin-top: 14px; background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 6px;">
                <div style="display: flex; gap: 10px; align-items: flex-start;">
                    <span class="dashicons dashicons-info" style="color: #d97706; font-size: 20px; width: 20px; height: 20px; margin-top: 2px;"></span>
                    <div style="font-size: 13px; color: #92400e; line-height: 1.5;">
                        <strong id="revsheet-import-instruction-title" style="color: #78350f;"><?php esc_html_e( 'Important Instruction for Product Imports:', 'revboost-store-data-sync' ); ?></strong><br>
                        <span id="revsheet-import-instruction-body">
                            <?php esc_html_e( '1. Unique SKU or Product ID is used to match products and prevent duplicates.', 'revboost-store-data-sync' ); ?><br>
                            <?php esc_html_e( '2. For variable products & variations: Map "Type" and "Parent ID". Parents are processed first, and variations are linked to their parents.', 'revboost-store-data-sync' ); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="revsheet-grid-3col" style="margin-top: 16px;">
                
                <!-- Match Existing Records By -->
                <div class="revsheet-form-group">
                    <label for="revsheet_import_match_by" class="revsheet-label">
                        <?php esc_html_e( 'Match Existing Items By', 'revboost-store-data-sync' ); ?>
                    </label>
                    <select id="revsheet_import_match_by" class="revsheet-select">
                        <option value="sku"><?php esc_html_e( 'Product SKU (Recommended - Prevents Duplicates)', 'revboost-store-data-sync' ); ?></option>
                        <option value="id"><?php esc_html_e( 'Product ID', 'revboost-store-data-sync' ); ?></option>
                        <option value="title"><?php esc_html_e( 'Product Name / Title', 'revboost-store-data-sync' ); ?></option>
                    </select>
                    <span class="revsheet-field-hint" id="revsheet-import-match-by-hint"><?php esc_html_e( 'Used to detect if a record already exists.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <!-- Action on Match -->
                <div class="revsheet-form-group">
                    <label for="revsheet_import_action_rule" class="revsheet-label">
                        <?php esc_html_e( 'Import Action Rule', 'revboost-store-data-sync' ); ?>
                    </label>
                    <select id="revsheet_import_action_rule" class="revsheet-select">
                        <option value="update_and_create"><?php esc_html_e( 'Update Existing & Create New Items', 'revboost-store-data-sync' ); ?></option>
                        <option value="update_only"><?php esc_html_e( 'Update Existing Only (Do not create new)', 'revboost-store-data-sync' ); ?></option>
                        <option value="create_only"><?php esc_html_e( 'Create New Only (Skip existing items)', 'revboost-store-data-sync' ); ?></option>
                    </select>
                </div>

                <!-- Target Post Type (Shown for Posts & CPT Imports) -->
                <div class="revsheet-form-group" id="revsheet_import_post_type_wrap" style="display: none;">
                    <label for="revsheet_import_post_type" class="revsheet-label">
                        <?php esc_html_e( 'Target Post Type (CPT)', 'revboost-store-data-sync' ); ?>
                    </label>
                    <select id="revsheet_import_post_type" class="revsheet-select">
                        <option value="auto"><?php esc_html_e( 'Auto from Sheet (Default: Post)', 'revboost-store-data-sync' ); ?></option>
                        <?php
                        $public_cpts = get_post_types( [ 'public' => true ], 'objects' );
                        foreach ( $public_cpts as $cpt_slug => $cpt_obj ) {
                            if ( in_array( $cpt_slug, [ 'attachment', 'product', 'product_variation' ], true ) ) {
                                continue;
                            }
                            printf(
                                '<option value="%1$s">%2$s (%1$s)</option>',
                                esc_attr( $cpt_slug ),
                                esc_html( $cpt_obj->labels->name )
                            );
                        }
                        ?>
                    </select>
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Select which Post Type / CPT to import rows into.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <!-- Batch Size -->
                <div class="revsheet-form-group">
                    <label for="revsheet_import_batch_size" class="revsheet-label">
                        <?php esc_html_e( 'Rows per Batch', 'revboost-store-data-sync' ); ?>
                    </label>
                    <input type="number" id="revsheet_import_batch_size" class="small-text revsheet-input" value="200" min="5" max="500">
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Processes in chunks to avoid timeouts.', 'revboost-store-data-sync' ); ?></span>
                </div>
            </div>

            <!-- Fast Mode Toggle -->
            <div class="revsheet-form-group" style="margin-top: 14px; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 12px 16px; border-radius: 8px;">
                <label class="revsheet-checkbox-label" style="font-weight: 600; color: #166534;">
                    <input type="checkbox" id="revsheet_import_fast_mode" value="1" checked>
                    <span id="revsheet-import-fast-mode-title"><?php esc_html_e( '⚡ Ultra-Fast Custom Direct Update (Recommended)', 'revboost-store-data-sync' ); ?></span>
                </label>
                <p id="revsheet-import-fast-mode-desc" style="margin: 4px 0 0 24px; font-size: 12px; color: #15803d;">
                    <?php esc_html_e( 'Directly updates prices, stock, and WooCommerce lookup tables for maximum speed without heavy object overhead.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>

            <!-- Start Import Button -->
            <div style="margin-top: 20px;">
                <button type="button" class="button button-primary" id="revsheet-btn-start-import" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 44px; padding: 0 24px; font-size: 14px; font-weight: 600; white-space: nowrap; border-radius: 6px; cursor: pointer;">
                    <span class="dashicons dashicons-controls-play" style="font-size: 18px; width: 18px; height: 18px; line-height: 18px; margin: 0; display: inline-block;"></span>
                    <span id="revsheet-btn-start-import-text"><?php esc_html_e( '🚀 Start Import from Google Sheet', 'revboost-store-data-sync' ); ?></span>
                </button>
            </div>

            <!-- Live Progress Bar & Results Box -->
            <div id="revsheet-import-progress-box" style="margin-top: 20px; display: none;">
                <div class="revsheet-progress-header" style="display: flex; justify-content: space-between; margin-bottom: 6px; font-weight: 600;">
                    <span id="revsheet-import-progress-status"><?php esc_html_e( 'Importing data...', 'revboost-store-data-sync' ); ?></span>
                    <span id="revsheet-import-progress-percent">0%</span>
                </div>
                <div class="revsheet-progress-bar-bg" style="background: var(--rev-slate-200); height: 12px; border-radius: 6px; overflow: hidden;">
                    <div id="revsheet-import-progress-bar" style="background: #0F9D58; height: 100%; width: 0%; transition: width 0.3s ease;"></div>
                </div>

                <!-- Stats summary cards -->
                <div class="revsheet-stats-grid" style="margin-top: 16px; grid-template-columns: repeat(4, 1fr);">
                    <div class="revsheet-stat-card">
                        <span class="revsheet-stat-value" id="revsheet-stat-created" style="color: #10b981;">0</span>
                        <span class="revsheet-stat-label"><?php esc_html_e( 'Created New', 'revboost-store-data-sync' ); ?></span>
                    </div>
                    <div class="revsheet-stat-card">
                        <span class="revsheet-stat-value" id="revsheet-stat-updated" style="color: #0F9D58;">0</span>
                        <span class="revsheet-stat-label"><?php esc_html_e( 'Updated Existing', 'revboost-store-data-sync' ); ?></span>
                    </div>
                    <div class="revsheet-stat-card">
                        <span class="revsheet-stat-value" id="revsheet-stat-skipped" style="color: var(--rev-slate-500);">0</span>
                        <span class="revsheet-stat-label"><?php esc_html_e( 'Skipped', 'revboost-store-data-sync' ); ?></span>
                    </div>
                    <div class="revsheet-stat-card">
                        <span class="revsheet-stat-value" id="revsheet-stat-errors" style="color: #ef4444;">0</span>
                        <span class="revsheet-stat-label"><?php esc_html_e( 'Errors', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </div>

                <!-- Activity Log -->
                <div id="revsheet-import-log-box" style="margin-top: 14px; background: #0f172a; color: #e2e8f0; font-family: monospace; font-size: 12px; padding: 12px; border-radius: 6px; max-height: 160px; overflow-y: auto;">
                    <div><?php esc_html_e( 'Ready to start import...', 'revboost-store-data-sync' ); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

