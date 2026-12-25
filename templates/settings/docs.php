<?php
/**
 * Documentation & Support Page Template
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
if ( ! isset( $active_subtab ) ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation parameter only.
    $active_subtab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'guide';
}
?>

<div class="revsheet-docs-wrap" style="max-width: 1200px; margin: 0 auto;">

    <!-- Docs & Support Subtab Navigation -->
    <div class="revsheet-tabs-wrapper" style="margin-bottom: 24px;">
        <div class="revsheet-tabs" role="tablist">
            <a href="#tab-guide" class="revsheet-tab <?php echo 'guide' === $active_subtab ? 'active' : ''; ?>" data-tab="docs-guide">
                <span class="dashicons dashicons-book"></span>
                <?php esc_html_e( 'Documentation & Field Guide', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="#tab-support" class="revsheet-tab <?php echo 'support' === $active_subtab ? 'active' : ''; ?>" data-tab="docs-support">
                <span class="dashicons dashicons-sos"></span>
                <?php esc_html_e( 'Help & Support Center', 'revboost-store-data-sync' ); ?>
            </a>
        </div>
    </div>

    <!-- Subtab 1: Documentation & Field Guide Content -->
    <div id="docs-guide" class="revsheet-tab-content <?php echo 'guide' === $active_subtab ? 'active' : ''; ?>">

        <!-- Quick Navigation Bar -->
        <div class="revsheet-docs-nav" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 20px; margin-bottom: 24px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <span style="font-weight: 700; color: #1e293b; font-size: 13.5px; display: flex; align-items: center; gap: 6px;">
                <span class="dashicons dashicons-book" style="color: #0F9D58;"></span>
                <?php esc_html_e( 'Quick Jumps:', 'revboost-store-data-sync' ); ?>
            </span>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-compare' ) ); ?>" class="button button-secondary" style="font-size: 12.5px; height: 32px; line-height: 30px; color: #7c3aed; border-color: #ddd6fe; background: #faf5ff;">
                <span class="dashicons dashicons-star-filled" style="margin-top: 3px; color: #f59e0b;"></span>
                <?php esc_html_e( 'Comparison Feature Table →', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="#section-bulk-limits" class="button button-secondary" style="font-size: 12.5px; height: 32px; line-height: 30px;">
                <span class="dashicons dashicons-dashboard" style="margin-top: 3px;"></span>
                <?php esc_html_e( 'Bulk Limits & Quotas (7,000)', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="#section-update-script" class="button button-secondary" style="font-size: 12.5px; height: 32px; line-height: 30px; color: #0f766e; border-color: #99f6e4; background: #f0fdfa;">
                <span class="dashicons dashicons-update" style="margin-top: 3px;"></span>
                <?php esc_html_e( 'Update Apps Script in Sheet', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="#section-sync-architecture" class="button button-secondary" style="font-size: 12.5px; height: 32px; line-height: 30px;">
                <span class="dashicons dashicons-randomize" style="margin-top: 3px;"></span>
                <?php esc_html_e( 'Cross-Sheet & Real-time Sync', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="#section-field-matrix" class="button button-secondary" style="font-size: 12.5px; height: 32px; line-height: 30px;">
                <span class="dashicons dashicons-grid-view" style="margin-top: 3px;"></span>
                <?php esc_html_e( 'Field Editability Matrix', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="#section-field-rules" class="button button-secondary" style="font-size: 12.5px; height: 32px; line-height: 30px;">
                <span class="dashicons dashicons-edit" style="margin-top: 3px;"></span>
                <?php esc_html_e( 'Step-by-Step Editing Rules', 'revboost-store-data-sync' ); ?>
            </a>
        </div>

    <!-- Alert Banner: Apps Script 7,000 Limit Notice -->
    <div id="section-update-script" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 5px solid #16a34a; border-radius: 8px; padding: 18px 22px; margin-bottom: 24px;">
        <div style="display: flex; gap: 14px; align-items: flex-start;">
            <span class="dashicons dashicons-info" style="color: #16a34a; font-size: 26px; width: 26px; height: 26px; flex-shrink: 0; margin-top: 2px;"></span>
            <div style="flex-grow: 1;">
                <h3 style="margin: 0 0 6px 0; color: #166534; font-size: 16px;">
                    <?php esc_html_e( 'Seeing 1,000 Rows Limit in Google Sheets? How to Update to 7,000 (Apps Script Guide)', 'revboost-store-data-sync' ); ?>
                </h3>
                <p style="margin: 0 0 10px 0; font-size: 13.5px; line-height: 1.6; color: #15803d;">
                    <?php esc_html_e( 'The plugin backend has upgraded the drag-down and bulk edit limit to 7,000 rows. However, Google Sheets does not automatically pull code changes from your website; it executes the script that was previously pasted into Extensions > Apps Script. Follow either method below to unlock 7,000 rows in your connected sheet:', 'revboost-store-data-sync' ); ?>
                </p>
                <div style="background: #ffffff; border: 1px solid #dcfce7; border-radius: 6px; padding: 12px 16px; font-size: 13px; color: #166534; line-height: 1.6;">
                    <strong><?php esc_html_e( 'Method 1 (Quick 1-second fix):', 'revboost-store-data-sync' ); ?></strong><br>
                    1. Open your connected Google Sheet and navigate to <strong>Extensions &gt; Apps Script</strong> from the top menu.<br>
                    2. Locate line 20 in the editor: <code>const MAX_BULK_DRAG_LIMIT = 1000;</code><br>
                    3. Change <code>1000</code> to <code>7000</code> and press <strong>Ctrl + S</strong> (Mac: <strong>Cmd + S</strong>) to save. That is all! Your sheet is now unlocked for up to 7,000 rows.<br><br>
                    <strong><?php esc_html_e( 'Method 2 (Copy fresh script):', 'revboost-store-data-sync' ); ?></strong><br>
                    Go to WordPress Admin &gt; <a href="<?php echo esc_url( admin_url( 'admin.php?page=revboost-store-data-sync' ) ); ?>" style="color: #15803d; font-weight: 700; text-decoration: underline;">Sync Tasks</a>, click the <strong>"Apps Script"</strong> button on your task card to copy the latest code, and paste it into the Google Apps Script editor.
                </div>
            </div>
        </div>
    </div>

    <!-- Section 1: Bulk Editing Limits & Quota Safeguards -->
    <div id="section-bulk-limits" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px;">
            <span class="dashicons dashicons-dashboard" style="font-size: 24px; width: 24px; height: 24px; color: #0F9D58;"></span>
            <h2 style="margin: 0; font-size: 18px; color: #1e293b;"><?php esc_html_e( 'Bulk Limits & Performance Safeguards', 'revboost-store-data-sync' ); ?></h2>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 20px;">
            <!-- Metric 1 -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px;">
                <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;"><?php esc_html_e( 'Max Drag-Down / Paste Limit', 'revboost-store-data-sync' ); ?></div>
                <div style="font-size: 24px; font-weight: 800; color: #0F9D58; margin: 4px 0;">7,000 <span style="font-size: 14px; font-weight: 500; color: #64748b;"><?php esc_html_e( 'rows / edit', 'revboost-store-data-sync' ); ?></span></div>
                <p style="margin: 0; font-size: 12px; color: #475569; line-height: 1.4;">
                    <?php esc_html_e( 'Drag-down or copy-paste up to 7,000 rows at once in Google Sheets with automatic chunked processing.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>

            <!-- Metric 2 -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px;">
                <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;"><?php esc_html_e( 'Batch Fetch / Export Size', 'revboost-store-data-sync' ); ?></div>
                <div style="font-size: 24px; font-weight: 800; color: #16a34a; margin: 4px 0;">200 <span style="font-size: 14px; font-weight: 500; color: #64748b;"><?php esc_html_e( 'items / batch', 'revboost-store-data-sync' ); ?></span></div>
                <p style="margin: 0; font-size: 12px; color: #475569; line-height: 1.4;">
                    <?php esc_html_e( 'Data export batch size upgraded from 50 to 200 items per request, delivering a 75% faster initial sync.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>

            <!-- Metric 4 -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px;">
                <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;"><?php esc_html_e( 'UrlFetch Chunk Size', 'revboost-store-data-sync' ); ?></div>
                <div style="font-size: 24px; font-weight: 800; color: #ea580c; margin: 4px 0;">100 <span style="font-size: 14px; font-weight: 500; color: #64748b;"><?php esc_html_e( 'rows / chunk', 'revboost-store-data-sync' ); ?></span></div>
                <p style="margin: 0; font-size: 12px; color: #475569; line-height: 1.4;">
                    <?php esc_html_e( 'HTTP POST requests are segmented into 100-row chunks to strictly prevent Google Apps Script 60-second timeouts.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>
        </div>

        <div style="background: #f1f5f9; border-radius: 6px; padding: 14px 18px; font-size: 13px; color: #334155; line-height: 1.6;">
            <strong><?php esc_html_e( '⚙️ Zero Redundant Writeback & 5-Minute Safety Threshold:', 'revboost-store-data-sync' ); ?></strong><br>
            <?php esc_html_e( 'When editing rows in bulk, rows that are successfully updated in the WordPress database skip echoing duplicate writeback data to the originating sheet (skip_writeback = true). This eliminates unnecessary roundtrips and increases sync speed up to 10x. Additionally, Google Apps Script has a hard limit of 6 minutes (360s); the sync engine monitors execution time and safely pauses after 5 minutes with a clean status message, ensuring zero data loss.', 'revboost-store-data-sync' ); ?>
        </div>
    </div>

    <!-- Section 2: Sync Architecture & Cross-Sheet Reflection -->
    <div id="section-sync-architecture" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px;">
            <span class="dashicons dashicons-randomize" style="font-size: 24px; width: 24px; height: 24px; color: #0F9D58;"></span>
            <h2 style="margin: 0; font-size: 18px; color: #1e293b;"><?php esc_html_e( 'Multi-Sheet Engine & Cross-Sheet Reflection', 'revboost-store-data-sync' ); ?></h2>
        </div>

        <p style="font-size: 13.5px; color: #475569; line-height: 1.6; margin-top: 0;">
            <?php esc_html_e( 'If you connect the same products or posts to multiple Google Sheets simultaneously, here is how the engine handles data integrity seamlessly:', 'revboost-store-data-sync' ); ?>
        </p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #ffffff;">
                <h4 style="margin: 0 0 8px 0; color: #0f172a; font-size: 14.5px; display: flex; align-items: center; gap: 6px;">
                    <span class="dashicons dashicons-admin-site-alt3" style="color: #0F9D58;"></span>
                    <?php esc_html_e( '1. Origin Identification (Request Tracking)', 'revboost-store-data-sync' ); ?>
                </h4>
                <p style="margin: 0; font-size: 12.5px; color: #64748b; line-height: 1.5;">
                    <?php esc_html_e( 'Every Google Sheet transmits its Spreadsheet ID and Tab Name via custom HTTP headers (X-RevSheet-Spreadsheet-Id and X-RevSheet-Sheet-Tab). WordPress instantly detects which sheet originated the edit request.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #ffffff;">
                <h4 style="margin: 0 0 8px 0; color: #0f172a; font-size: 14.5px; display: flex; align-items: center; gap: 6px;">
                    <span class="dashicons dashicons-clock" style="color: #16a34a;"></span>
                    <?php esc_html_e( '2. Non-Blocking Background WP-Cron Reflection', 'revboost-store-data-sync' ); ?>
                </h4>
                <p style="margin: 0; font-size: 12.5px; color: #64748b; line-height: 1.5;">
                    <?php esc_html_e( 'When Sheet A updates a product, WordPress updates the database immediately. For all other connected sheets (Sheet B, Sheet C), the changes are staged in a transient queue and an asynchronous single-event WP-Cron is scheduled. This guarantees the Sheet A user experiences zero latency or request hang!', 'revboost-store-data-sync' ); ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Section 3: Field Editability Matrix -->
    <div id="section-field-matrix" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="dashicons dashicons-grid-view" style="font-size: 24px; width: 24px; height: 24px; color: #0F9D58;"></span>
                <h2 style="margin: 0; font-size: 18px; color: #1e293b;"><?php esc_html_e( 'Field Editability Matrix', 'revboost-store-data-sync' ); ?></h2>
            </div>
            <!-- Color Legend -->
            <div style="display: flex; gap: 12px; font-size: 12.5px;">
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #e6f4ea; color: #0F9D58; padding: 4px 10px; border-radius: 12px; font-weight: 700; border: 1px solid #bbf7d0;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #0F9D58;"></span>
                    <?php esc_html_e( 'Editable (Blue)', 'revboost-store-data-sync' ); ?>
                </span>
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #fef2f2; color: #b91c1c; padding: 4px 10px; border-radius: 12px; font-weight: 700; border: 1px solid #fecaca;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #b91c1c;"></span>
                    <?php esc_html_e( 'Read-Only (Red)', 'revboost-store-data-sync' ); ?>
                </span>
            </div>
        </div>

        <p style="font-size: 13px; color: #64748b; margin-top: 0; margin-bottom: 20px;">
            <?php esc_html_e( 'In your Google Sheet, column headers marked in Blue are fully editable; edits synchronize immediately to WordPress. Column headers marked in Red are system primary keys, calculated order totals, or audit records that are locked to safeguard database integrity.', 'revboost-store-data-sync' ); ?>
        </p>

        <!-- Editability Table -->
        <div style="overflow-x: auto;">
            <table class="widefat fixed striped" style="border: 1px solid #e2e8f0; border-collapse: collapse; width: 100%; border-radius: 8px; overflow: hidden;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="width: 18%; padding: 10px 14px; font-size: 12.5px; font-weight: 700; color: #475569;"><?php esc_html_e( 'Module / Source', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 22%; padding: 10px 14px; font-size: 12.5px; font-weight: 700; color: #475569;"><?php esc_html_e( 'Column Name', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 16%; padding: 10px 14px; font-size: 12.5px; font-weight: 700; color: #475569;"><?php esc_html_e( 'Permission', 'revboost-store-data-sync' ); ?></th>
                        <th style="width: 44%; padding: 10px 14px; font-size: 12.5px; font-weight: 700; color: #475569;"><?php esc_html_e( 'Editing Behavior & Instructions', 'revboost-store-data-sync' ); ?></th>
                    </tr>
                </thead>
                <tbody style="font-size: 13px;">
                    <!-- Products -->
                    <tr>
                        <td rowspan="8" style="font-weight: 700; color: #0f172a; vertical-align: top; background: #ffffff; padding: 12px 14px; border-right: 1px solid #f1f5f9;">
                            <span class="dashicons dashicons-cart" style="color: #0F9D58; vertical-align: middle;"></span> WooCommerce Products
                        </td>
                        <td><code>id</code> (Product ID)</td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'System primary key. Never edit or delete this cell.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>parent_id</code> &amp; <code>type</code></td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'Defines hierarchy (0 for simple/parent, parent ID for variations) and product type (simple, variable, variation).', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>title</code> (Product Name)</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Product title can be changed directly.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>regular_price</code> &amp; <code>sale_price</code></td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Numbers or decimals only (e.g. 450 or 29.99). Do NOT include currency symbols ($, €, £). Clear sale price to remove discount.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>stock</code> (Stock / Inventory)</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Enter integer quantity (e.g. 50, 0) or stock status keywords (instock, outofstock, onbackorder).', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>categories</code> (Product Categories)</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Comma-separated names or slugs. Non-existent categories are created automatically and assigned! Clear cell to remove all categories.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>tags</code> (Product Tags)</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Comma-separated tags (e.g. Summer, Shoes, Sale). Non-existent tags are automatically created.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td>Custom Meta / ACF Fields</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'All custom columns are editable by default. Values are saved directly to post_meta or WooCommerce meta_data.', 'revboost-store-data-sync' ); ?></td>
                    </tr>

                    <!-- Posts -->
                    <tr style="border-top: 2px solid #e2e8f0;">
                        <td rowspan="5" style="font-weight: 700; color: #0f172a; vertical-align: top; background: #ffffff; padding: 12px 14px; border-right: 1px solid #f1f5f9;">
                            <span class="dashicons dashicons-admin-post" style="color: #0F9D58; vertical-align: middle;"></span> Posts &amp; Pages
                        </td>
                        <td><code>post_id</code></td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'WordPress Post/Page ID.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>post_title</code> &amp; <code>post_content</code></td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Post title and full post body content.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>post_status</code></td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Supported statuses: publish, draft, pending, private, trash.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>categories</code> &amp; <code>tags</code></td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Comma-separated post categories and tags. Non-existent items are automatically created and assigned.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td>Custom Meta / ACF Fields</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Any custom post meta or ACF field columns are directly editable.', 'revboost-store-data-sync' ); ?></td>
                    </tr>

                    <!-- Orders -->
                    <tr style="border-top: 2px solid #e2e8f0;">
                        <td rowspan="4" style="font-weight: 700; color: #0f172a; vertical-align: top; background: #ffffff; padding: 12px 14px; border-right: 1px solid #f1f5f9;">
                            <span class="dashicons dashicons-clipboard" style="color: #0F9D58; vertical-align: middle;"></span> Orders
                        </td>
                        <td><code>order_id</code>, <code>order_total</code>, <code>date</code></td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'Order ID, financial total, and order date are strict audit records.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>status</code> (Order Status)</td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'Supported statuses: processing, completed, on-hold, cancelled, refunded, failed, pending.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>order_items</code></td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'Line items summary aggregated from order details.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>[Item Meta] ...</code></td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'Individual order item metadata is read-only.', 'revboost-store-data-sync' ); ?></td>
                    </tr>

                    <!-- Users -->
                    <tr style="border-top: 2px solid #e2e8f0;">
                        <td rowspan="3" style="font-weight: 700; color: #0f172a; vertical-align: top; background: #ffffff; padding: 12px 14px; border-right: 1px solid #f1f5f9;">
                            <span class="dashicons dashicons-admin-users" style="color: #0F9D58; vertical-align: middle;"></span> Users &amp; Customers
                        </td>
                        <td><code>user_id</code>, <code>user_login</code>, <code>role</code>, <code>date</code></td>
                        <td><span style="color: #b91c1c; font-weight: 700; background: #fef2f2; padding: 2px 8px; border-radius: 4px;">Read-Only</span></td>
                        <td style="color: #64748b;"><?php esc_html_e( 'User ID, Username, User Role, and Registration Date are locked for account security.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>user_email</code></td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'User email address can be updated.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                    <tr>
                        <td><code>display_name</code></td>
                        <td><span style="color: #0F9D58; font-weight: 700; background: #e6f4ea; padding: 2px 8px; border-radius: 4px;">Editable</span></td>
                        <td style="color: #334155;"><?php esc_html_e( 'User public display name / full name can be edited.', 'revboost-store-data-sync' ); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 4: Detailed Field-by-Field Instructions -->
    <div id="section-field-rules" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px;">
            <span class="dashicons dashicons-edit" style="font-size: 24px; width: 24px; height: 24px; color: #0F9D58;"></span>
            <h2 style="margin: 0; font-size: 18px; color: #1e293b;"><?php esc_html_e( 'Step-by-Step Field Editing Rules', 'revboost-store-data-sync' ); ?></h2>
        </div>

        <div style="display: flex; flex-direction: column; gap: 16px;">

            <!-- Rule 1: Categories & Tags -->
            <div style="border-left: 4px solid #0F9D58; background: #f8fafc; padding: 14px 18px; border-radius: 0 8px 8px 0;">
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 14.5px;">
                    🏷️ <strong><?php esc_html_e( 'Categories & Tags (Taxonomies):', 'revboost-store-data-sync' ); ?></strong>
                </h4>
                <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #334155; line-height: 1.6;">
                    <li><strong><?php esc_html_e( 'Comma Separation:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'Use commas (,) to separate multiple terms. Example: "Men, Shoes, Running".', 'revboost-store-data-sync' ); ?></li>
                    <li><strong><?php esc_html_e( 'Automatic Creation:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'If you type a category or tag that does not exist in your store, the plugin automatically creates it as a new taxonomy term and assigns it to the product/post!', 'revboost-store-data-sync' ); ?></li>
                    <li><strong><?php esc_html_e( 'Clearing / Removing:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'Clearing the cell (empty string) will remove all assigned categories or tags from that product/post.', 'revboost-store-data-sync' ); ?></li>
                </ul>
            </div>

            <!-- Rule 2: Prices -->
            <div style="border-left: 4px solid #0d9488; background: #f8fafc; padding: 14px 18px; border-radius: 0 8px 8px 0;">
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 14.5px;">
                    💰 <strong><?php esc_html_e( 'Regular Price & Sale Price:', 'revboost-store-data-sync' ); ?></strong>
                </h4>
                <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #334155; line-height: 1.6;">
                    <li><strong><?php esc_html_e( 'Numeric Only:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'Enter numbers or decimals only (e.g. 1200 or 49.99). Never type currency symbols like $, €, £, or ৳.', 'revboost-store-data-sync' ); ?></li>
                    <li><strong><?php esc_html_e( 'Clearing Sale Price:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'Clearing the Sale Price cell removes the discount in WooCommerce and reverts the product to its Regular Price.', 'revboost-store-data-sync' ); ?></li>
                </ul>
            </div>

            <!-- Rule 3: Stock -->
            <div style="border-left: 4px solid #16a34a; background: #f8fafc; padding: 14px 18px; border-radius: 0 8px 8px 0;">
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 14.5px;">
                    📦 <strong><?php esc_html_e( 'Stock Quantity & Status:', 'revboost-store-data-sync' ); ?></strong>
                </h4>
                <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #334155; line-height: 1.6;">
                    <li><strong><?php esc_html_e( 'Quantity Count:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'Entering a number (e.g. 25, 10, or 0) enables WooCommerce stock management and updates the count. Entering 0 sets the product to out of stock.', 'revboost-store-data-sync' ); ?></li>
                    <li><strong><?php esc_html_e( 'Status Keywords:', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'You can also enter status strings directly: "instock", "outofstock", or "onbackorder".', 'revboost-store-data-sync' ); ?></li>
                </ul>
            </div>

            <!-- Rule 4: Variable vs Variations -->
            <div style="border-left: 4px solid #f59e0b; background: #f8fafc; padding: 14px 18px; border-radius: 0 8px 8px 0;">
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 14.5px;">
                    🔄 <strong><?php esc_html_e( 'Variable Products vs Variation Rows:', 'revboost-store-data-sync' ); ?></strong>
                </h4>
                <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #334155; line-height: 1.6;">
                    <li><?php esc_html_e( 'For WooCommerce variable products, prices and inventory belong to individual variation rows (e.g. Size M, Color Red).', 'revboost-store-data-sync' ); ?></li>
                    <li><?php esc_html_e( 'Never modify or delete the Parent ID column on variation rows. Editing price or stock on variation rows automatically updates the parent product price range in WooCommerce.', 'revboost-store-data-sync' ); ?></li>
                </ul>
            </div>

            <!-- Rule 5: Custom Meta -->
            <div style="border-left: 4px solid #6366f1; background: #f8fafc; padding: 14px 18px; border-radius: 0 8px 8px 0;">
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 14.5px;">
                    ⚡ <strong><?php esc_html_e( 'Custom Meta & ACF Fields:', 'revboost-store-data-sync' ); ?></strong>
                </h4>
                <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #334155; line-height: 1.6;">
                    <li><?php esc_html_e( 'All custom columns mapped in your sheet are editable by default. When you update a custom column in Google Sheets, the value is immediately persisted to the corresponding post_meta or WooCommerce product meta key in the database.', 'revboost-store-data-sync' ); ?></li>
                </ul>
            </div>

        </div>
    </div>
    </div><!-- /#docs-guide -->

    <!-- Subtab 2: Help & Support Center -->
    <div id="docs-support" class="revsheet-tab-content <?php echo 'support' === $active_subtab ? 'active' : ''; ?>">
        <?php
        $supp_file = REVSHEET_TEMPLATES . 'settings/support.php';
        if ( file_exists( $supp_file ) ) {
            include $supp_file;
        }
        ?>
    </div>

</div>

<script>
(function($) {
    $(function() {
        var hash = window.location.hash;
        if (hash === '#tab-support' || hash === '#support') {
            $('.revsheet-tab[data-tab="docs-support"]').trigger('click');
        } else if (hash === '#tab-guide' || hash === '#guide') {
            $('.revsheet-tab[data-tab="docs-guide"]').trigger('click');
        }

        $(document).on('click', '.revsheet-tabs .revsheet-tab', function() {
            var tabId = $(this).data('tab');
            if (tabId === 'docs-support') {
                if (history.replaceState) history.replaceState(null, null, '#tab-support');
            } else if (tabId === 'docs-guide') {
                if (history.replaceState) history.replaceState(null, null, '#tab-guide');
            }
        });
    });
})(jQuery);
</script>
