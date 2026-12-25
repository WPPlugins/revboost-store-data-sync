<?php
/**
 * Support & Documentation Page Template for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Fetch stored credentials to show active service account email in guides
$stored_creds = revsheet_get_credentials();
$active_email = ! empty( $stored_creds ) && is_array( $stored_creds ) ? reset( $stored_creds )['client_email'] : '';
?>

<div class="revsheet-support-wrap">

    <!-- Hero Banner -->
    <div class="revsheet-support-hero-banner">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 56px; height: 56px; border-radius: 12px; background: #ffffff; padding: 4px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0,0,0,0.25);">
                <img src="<?php echo esc_url( REVSHEET_PUBLIC . 'org-assets/icon.svg' ); ?>" alt="<?php esc_attr_e( 'RevBoost Store Data Sync', 'revboost-store-data-sync' ); ?>" style="width: 48px; height: 48px; object-fit: contain; display: block;">
            </div>
            <div class="revsheet-support-hero-content">
                <h2><?php esc_html_e( 'How can we help you today?', 'revboost-store-data-sync' ); ?></h2>
                <p><?php esc_html_e( 'Welcome to the RevBoost Store Data Sync for Google Sheets Support & Documentation Center. Find step-by-step guides, solve common questions, or book a quick 1-on-1 setup session with our team.', 'revboost-store-data-sync' ); ?></p>
            </div>
        </div>
        <div class="revsheet-support-hero-actions">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-google-api' ) ); ?>" class="button button-secondary" style="height: 38px; line-height: 36px; padding: 0 16px;">
                <span class="dashicons dashicons-admin-network" style="vertical-align: middle; margin-top: -2px;"></span>
                <?php esc_html_e( 'Google Credentials', 'revboost-store-data-sync' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=revboost-store-data-sync' ) ); ?>" class="button button-primary" style="height: 38px; line-height: 36px; padding: 0 16px;">
                <span class="dashicons dashicons-plus-alt2" style="vertical-align: middle; margin-top: -2px;"></span>
                <?php esc_html_e( 'Create Sync Task', 'revboost-store-data-sync' ); ?>
            </a>
        </div>
    </div>

    <!-- Free Setup Help Banner (Moved from right sidebar into dedicated Support page) -->
    <div class="revsheet-setup-call-banner">
        <div class="revsheet-call-info">
            <div class="revsheet-call-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </div>
            <div class="revsheet-call-text">
                <h3><?php esc_html_e( 'Get Free Setup Help!', 'revboost-store-data-sync' ); ?></h3>
                <p><?php esc_html_e( 'Book a quick 10-minute setup call — our technical team will walk you through Google Cloud setup, Sheet sharing, and bi-directional sync.', 'revboost-store-data-sync' ); ?></p>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0;">
            <a href="https://revboostlab.com/contact/" target="_blank" rel="noopener noreferrer" class="revsheet-btn-call-action">
                <span class="dashicons dashicons-phone" style="font-size: 16px; width: 16px; height: 16px;"></span>
                <?php esc_html_e( 'Book a Free Setup Call →', 'revboost-store-data-sync' ); ?>
            </a>
        </div>
    </div>

    <!-- Step-by-Step Guided Setup Cards -->
    <div class="revsheet-support-grid-3col">

        <!-- Card 1: Google Cloud Service Account -->
        <div class="revsheet-support-guide-card">
            <div class="revsheet-guide-icon-badge icon-blue">
                <span class="dashicons dashicons-cloud"></span>
            </div>
            <h3><?php esc_html_e( '1. Google API Credentials', 'revboost-store-data-sync' ); ?></h3>
            <p><?php esc_html_e( 'Authenticate securely with Google Cloud using a Service Account JSON key.', 'revboost-store-data-sync' ); ?></p>
            
            <ul class="revsheet-guide-steps-list">
                <li>
                    <span class="step-dot">1</span>
                    <span><?php esc_html_e( 'Go to Google Cloud Console & create a new project.', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">2</span>
                    <span><?php esc_html_e( 'Enable "Google Sheets API" and "Google Drive API".', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">3</span>
                    <span><?php esc_html_e( 'Create a Service Account, generate a JSON Key, and download it.', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">4</span>
                    <span><?php esc_html_e( 'Upload the JSON file in your Google Credentials tab.', 'revboost-store-data-sync' ); ?></span>
                </li>
            </ul>

            <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-google-api' ) ); ?>" class="button button-secondary" style="margin-top: auto; width: 100%; text-align: center;">
                <?php esc_html_e( 'Manage Credentials →', 'revboost-store-data-sync' ); ?>
            </a>
        </div>

        <!-- Card 2: Sharing Google Sheet -->
        <div class="revsheet-support-guide-card">
            <div class="revsheet-guide-icon-badge icon-green">
                <span class="dashicons dashicons-share"></span>
            </div>
            <h3><?php esc_html_e( '2. Sheet Editor Sharing', 'revboost-store-data-sync' ); ?></h3>
            <p><?php esc_html_e( 'Grant your Service Account permission to write data into your Google Sheet.', 'revboost-store-data-sync' ); ?></p>
            
            <ul class="revsheet-guide-steps-list">
                <li>
                    <span class="step-dot">1</span>
                    <span><?php esc_html_e( 'Open your Google Spreadsheet in browser.', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">2</span>
                    <span><?php esc_html_e( 'Click the top-right green "Share" button.', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">3</span>
                    <span>
                        <?php esc_html_e( 'Paste your Service Account email: ', 'revboost-store-data-sync' ); ?>
                        <?php if ( ! empty( $active_email ) ) : ?>
                            <code style="font-size: 11px; word-break: break-all;"><?php echo esc_html( $active_email ); ?></code>
                        <?php else : ?>
                            <em>(<?php esc_html_e( 'Upload credential to see email', 'revboost-store-data-sync' ); ?>)</em>
                        <?php endif; ?>
                    </span>
                </li>
                <li>
                    <span class="step-dot">4</span>
                    <span><?php esc_html_e( 'Select "Editor" role and click Send/Save.', 'revboost-store-data-sync' ); ?></span>
                </li>
            </ul>

            <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-google-api' ) ); ?>" class="button button-secondary" style="margin-top: auto; width: 100%; text-align: center;">
                <?php esc_html_e( 'Copy Service Email →', 'revboost-store-data-sync' ); ?>
            </a>
        </div>

        <!-- Card 3: 2-Way Sync Trigger -->
        <div class="revsheet-support-guide-card">
            <div class="revsheet-guide-icon-badge icon-purple">
                <span class="dashicons dashicons-update"></span>
            </div>
            <h3><?php esc_html_e( '3. Real-Time Apps Script', 'revboost-store-data-sync' ); ?></h3>
            <p><?php esc_html_e( 'Enable instant updates from Google Sheets back into WooCommerce without cron delay.', 'revboost-store-data-sync' ); ?></p>
            
            <ul class="revsheet-guide-steps-list">
                <li>
                    <span class="step-dot">1</span>
                    <span><?php esc_html_e( 'In your Sheet, click Extensions > Apps Script.', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">2</span>
                    <span><?php esc_html_e( 'Paste the generated webhook script from Step 5 of the wizard.', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">3</span>
                    <span><?php esc_html_e( 'Click Triggers (alarm icon on left) > "+ Add Trigger".', 'revboost-store-data-sync' ); ?></span>
                </li>
                <li>
                    <span class="step-dot">4</span>
                    <span><?php esc_html_e( 'Function: "onEditTrigger", Event: "On edit" > Save.', 'revboost-store-data-sync' ); ?></span>
                </li>
            </ul>

            <a href="<?php echo esc_url( admin_url( 'admin.php?page=revboost-store-data-sync' ) ); ?>" class="button button-secondary" style="margin-top: auto; width: 100%; text-align: center;">
                <?php esc_html_e( 'Open Wizard Steps →', 'revboost-store-data-sync' ); ?>
            </a>
        </div>

    </div>

    <!-- Frequently Asked Questions (FAQ Accordion) -->
    <div class="revsheet-faq-section">
        <div class="revsheet-faq-title-row">
            <span class="dashicons dashicons-editor-help" style="font-size: 20px; width: 20px; height: 20px; color: var(--rev-primary);"></span>
            <h3><?php esc_html_e( 'Frequently Asked Questions (FAQs)', 'revboost-store-data-sync' ); ?></h3>
        </div>

        <div class="revsheet-faq-accordion">

            <div class="revsheet-faq-item active">
                <button type="button" class="revsheet-faq-trigger">
                    <span><?php esc_html_e( 'Why does my sync task show "Permission Denied" or fail to write to the spreadsheet?', 'revboost-store-data-sync' ); ?></span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="revsheet-faq-content" style="display: block;">
                    <p><?php esc_html_e( 'Google Sheets requires explicit sharing permissions. Make sure you opened your Google Spreadsheet, clicked "Share" in the top-right corner, and added your Google Service Account email address (found in your Google Credentials tab) with the "Editor" role. If it is only set to "Viewer", the plugin cannot write data.', 'revboost-store-data-sync' ); ?></p>
                </div>
            </div>

            <div class="revsheet-faq-item">
                <button type="button" class="revsheet-faq-trigger">
                    <span><?php esc_html_e( 'How do I export products from specific categories only?', 'revboost-store-data-sync' ); ?></span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="revsheet-faq-content">
                    <p><?php esc_html_e( 'When creating or editing a Sync Task in Step 4 (Data Fields & Export Filters), look at the "Category-Wise Product Filter" section. You can select one or multiple categories using the multi-select dropdown. Only products belonging to the selected categories will be synced. Leaving it empty will sync all categories.', 'revboost-store-data-sync' ); ?></p>
                </div>
            </div>

            <div class="revsheet-faq-item">
                <button type="button" class="revsheet-faq-trigger">
                    <span><?php esc_html_e( 'What is the difference between Published Products Only and All Statuses?', 'revboost-store-data-sync' ); ?></span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="revsheet-faq-content">
                    <p><?php esc_html_e( 'By default, "Published Products Only" exports only live, publicly visible products. If you select "All Statuses", draft products and pending review items will also be included in your Google Sheet sync.', 'revboost-store-data-sync' ); ?></p>
                </div>
            </div>

            <div class="revsheet-faq-item">
                <button type="button" class="revsheet-faq-trigger">
                    <span><?php esc_html_e( 'How can I import products from an external Google Sheet into WooCommerce?', 'revboost-store-data-sync' ); ?></span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="revsheet-faq-content">
                    <p><?php esc_html_e( 'Navigate to the "Sheet Importer" submenu in the left admin menu. Paste your spreadsheet URL and tab name, click Fetch Columns, map your columns to WooCommerce fields (Title, SKU, Price, Stock, etc.), and click "Start Batch Import". Products will be imported or updated in batches.', 'revboost-store-data-sync' ); ?></p>
                </div>
            </div>

            <div class="revsheet-faq-item">
                <button type="button" class="revsheet-faq-trigger">
                    <span><?php esc_html_e( 'Does RevBoost Store Data Sync for Google Sheets affect my website speed?', 'revboost-store-data-sync' ); ?></span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="revsheet-faq-content">
                    <p><?php esc_html_e( 'No. Real-time updates occur via non-blocking asynchronous requests, and periodic syncs run in controlled batches. You can also customize the batch size and memory limits inside Settings & Maintenance.', 'revboost-store-data-sync' ); ?></p>
                </div>
            </div>

        </div>
    </div>

    <!-- System Diagnostics Card -->
    <div class="revsheet-system-info-card">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="dashicons dashicons-dashboard" style="font-size: 20px; width: 20px; height: 20px; color: var(--rev-primary);"></span>
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: var(--rev-slate-900);"><?php esc_html_e( 'System Environment & Diagnostics', 'revboost-store-data-sync' ); ?></h3>
            </div>
            <button type="button" class="button button-secondary" id="revsheet-btn-copy-sysinfo">
                <span class="dashicons dashicons-clipboard"></span>
                <?php esc_html_e( 'Copy System Diagnostics', 'revboost-store-data-sync' ); ?>
            </button>
        </div>

        <div class="revsheet-system-info-grid">
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'Plugin Version', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val">v<?php echo esc_html( REVSHEET_VERSION ); ?></span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'WordPress', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val"><?php echo esc_html( get_bloginfo( 'version' ) ); ?></span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'WooCommerce', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val"><?php echo defined( 'WC_VERSION' ) ? esc_html( WC_VERSION ) : 'N/A'; ?></span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'PHP Version', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val"><?php echo esc_html( phpversion() ); ?></span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'cURL Extension', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val" style="color: <?php echo extension_loaded( 'curl' ) ? '#10b981' : '#ef4444'; ?>;">
                    <?php echo extension_loaded( 'curl' ) ? esc_html__( 'Enabled', 'revboost-store-data-sync' ) : esc_html__( 'Disabled', 'revboost-store-data-sync' ); ?>
                </span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'OpenSSL', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val" style="color: <?php echo extension_loaded( 'openssl' ) ? '#10b981' : '#ef4444'; ?>;">
                    <?php echo extension_loaded( 'openssl' ) ? esc_html__( 'Enabled', 'revboost-store-data-sync' ) : esc_html__( 'Disabled', 'revboost-store-data-sync' ); ?>
                </span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'Memory Limit', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val"><?php echo esc_html( ini_get( 'memory_limit' ) ); ?></span>
            </div>
            <div class="revsheet-sys-stat-box">
                <span class="revsheet-sys-stat-label"><?php esc_html_e( 'Max Execution Time', 'revboost-store-data-sync' ); ?></span>
                <span class="revsheet-sys-stat-val"><?php echo esc_html( ini_get( 'max_execution_time' ) . 's' ); ?></span>
            </div>
        </div>

        <!-- Hidden JSON string for clipboard copy -->
        <pre id="revsheet-sysinfo-data" style="display: none;"><?php
            echo esc_html( wp_json_encode( [
                'plugin_version'     => REVSHEET_VERSION,
                'wordpress_version'  => get_bloginfo( 'version' ),
                'woocommerce_version'=> defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A',
                'php_version'        => phpversion(),
                'curl_enabled'       => extension_loaded( 'curl' ),
                'openssl_enabled'    => extension_loaded( 'openssl' ),
                'memory_limit'       => ini_get( 'memory_limit' ),
                'max_execution_time' => ini_get( 'max_execution_time' ),
                'site_url'           => get_site_url(),
            ], JSON_PRETTY_PRINT ) );
        ?></pre>
    </div>

</div>
