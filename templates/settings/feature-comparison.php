<?php
/**
 * Free vs Pro Feature Comparison Table Template
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$pro_upgrade_url = 'https://revboostlab.com/revboost-store-data-sync';
?>

<div class="revsheet-comparison-wrap">

    <!-- Main Comparison Table Card -->
    <div class="revsheet-table-card" style="margin-top: 10px; overflow: hidden; border-radius: 12px; border: 1px solid #cbd5e1; box-shadow: 0 4px 16px rgba(0,0,0,0.06); background: #ffffff;">
        
        <div style="padding: 22px 28px; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <h3 style="margin: 0 0 6px 0; font-size: 19px; color: #0f172a; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    <span class="dashicons dashicons-list-view" style="color: #0F9D58;"></span>
                    <?php esc_html_e( 'Detailed Feature Matrix: Free vs Pro', 'revboost-store-data-sync' ); ?>
                </h3>
                <p style="margin: 0; color: #64748b; font-size: 13.5px;">
                    <?php esc_html_e( 'Side-by-side comparison of all capabilities, sync limits, data schemas, and support levels.', 'revboost-store-data-sync' ); ?>
                </p>
            </div>
            <div>
                <a href="<?php echo esc_url( $pro_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="height: 38px; line-height: 36px; padding: 0 20px; font-weight: 700; background: linear-gradient(135deg, #7c3aed, #4f46e5); border-color: #6d28d9;">
                    <span class="dashicons dashicons-star-filled" style="vertical-align: middle; margin-top: -2px; color: #fde047;"></span>
                    <?php esc_html_e( 'Get RevBoost Pro Today', 'revboost-store-data-sync' ); ?>
                </a>
            </div>
        </div>

        <div class="revsheet-comparison-table-wrapper" style="overflow-x: auto;">
            <table class="revsheet-comparison-table">
                <thead>
                    <tr>
                        <th class="col-feature" style="width: 44%; text-align: left; padding: 18px 24px; font-size: 14.5px; font-weight: 800; color: #1e293b; background: #f8fafc; border-bottom: 2px solid #cbd5e1;">
                            <?php esc_html_e( 'Feature / Capability', 'revboost-store-data-sync' ); ?>
                        </th>
                        <th class="col-free" style="width: 28%; text-align: center; padding: 18px 20px; font-size: 14.5px; font-weight: 800; color: #0f172a; background: #f8fafc; border-bottom: 2px solid #cbd5e1; border-left: 1px solid #e2e8f0;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                                <span class="dashicons dashicons-admin-plugins" style="color: #64748b;"></span>
                                <span><?php esc_html_e( 'Free Edition', 'revboost-store-data-sync' ); ?></span>
                            </div>
                        </th>
                        <th class="col-pro" style="width: 28%; text-align: center; padding: 18px 20px; font-size: 14.5px; font-weight: 800; color: #0f172a; background: #f8fafc; border-bottom: 2px solid #cbd5e1; border-left: 1px solid #e2e8f0;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                                <span class="dashicons dashicons-superhero" style="color: #6366f1;"></span>
                                <span><?php esc_html_e( 'Pro Edition', 'revboost-store-data-sync' ); ?></span>
                                <span style="background: #4f46e5; color: #ffffff; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; text-transform: uppercase;">PRO</span>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>

                    <!-- SECTION 1: CORE ARCHITECTURE & SYNC ENGINE -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            ⚡ <?php esc_html_e( 'Core Architecture & Sync Engine', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Connected Google Sheets & Active Tasks', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Number of distinct Google Sheets spreadsheets and sync tasks you can run simultaneously.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-badge-val free">1 Active Sheet Task</span></td>
                        <td class="col-pro"><span class="revsheet-badge-val pro"><strong>Unlimited Sheets & Tabs</strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Bi-directional Real-Time Sync', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Instant 2-way sync when you edit on Google Sheets or inside WordPress/WooCommerce.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Real-time (Webhooks)', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Real-time + FastCGI Flush Queue', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Cross-Sheet Real-time Mesh Sync', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Editing a post or product in one sheet instantly reflects across all other connected sheets.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( '2-Sheet Relay Support', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Multi-Sheet Network Broadcast', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Google Service Account Authentication', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Direct JSON key credential management with automated permission validation.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Multi-Project Credentials', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 2: WOOCOMMERCE PRODUCTS & INVENTORY -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            🛒 <?php esc_html_e( 'WooCommerce Products & Inventory', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'All WooCommerce Product Types Supported', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync Simple, Variable & Variations, Grouped, External/Affiliate, Virtual, and Downloadable products.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( 'All Types Supported', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'All Types Supported', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Core Price & Inventory Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Essential columns: Product ID, Parent ID, Product Type, Product Name, Regular Price, Sale Price, and Stock Quantity/Status.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( '7 Core Columns Included', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Extended Catalog Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync SKU Code, Product Status (Publish/Draft/Trash), Full Description, Short Description, Categories, Tags, Featured Image URL, and Last Updated.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Pro Feature', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( '8 Extended Columns Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Custom Meta Fields, ACF & Global Attributes (pa_*)', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Search and map custom product meta fields, Advanced Custom Fields (ACF), and global variation attributes (e.g. pa_color, pa_size) into sheet columns.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Locked in Free', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Unlimited Custom Meta & Attributes', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 3: WOOCOMMERCE ORDERS & TRANSACTIONS -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            📦 <?php esc_html_e( 'WooCommerce Orders & Transactions', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'All Orders Real-Time Sync', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Automatically capture and sync all new and updated WooCommerce customer orders.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Core Order Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Essential columns: Order ID, Order Status, Order Items Summary, Order Total Amount, and Order Date.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( '5 Core Columns Included', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Extended Customer & Shipping Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync Customer Name, Billing Email, Billing Phone, Currency, Payment Method, Items Count, Product Names List, Item SKUs, Quantities, Shipping Method, Shipping Address, and Customer Note.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Pro Feature', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( '12 Extended Columns Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Order Item Meta (itemmeta) Sync', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Automatically detect and sync custom line item meta keys from third-party product addons and booking plugins.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Full Item Meta Support', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 4: WORDPRESS USERS & CUSTOMERS -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            👥 <?php esc_html_e( 'WordPress Users & Customer Profiles', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Core User Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Essential columns: User ID, Username, Email Address, Display Name, User Role, and Registration Date.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( '6 Core Columns Included', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Extended Customer Analytics Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync First Name, Last Name, Lifetime Total Orders Count, and Total Spent Amount for customer segmentation.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Pro Feature', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( '4 Extended Columns Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 5: POSTS, PAGES & CUSTOM POST TYPES -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            📝 <?php esc_html_e( 'WordPress Posts, Pages & Custom Post Types', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Core Post & Page Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Essential columns: Post ID, Article Title, Post Content Body, and Publication Status.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( '4 Core Columns Included', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Extended Content Columns', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync Post Excerpt, Categories, Tags, Author, URL Slug, and Featured Image.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Pro Feature', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( '6 Extended Columns Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Custom Post Types (CPT) & Custom Taxonomies', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync portfolio, real estate, courses, bookings, events, testimonials, or any plugin CPT.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Posts & Pages Only', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Unlimited Custom Post Types', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 6: LIVE VISITOR TRACKING -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            👁️ <?php esc_html_e( 'Live Visitor & Traffic Analytics Sync', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Real-Time Visitor Log to Google Sheets', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Sync live visitor hits with IP address, visited URL, page title, page views count, traffic source, device, browser, and timestamp.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span> <span class="revsheet-sub-text"><?php esc_html_e( 'All 8 Columns Included', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'All 8 Columns Included', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Unique IP Page View Counting & Deduplication', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Single IP per page visit counting with automated 1-hour transient deduplication to prevent spam rows.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span></td>
                    </tr>

                    <!-- SECTION 7: AUDIT LOGS, HISTORY & DISASTER RECOVERY -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            🛡️ <?php esc_html_e( 'Audit Logs, History & Disaster Recovery', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Sync Audit Trail & Change Logs', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Detailed records of every cell edit from Google Sheets, previous values, new values, and status.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-badge-val free"><?php esc_html_e( 'Last 5 Events (Manual Clear)', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-badge-val pro"><strong><?php esc_html_e( 'Unlimited Audit Logs + CSV Export', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Automated Log Retention & Auto-Purge', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Automatically cleans up old change logs after 7, 14, 30, 60, 90, 180 days or keeps them forever.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Manual Clear Only', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Configurable Auto-Purge Cron', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( '1-Click Rollback / Disaster Revert', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Accidentally overwrote prices or stock in Google Sheets? Restore the previous state in 1 click.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( '1-Click Snapshot Restore', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 8: AUTOMATION & PERFORMANCE -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            ⚡ <?php esc_html_e( 'Automation, Scheduled Sync & High Performance', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Automated Scheduled Background Cron Sync', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Run automated recurring sync on WordPress cron: Hourly, Twice Daily, Daily, and post-sale stock updates.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Real-Time & Manual Only', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Hourly / Twice Daily / Daily Cron', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Custom Meta Search & Add Toolbar', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Interactive search & select dropdown in Task Wizard to map any custom database key into sheets.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-cross">✗</span> <span class="revsheet-sub-text"><?php esc_html_e( 'Pro Locked', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Full Access Unlocked', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Batch Processing & High-Speed Streaming', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Batch size capacity per request to safely handle catalog volume without PHP timeouts.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-sub-text"><?php esc_html_e( '50 items / batch (Up to 7,000 Rows)', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( '1,000 items / chunk (Unlimited Scale)', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                    <!-- SECTION 9: SUPPORT & ONBOARDING -->
                    <tr class="revsheet-group-row">
                        <td colspan="3" style="background: #f1f5f9; padding: 12px 24px; font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                            🤝 <?php esc_html_e( 'Support & Technical Assistance', 'revboost-store-data-sync' ); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Documentation & Setup Guides', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Step-by-step instructions, Apps Script guide, editable field matrix, and video walk-throughs.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-icon-check">✓</span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Support Response SLA & Priority Assistance', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Direct technical support response times and priority onboarding.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-sub-text"><?php esc_html_e( 'Standard Helpdesk (24-48h)', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-badge-val pro"><strong><?php esc_html_e( 'VIP Priority (< 2h SLA) + 1-on-1 Setup Call', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>
                    <tr>
                        <td class="col-feature">
                            <strong><?php esc_html_e( 'Plugin Updates & New Features', 'revboost-store-data-sync' ); ?></strong>
                            <div class="revsheet-desc"><?php esc_html_e( 'Automatic updates delivered straight to your WordPress dashboard.', 'revboost-store-data-sync' ); ?></div>
                        </td>
                        <td class="col-free"><span class="revsheet-sub-text"><?php esc_html_e( 'Lifetime WP.org Updates', 'revboost-store-data-sync' ); ?></span></td>
                        <td class="col-pro"><span class="revsheet-icon-check pro">✓</span> <span class="revsheet-sub-text"><strong><?php esc_html_e( 'Direct Pro Updates + Beta Access', 'revboost-store-data-sync' ); ?></strong></span></td>
                    </tr>

                </tbody>
            </table>
        </div>

        <!-- Table Footer Action Bar -->
        <div style="padding: 24px 28px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span class="dashicons dashicons-shield-alt" style="font-size: 28px; width: 28px; height: 28px; color: #16a34a;"></span>
                <div>
                    <div style="font-weight: 700; color: #0f172a; font-size: 14px;"><?php esc_html_e( '100% Risk-Free 30-Day Money-Back Guarantee', 'revboost-store-data-sync' ); ?></div>
                    <div style="color: #64748b; font-size: 12.5px;"><?php esc_html_e( 'If RevBoost Pro does not save your team hours every week, contact us for an instant, no-questions-asked refund.', 'revboost-store-data-sync' ); ?></div>
                </div>
            </div>
            <div>
                <a href="<?php echo esc_url( $pro_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="height: 42px; line-height: 40px; padding: 0 24px; font-size: 14px; font-weight: 700; background: linear-gradient(135deg, #7c3aed, #4f46e5); border-color: #6d28d9; box-shadow: 0 4px 12px rgba(124, 58, 237, 0.35);">
                    <span class="dashicons dashicons-star-filled" style="vertical-align: middle; margin-top: -3px; color: #fde047;"></span>
                    <?php esc_html_e( 'Upgrade to Pro Now →', 'revboost-store-data-sync' ); ?>
                </a>
            </div>
        </div>

    </div>

</div>
