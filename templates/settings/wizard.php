<?php
/**
 * Setup Wizard for Creating / Editing Sheet Sync Tasks
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$saved_credentials = revsheet_get_credentials();
$first_cred_id     = ! empty( $saved_credentials ) ? array_key_first( $saved_credentials ) : '';
$first_cred        = ! empty( $saved_credentials[ $first_cred_id ] ) ? $saved_credentials[ $first_cred_id ] : null;
$first_email       = $first_cred ? $first_cred['client_email'] : '';
?>
<div id="wizard" class="revsheet-tab-content">
    <div class="revsheet-wizard-layout-wrap">
        <div class="revsheet-wizard-container">
        

        <!-- Wizard Navigation / Stepper Bar (7 Steps) -->
        <div class="revsheet-stepper-wrapper">
            <ul class="revsheet-stepper">
                <li class="revsheet-step-item active" data-step="1">
                    <div class="revsheet-step-circle">
                        <span class="step-num">1</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '01. Set Credentials', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'JSON key upload', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>

                <li class="revsheet-step-item" data-step="2">
                    <div class="revsheet-step-circle">
                        <span class="step-num">2</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '02. Source & Mode', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'What & how to sync', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>

                <li class="revsheet-step-item" data-step="3">
                    <div class="revsheet-step-circle">
                        <span class="step-num">3</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '03. Set URL', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'Sheet URL & tab', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>

                <li class="revsheet-step-item" data-step="4">
                    <div class="revsheet-step-circle">
                        <span class="step-num">4</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '04. Field Mapping', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'Row 1 headers', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>

                <li class="revsheet-step-item" data-step="5" id="revsheet-stepper-step-5">
                    <div class="revsheet-step-circle">
                        <span class="step-num">5</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '05. Editor Access', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'Share ID & verify', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>

                <li class="revsheet-step-item" data-step="6" id="revsheet-stepper-step-6">
                    <div class="revsheet-step-circle">
                        <span class="step-num">6</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '06. Configure Apps Script', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'Trigger automation', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>

                <li class="revsheet-step-item" data-step="7" id="revsheet-stepper-step-7">
                    <div class="revsheet-step-circle">
                        <span class="step-num">7</span>
                        <span class="dashicons dashicons-yes"></span>
                    </div>
                    <div class="revsheet-step-meta">
                        <span class="step-title"><?php esc_html_e( '07. Done', 'revboost-store-data-sync' ); ?></span>
                        <span class="step-desc"><?php esc_html_e( 'Review & launch', 'revboost-store-data-sync' ); ?></span>
                    </div>
                </li>
            </ul>
        </div>

        <form id="revsheet-wizard-form" class="revsheet-wizard-form" autocomplete="off">
            <input type="hidden" name="task_id" id="revsheet_task_id" value="">

            <!-- ======================================================= -->
            <!-- STEP 1: Select or Upload Google Service Account Credential-->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step active" id="wizard-step-1">
                <div class="revsheet-step-header text-center">
                    <h2>
                        <?php esc_html_e( 'Add Credentials', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Create a Service Account from Google Cloud and download the credentials.json file', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                    </h2>
                    <p class="description">
                        <?php esc_html_e( 'Create a Service Account from your ', 'revboost-store-data-sync' ); ?>
                        <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer" style="color: #0F9D58; text-decoration: underline; font-weight: 500;">
                            <?php esc_html_e( 'Google Cloud Platform', 'revboost-store-data-sync' ); ?>
                            <span class="dashicons dashicons-external" style="font-size: 13px; width: 13px; height: 13px; vertical-align: -1px;"></span>
                        </a>
                        <?php esc_html_e( ' and download the credentials.json file', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <div class="revsheet-grid-2col revsheet-cred-step-grid">
                    <!-- Left Column: Saved Credentials & Drag & Drop Upload Zone -->
                    <div class="revsheet-cred-left-col">
                        
                        <!-- Saved Accounts Quick Picker (Always in DOM for dynamic updates) -->
                        <div class="revsheet-saved-creds-box" id="revsheet-saved-creds-box" style="<?php echo empty( $saved_credentials ) ? 'display: none;' : ''; ?>">
                            <label class="revsheet-label" style="font-weight: 600; font-size: 13px; color: var(--rev-slate-800); display: flex; align-items: center; gap: 6px; margin-bottom: 8px;">
                                <span class="dashicons dashicons-admin-network" style="color: var(--rev-primary);"></span>
                                <?php esc_html_e( 'Selected Google Service Account:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <div class="revsheet-cred-grid-compact" id="revsheet-wizard-cred-grid">
                                <?php if ( ! empty( $saved_credentials ) ) : ?>
                                    <?php 
                                    $first_c_id = array_key_first( $saved_credentials );
                                    foreach ( $saved_credentials as $c_id => $cred ) : 
                                        $is_active = ( $c_id === $first_c_id );
                                    ?>
                                        <label class="revsheet-cred-card-compact <?php echo $is_active ? 'active' : ''; ?>" data-cred-id="<?php echo esc_attr( $c_id ); ?>" data-email="<?php echo esc_attr( $cred['client_email'] ); ?>" data-name="<?php echo esc_attr( $cred['name'] ); ?>">
                                            <input type="radio" name="service_account_id" value="<?php echo esc_attr( $c_id ); ?>" <?php checked( $is_active, true ); ?> class="revsheet-radio-hidden">
                                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                                            <div class="revsheet-cred-details-compact">
                                                <strong class="revsheet-cred-title"><?php echo esc_html( $cred['name'] ); ?></strong>
                                                <code class="revsheet-cred-email"><?php echo esc_html( $cred['client_email'] ); ?></code>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Notice shown when no credentials exist yet -->
                        <div class="revsheet-no-cred-alert" id="revsheet-no-cred-notice" style="<?php echo ! empty( $saved_credentials ) ? 'display: none;' : ''; ?>; margin-bottom: 14px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid var(--rev-primary); border-radius: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="dashicons dashicons-shield-alt" style="color: var(--rev-primary); font-size: 18px; width: 18px; height: 18px;"></span>
                                <strong style="color: var(--rev-slate-800); font-size: 13px;"><?php esc_html_e( 'Google Service Account Key Required', 'revboost-store-data-sync' ); ?></strong>
                            </div>
                            <p style="margin: 4px 0 0; color: var(--rev-slate-600); font-size: 12px; line-height: 1.4;">
                                <?php esc_html_e( 'Please select a Google Service Account above or upload a new JSON key below. Once uploaded or selected, the Next button will become active.', 'revboost-store-data-sync' ); ?>
                            </p>
                        </div>

                        <!-- Drag and Drop Upload Card -->
                        <div class="revsheet-dropzone-card" id="revsheet-cred-dropzone">
                            <div class="revsheet-dropzone-inner">
                                <div class="revsheet-dropzone-icon">
                                    <span class="dashicons dashicons-cloud-upload"></span>
                                </div>
                                <p class="revsheet-dropzone-prompt">
                                    <?php esc_html_e( 'Drag and drop the credential.json file here', 'revboost-store-data-sync' ); ?>
                                </p>
                                <span class="revsheet-dropzone-or"><?php esc_html_e( 'OR', 'revboost-store-data-sync' ); ?></span>
                                <label class="button button-secondary revsheet-btn-browse-file" for="revsheet-new-cred-file">
                                    <?php esc_html_e( 'Upload file', 'revboost-store-data-sync' ); ?>
                                </label>
                                <input type="file" id="revsheet-new-cred-file" accept=".json" class="revsheet-file-input-hidden" style="display: none;">
                            </div>

                            <!-- Optional Manual JSON Paste Toggle -->
                            <div class="revsheet-cred-manual-details" style="margin-top: 12px; border-top: 1px dashed var(--rev-slate-200); padding-top: 10px;">
                                <div style="display: flex; align-items: center; justify-content: center; gap: 10px; flex-wrap: wrap;">
                                    <button type="button" class="button button-link" id="revsheet-toggle-paste-json" style="font-size: 12px; padding: 0; text-decoration: none;">
                                        <span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Or paste JSON key directly', 'revboost-store-data-sync' ); ?>
                                    </button>
                                    <button type="button" class="button button-primary button-small" id="revsheet-btn-save-new-cred" style="display: none;">
                                        <span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save & Select Key', 'revboost-store-data-sync' ); ?>
                                    </button>
                                </div>
                                <div id="revsheet-paste-json-box" style="display: none; margin-top: 8px;">
                                    <textarea id="revsheet-new-cred-json" class="large-text code revsheet-textarea" rows="3" placeholder='{"type": "service_account", "project_id": "...", "client_email": "..."}' style="font-size: 11px;"></textarea>
                                </div>
                                <span id="revsheet-cred-upload-status" class="revsheet-inline-status" style="margin-top: 6px; display: block; font-size: 12px;"></span>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column: Video Player & Step-by-Step Instructions -->
                    <div class="revsheet-cred-right-col">
                        <?php
                        $revsheet_cred_video_url = apply_filters( 'revsheet_credentials_video_url', 'https://www.youtube.com/watch?v=QAhOMrSe29s&list=PLQEZsl_HJRl0&index=4' );
                        $revsheet_cred_video_id  = '';
                        if ( ! empty( $revsheet_cred_video_url ) && preg_match( '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{11})/', (string) $revsheet_cred_video_url, $yt_matches ) ) {
                            $revsheet_cred_video_id = $yt_matches[1];
                        }
                        $revsheet_cred_thumb_url = $revsheet_cred_video_id ? 'https://img.youtube.com/vi/' . $revsheet_cred_video_id . '/hqdefault.jpg' : '';
                        ?>
                        <div class="revsheet-video-card revsheet-instruction-card">
                            <div class="revsheet-video-card-header">
                                <h4>
                                    <span class="dashicons dashicons-video-alt3" style="color: #0F9D58; vertical-align: -2px; margin-right: 4px;"></span>
                                    <?php esc_html_e( 'How to add Credentials?', 'revboost-store-data-sync' ); ?>
                                </h4>
                                <span class="revsheet-guide-pill"><?php esc_html_e( 'Video Guide', 'revboost-store-data-sync' ); ?></span>
                            </div>

                            <!-- Inline YouTube Video Player -->
                            <div class="revsheet-inline-video-player revsheet-video-play-btn" data-video-url="<?php echo esc_url( $revsheet_cred_video_url ); ?>" title="<?php esc_attr_e( 'Click to play tutorial video', 'revboost-store-data-sync' ); ?>" role="button" tabindex="0">
                                <div class="revsheet-thumb-bg-gradient cred-video-bg">
                                    <?php if ( $revsheet_cred_thumb_url ) : ?>
                                        <img src="<?php echo esc_url( $revsheet_cred_thumb_url ); ?>" alt="<?php esc_attr_e( 'How to add Google Cloud Credentials tutorial video', 'revboost-store-data-sync' ); ?>" class="revsheet-yt-thumb-img" onerror="this.style.display='none';">
                                        <div class="revsheet-yt-thumb-scrim"></div>
                                    <?php endif; ?>
                                    <div class="revsheet-play-circle play-circle-red">
                                        <span class="dashicons dashicons-controls-play"></span>
                                    </div>
                                    <span class="revsheet-video-overlay-label">
                                        <span class="dashicons dashicons-controls-play" style="font-size: 13px; width: 13px; height: 13px;"></span>
                                        <?php esc_html_e( 'Watch Credentials Setup', 'revboost-store-data-sync' ); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="revsheet-instruction-footer">
                                <span class="dashicons dashicons-yes-alt" style="color: #10b981; vertical-align: -2px; margin-right: 4px;"></span>
                                <?php esc_html_e( 'Drag & drop or upload the downloaded JSON file on the left.', 'revboost-store-data-sync' ); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Enable Google Sheets API Verification Section -->
                <div class="revsheet-enable-api-container" id="revsheet-enable-api-container">
                    <div class="revsheet-enable-api-grid">
                        <div class="revsheet-enable-api-info">
                            <h3 class="revsheet-enable-api-title">
                                <?php esc_html_e( 'Enable Google Sheet API', 'revboost-store-data-sync' ); ?>
                                <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Google Cloud Console requires enabling the Google Sheets API before granting service account access.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                            </h3>
                            <p class="revsheet-enable-api-desc">
                                <span class="revsheet-serial-num">1</span>
                                <a href="https://console.cloud.google.com/apis/library/sheets.googleapis.com" target="_blank" rel="noopener noreferrer" class="revsheet-link-highlight">
                                    <?php esc_html_e( 'Click here', 'revboost-store-data-sync' ); ?>
                                </a>
                                <?php esc_html_e( 'to enable Google Sheet API. Visit the link and enable Google Sheets API by clicking the', 'revboost-store-data-sync' ); ?>
                                <span class="revsheet-enable-badge"><?php esc_html_e( 'ENABLE', 'revboost-store-data-sync' ); ?></span>
                                <?php esc_html_e( 'button as shown in the image.', 'revboost-store-data-sync' ); ?>
                            </p>
                        </div>
                        <div class="revsheet-enable-api-graphic">
                            <img src="<?php echo esc_url( REVSHEET_PUBLIC . 'images/enable-google-sheets-api.svg' ); ?>" alt="<?php esc_attr_e( 'Enable Google Sheets API illustration', 'revboost-store-data-sync' ); ?>" class="revsheet-enable-api-img">
                        </div>
                    </div>

                    <div class="revsheet-enable-api-confirmation">
                        <label class="revsheet-checkbox-toggle-label" for="revsheet-confirm-api-enabled">
                            <input type="checkbox" id="revsheet-confirm-api-enabled" name="confirm_api_enabled" value="1">
                            <span class="revsheet-checkbox-text"><?php esc_html_e( "I've enabled Google Sheet API", 'revboost-store-data-sync' ); ?></span>
                        </label>
                    </div>
                </div>

                <div class="revsheet-wizard-buttons revsheet-step1-buttons" style="margin-top: 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div id="revsheet-step1-validation-msg" style="display: none; color: #dc2626; font-size: 13px; font-weight: 500; align-items: center; gap: 6px;">
                        <span class="dashicons dashicons-warning" style="vertical-align: middle;"></span>
                        <span><?php esc_html_e( 'Please select or upload a Google Service Account JSON key before continuing.', 'revboost-store-data-sync' ); ?></span>
                    </div>
                    <div style="margin-left: auto;">
                        <button type="button" class="button button-primary button-hero revsheet-btn-next" data-next="2" id="revsheet-wizard-btn-next-step1" disabled="disabled" style="opacity: 0.5; cursor: not-allowed;">
                            <?php esc_html_e( 'Next', 'revboost-store-data-sync' ); ?>
                            <span class="dashicons dashicons-arrow-right-alt"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ======================================================= -->
            <!-- STEP 2: Sync Source & Mode (COMPACT, NO SCROLLING!)     -->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step" id="wizard-step-2">
                <div class="revsheet-step-header compact-header">
                    <h2><?php esc_html_e( 'Step 2: Choose What You Want To Sync & Direction', 'revboost-store-data-sync' ); ?></h2>
                    <p class="description">
                        <?php esc_html_e( 'Name your sync task, pick the data type, and select how data flows.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <div class="revsheet-form-group compact-group">
                    <label for="revsheet_task_name" class="revsheet-label">
                        <?php esc_html_e( 'Sync Task Name', 'revboost-store-data-sync' ); ?>
                        <span class="required">*</span>
                    </label>
                    <input type="text" id="revsheet_task_name" name="task_name" class="regular-text revsheet-input" placeholder="<?php esc_attr_e( 'e.g. WooCommerce Live Products Sync', 'revboost-store-data-sync' ); ?>" value="WooCommerce Products Sync">
                </div>

                <!-- 2.1 Compact Data Type Selection (5 Types Only, NO DB Backup!) -->
                <div class="revsheet-form-group compact-group">
                    <label class="revsheet-label">
                        <?php esc_html_e( 'Select Data Source / Feature Type', 'revboost-store-data-sync' ); ?>
                        <span class="required">*</span>
                    </label>
                    <div class="revsheet-compact-source-grid">
                        
                        <!-- WooCommerce Products -->
                        <label class="revsheet-compact-card active" data-type="product">
                            <input type="radio" name="sync_source" value="product" checked class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-product">
                                    <span class="dashicons dashicons-cart"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <h4><?php esc_html_e( 'Products', 'revboost-store-data-sync' ); ?></h4>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'WooCommerce Catalog', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- WooCommerce Orders -->
                        <label class="revsheet-compact-card" data-type="order">
                            <input type="radio" name="sync_source" value="order" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-order">
                                    <span class="dashicons dashicons-clipboard"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <h4><?php esc_html_e( 'Orders', 'revboost-store-data-sync' ); ?></h4>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'WooCommerce Orders', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- WordPress Users -->
                        <label class="revsheet-compact-card" data-type="user">
                            <input type="radio" name="sync_source" value="user" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-user">
                                    <span class="dashicons dashicons-admin-users"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <h4><?php esc_html_e( 'Users', 'revboost-store-data-sync' ); ?></h4>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'Customers & Staff', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- Posts & Pages -->
                        <label class="revsheet-compact-card" data-type="post">
                            <input type="radio" name="sync_source" value="post" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-post">
                                    <span class="dashicons dashicons-admin-post"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <h4><?php esc_html_e( 'Posts & CPT', 'revboost-store-data-sync' ); ?></h4>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'Blog Articles & Pages', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- Visitor Tracking -->
                        <label class="revsheet-compact-card" data-type="visitor">
                            <input type="radio" name="sync_source" value="visitor" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-visitor">
                                    <span class="dashicons dashicons-visibility"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <h4><?php esc_html_e( 'Visitors', 'revboost-store-data-sync' ); ?></h4>
                                        <span class="revsheet-tooltip-wrap">
                                            <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Visitor Collection: Frontend Only (Products/Pages), Dashboard Only (/wp-admin/), or Both.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                                            <span class="revsheet-tooltip-box">
                                                <strong><?php esc_html_e( 'Visitor Collection Scope', 'revboost-store-data-sync' ); ?></strong>
                                                <?php esc_html_e( 'Configure in Filters (Step 4):', 'revboost-store-data-sync' ); ?><br>
                                                • <em>Frontend:</em> <?php esc_html_e( 'Single products, shop catalog & pages (Default)', 'revboost-store-data-sync' ); ?><br>
                                                • <em>Dashboard:</em> <?php esc_html_e( '/wp-admin/ visits only', 'revboost-store-data-sync' ); ?><br>
                                                • <em>Both:</em> <?php esc_html_e( 'Collects both Frontend & Dashboard', 'revboost-store-data-sync' ); ?>
                                            </span>
                                        </span>
                                    </div>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'Live Traffic Analytics', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- Abandoned Cart / Checkout Draft Leads -->
                        <label class="revsheet-compact-card" data-type="abandoned_cart">
                            <input type="radio" name="sync_source" value="abandoned_cart" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-abandoned">
                                    <span class="dashicons dashicons-undo"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <h4><?php esc_html_e( 'Abandoned Leads', 'revboost-store-data-sync' ); ?></h4>
                                        <span class="revsheet-badge-pill-new" style="background: #10b981; color: #fff; font-size: 10px; padding: 1px 6px; border-radius: 10px; font-weight: 700;">WhatsApp</span>
                                    </div>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'Checkout Drafts Recovery', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- Out of Stock / Back-in-Stock Requests -->
                        <label class="revsheet-compact-card" data-type="stock_request">
                            <input type="radio" name="sync_source" value="stock_request" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-card-inner">
                                <div class="revsheet-card-icon card-icon-stockreq" style="background: rgba(16, 185, 129, 0.12); color: #16a34a;">
                                    <span class="dashicons dashicons-bell"></span>
                                </div>
                                <div class="revsheet-compact-meta">
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <h4><?php esc_html_e( 'Stock Requests', 'revboost-store-data-sync' ); ?></h4>
                                        <span class="revsheet-badge-pill-new" style="background: #16a34a; color: #fff; font-size: 10px; padding: 1px 6px; border-radius: 10px; font-weight: 700;">WhatsApp</span>
                                    </div>
                                    <span class="revsheet-compact-sub"><?php esc_html_e( 'Back-in-Stock Alerts', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                    </div>
                </div>

                <!-- 2.2 Compact Direction Selection (Bidirectional First, plus Backup) -->
                <div class="revsheet-form-group compact-group" style="margin-top: 16px;">
                    <label class="revsheet-label">
                        <?php esc_html_e( 'Select Sync Direction & Workflow', 'revboost-store-data-sync' ); ?>
                        <span class="required">*</span>
                    </label>
                    <div class="revsheet-compact-direction-grid">

                        <!-- 1. Two-Way Sync (Bidirectional Realtime) - FIRST -->
                        <label class="revsheet-compact-dir-card active" data-direction="two_way">
                            <input type="radio" name="sync_direction" value="two_way" checked class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-dir-inner">
                                <div class="revsheet-direction-indicator compact-dir-indicator">
                                    <span class="badge-icon icon-wp"><span class="dashicons dashicons-wordpress"></span></span>
                                    <span class="dashicons dashicons-randomize dir-arrow-twoway"></span>
                                    <span class="badge-icon icon-sheet"><span class="dashicons dashicons-media-spreadsheet"></span></span>
                                </div>
                                <div class="revsheet-compact-dir-text">
                                    <strong><?php esc_html_e( 'Two-Way Sync: WP ⇄ Google Sheet', 'revboost-store-data-sync' ); ?></strong>
                                    <span class="revsheet-benefit-chip chip-appscript"><?php esc_html_e( 'Bidirectional Realtime', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>
                        
                        <!-- 2. One-Way: WP to Google Sheet -->
                        <label class="revsheet-compact-dir-card" data-direction="wp_to_sheet">
                            <input type="radio" name="sync_direction" value="wp_to_sheet" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-dir-inner">
                                <div class="revsheet-direction-indicator compact-dir-indicator">
                                    <span class="badge-icon icon-wp"><span class="dashicons dashicons-wordpress"></span></span>
                                    <span class="dashicons dashicons-arrow-right-alt dir-arrow"></span>
                                    <span class="badge-icon icon-sheet"><span class="dashicons dashicons-media-spreadsheet"></span></span>
                                </div>
                                <div class="revsheet-compact-dir-text">
                                    <strong><?php esc_html_e( 'One-Way: WP ➔ Google Sheet', 'revboost-store-data-sync' ); ?></strong>
                                    <span class="revsheet-benefit-chip"><?php esc_html_e( 'Push/Export (No Apps Script)', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- 3. One-Way: Google Sheet to WP -->
                        <label class="revsheet-compact-dir-card" data-direction="sheet_to_wp">
                            <input type="radio" name="sync_direction" value="sheet_to_wp" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-dir-inner">
                                <div class="revsheet-direction-indicator compact-dir-indicator">
                                    <span class="badge-icon icon-sheet"><span class="dashicons dashicons-media-spreadsheet"></span></span>
                                    <span class="dashicons dashicons-arrow-right-alt dir-arrow"></span>
                                    <span class="badge-icon icon-wp"><span class="dashicons dashicons-wordpress"></span></span>
                                </div>
                                <div class="revsheet-compact-dir-text">
                                    <strong><?php esc_html_e( 'One-Way: Google Sheet ➔ WP', 'revboost-store-data-sync' ); ?></strong>
                                    <span class="revsheet-benefit-chip"><?php esc_html_e( 'Direct Fetch / Import', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                        <!-- 4. Backup: WP to Google Sheet -->
                        <label class="revsheet-compact-dir-card" data-direction="backup">
                            <input type="radio" name="sync_direction" value="backup" class="revsheet-radio-hidden">
                            <div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>
                            <div class="revsheet-compact-dir-inner">
                                <div class="revsheet-direction-indicator compact-dir-indicator">
                                    <span class="badge-icon icon-wp"><span class="dashicons dashicons-database"></span></span>
                                    <span class="dashicons dashicons-arrow-right-alt dir-arrow"></span>
                                    <span class="badge-icon icon-sheet"><span class="dashicons dashicons-media-spreadsheet"></span></span>
                                </div>
                                <div class="revsheet-compact-dir-text">
                                    <strong><?php esc_html_e( 'Backup: WP ➔ Google Sheet', 'revboost-store-data-sync' ); ?></strong>
                                    <span class="revsheet-benefit-chip chip-neutral"><?php esc_html_e( 'Manual Snapshot / Backup', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </label>

                    </div>
                </div>

                <div class="revsheet-wizard-buttons compact-buttons">
                    <button type="button" class="button button-secondary revsheet-btn-prev" data-prev="1">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <?php esc_html_e( 'Back to Credentials', 'revboost-store-data-sync' ); ?>
                    </button>
                    <button type="button" class="button button-primary button-hero revsheet-btn-next" data-next="3">
                        <?php esc_html_e( 'Next: Connect Google Sheet', 'revboost-store-data-sync' ); ?>
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </button>
                </div>
            </div>

            <!-- ======================================================= -->
            <!-- STEP 3: Google Sheet Destination (Create New / Existing)-->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step" id="wizard-step-3">
                <div class="revsheet-step-header">
                    <h2><?php esc_html_e( 'Step 3: Connect Google Sheet Destination', 'revboost-store-data-sync' ); ?></h2>
                    <p class="description">
                        <?php esc_html_e( 'Enter your Google Sheet URL and worksheet tab name. If the tab does not exist in your spreadsheet, it will be automatically created.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <div class="revsheet-card revsheet-inner-card">
                    <!-- 1-Click Fresh Sheet Helper -->
                    <div style="margin-bottom: 20px; padding: 14px 18px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="dashicons dashicons-media-spreadsheet" style="color: #10b981; font-size: 20px; width: 20px; height: 20px;"></span>
                                <strong style="color: var(--rev-slate-800); font-size: 13.5px;"><?php esc_html_e( 'Need a fresh Google Sheet?', 'revboost-store-data-sync' ); ?></strong>
                            </div>
                            <p style="margin: 4px 0 0; color: var(--rev-slate-600); font-size: 12px; line-height: 1.4;">
                                <?php esc_html_e( 'Click to open a new blank sheet in your Google account in 1 second, then copy & paste its browser URL below.', 'revboost-store-data-sync' ); ?>
                            </p>
                        </div>
                        <a href="https://sheets.new" target="_blank" class="button button-secondary" style="font-weight: 600; display: inline-flex; align-items: center; gap: 5px; color: var(--rev-primary);">
                            <span class="dashicons dashicons-external" style="margin-top: 1px;"></span>
                            <?php esc_html_e( 'Open sheets.new ↗', 'revboost-store-data-sync' ); ?>
                        </a>
                    </div>

                    <div class="revsheet-form-group">
                        <label for="revsheet_spreadsheet_id" class="revsheet-label">
                            <?php esc_html_e( 'Add Google Sheet URL', 'revboost-store-data-sync' ); ?>
                            <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Copy the URL from your browser address bar when viewing your Google Sheet', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                            <span class="required">*</span>
                        </label>
                        <p class="revsheet-field-desc">
                            <?php esc_html_e( 'Copy the URL of your Google Sheet and paste it here. Our system will automatically verify and connect it.', 'revboost-store-data-sync' ); ?>
                        </p>
                        <input type="text" id="revsheet_spreadsheet_id" name="spreadsheet_id" class="regular-text revsheet-input" placeholder="https://docs.google.com/spreadsheets/d/1BxiMVs0XRA5nFM.../edit#gid=0">
                    </div>

                    <div class="revsheet-form-group" style="margin-top: 18px; max-width: 500px;">
                        <label for="revsheet_existing_tab_name" class="revsheet-label">
                            <?php esc_html_e( 'Sheet Tab / Worksheet Name', 'revboost-store-data-sync' ); ?>
                            <span class="revsheet-info-icon" title="<?php esc_attr_e( 'The tab name in your Google Sheet. If it does not exist, it will be automatically created.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                            <span class="required">*</span>
                        </label>
                        <p class="revsheet-field-desc">
                            <?php esc_html_e( 'Enter the sheet tab name (default: Sheet1). If it doesn\'t exist in the sheet, it will be auto-created.', 'revboost-store-data-sync' ); ?>
                        </p>
                        <input type="text" id="revsheet_existing_tab_name" name="existing_tab_name" class="regular-text revsheet-input" value="Sheet1" placeholder="Sheet1">
                        <input type="hidden" id="revsheet_start_row" name="start_row" value="2">
                        <input type="hidden" id="revsheet_sheet_gid" name="sheet_gid" value="0">
                        <input type="hidden" id="revsheet_raw_spreadsheet_id" name="raw_spreadsheet_id" value="">
                    </div>

                    <div id="revsheet-connection-status" class="revsheet-test-result" style="display: none; margin-top: 16px;"></div>
                </div>


                <div class="revsheet-wizard-buttons" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 24px;">
                    <div>
                        <button type="button" class="button button-secondary revsheet-btn-prev" data-prev="2">
                            <span class="dashicons dashicons-arrow-left-alt"></span>
                            <?php esc_html_e( 'Back', 'revboost-store-data-sync' ); ?>
                        </button>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px;">
                        <button type="button" class="button button-primary button-hero revsheet-btn-next revsheet-btn-hidden" data-next="4" id="revsheet-wizard-btn-next-step3" style="display: none !important;">
                            <span class="revsheet-btn-text"><?php esc_html_e( 'Next: Configure Fields & Headers', 'revboost-store-data-sync' ); ?></span>
                            <span class="dashicons dashicons-arrow-right-alt"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ======================================================= -->
            <!-- STEP 4: Field Mapping & Sheet Headers                   -->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step" id="wizard-step-4">
                <div class="revsheet-step-header">
                    <h2><?php esc_html_e( 'Step 4: Choose Fields & Configure Sheet Headers', 'revboost-store-data-sync' ); ?></h2>
                    <p class="description">
                        <?php esc_html_e( 'Select the specific fields you want to include. The chosen labels will be automatically created as Row 1 headers in your Google Sheet.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <div class="revsheet-notice-banner banner-info">
                    <span class="dashicons dashicons-info"></span>
                    <div>
                        <strong><?php esc_html_e( 'Automatic Row 1 Header Sync:', 'revboost-store-data-sync' ); ?></strong>
                        <?php esc_html_e( 'When this task runs, the plugin writes these column labels as the header row in your Google Sheet automatically.', 'revboost-store-data-sync' ); ?>
                    </div>
                </div>

                <!-- ======================================================= -->
                <!-- DYNAMIC SOURCE FILTERS (Products, Orders, Posts, Users) -->
                <!-- ======================================================= -->

                <!-- 1. PRODUCT FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-product" style="margin-top: 18px; margin-bottom: 20px; border-left: 4px solid var(--rev-primary); background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--rev-primary-light); color: var(--rev-primary); display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-category" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'Product Filters (Category & Status)', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Sync products by specific WooCommerce categories and publication status.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: var(--rev-primary-light); color: var(--rev-primary); font-weight: 600;"><?php esc_html_e( 'Product Filter', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div class="revsheet-grid-2col" style="gap: 20px;">
                        <div>
                            <label class="revsheet-label" for="revsheet_export_categories">
                                <?php esc_html_e( 'Select Product Categories:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <div class="revsheet-select2-wrapper" style="position: relative; width: 100%;">
                                <select id="revsheet_export_categories" name="export_categories[]" class="revsheet-category-select2" multiple="multiple" style="width: 100%;" data-placeholder="<?php esc_attr_e( 'Select categories (Leave empty for All)...', 'revboost-store-data-sync' ); ?>">
                                    <?php
                                    if ( taxonomy_exists( 'product_cat' ) ) {
                                        $product_cats = get_terms( [
                                            'taxonomy'   => 'product_cat',
                                            'hide_empty' => false,
                                        ] );
                                        if ( ! empty( $product_cats ) && ! is_wp_error( $product_cats ) ) {
                                            foreach ( $product_cats as $cat ) {
                                                printf(
                                                    '<option value="%s">%s (%d %s)</option>',
                                                    esc_attr( $cat->slug ),
                                                    esc_html( $cat->name ),
                                                    intval( $cat->count ),
                                                    esc_html__( 'products', 'revboost-store-data-sync' )
                                                );
                                            }
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-tag" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: var(--rev-primary);"></span>
                                <?php esc_html_e( 'Leave empty to sync all categories.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>

                        <div>
                            <label class="revsheet-label" for="revsheet_export_post_status">
                                <?php esc_html_e( 'Product Status Filter:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <select id="revsheet_export_post_status" name="export_post_status" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                                <option value="publish" selected><?php esc_html_e( 'Published Products Only (publish)', 'revboost-store-data-sync' ); ?></option>
                                <option value="draft"><?php esc_html_e( 'Draft Products Only (draft)', 'revboost-store-data-sync' ); ?></option>
                                <option value="all"><?php esc_html_e( 'All Statuses (Published, Drafts, Pending)', 'revboost-store-data-sync' ); ?></option>
                                <option value="pending"><?php esc_html_e( 'Pending Review Only (pending)', 'revboost-store-data-sync' ); ?></option>
                                <option value="private"><?php esc_html_e( 'Private Products Only (private)', 'revboost-store-data-sync' ); ?></option>
                            </select>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #10b981;"></span>
                                <?php esc_html_e( 'Choose to sync only Published products, Drafts, or all statuses.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>
                    
                    <!-- B2B Wholesale: Auto-Split Sheets by Category Toggle -->
                    <div class="revsheet-b2b-category-split-box" style="grid-column: 1 / -1; margin-top: 6px; padding: 14px 18px; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px;">
                            <div style="display: flex; align-items: flex-start; gap: 12px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #16a34a; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">
                                    <span class="dashicons dashicons-category" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <label for="revsheet_split_by_category" style="font-size: 13.5px; font-weight: 700; color: #166534; cursor: pointer; display: flex; align-items: center; gap: 8px; margin: 0;">
                                        <?php esc_html_e( 'Auto-Create Sheet Tabs by Category (B2B Wholesale)', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-badge-tag" style="background: #16a34a; color: #fff; font-size: 10px; padding: 2px 7px; border-radius: 6px; font-weight: 700; letter-spacing: 0.3px;"><?php esc_html_e( 'B2B Wholesale', 'revboost-store-data-sync' ); ?></span>
                                    </label>
                                    <p style="margin: 4px 0 0; font-size: 12px; color: #15803d; line-height: 1.45;">
                                        <?php esc_html_e( 'Automatically creates a dedicated tab in your Google Sheet for your selected product categories (e.g. Tab: Men, Tab: Shoes, Tab: Electronics) and synchronizes products directly into those tabs. Any category tab can be edited in Google Sheets and seamlessly syncs back!', 'revboost-store-data-sync' ); ?>
                                    </p>
                                </div>
                            </div>
                            <label class="revsheet-switch" style="flex-shrink: 0; margin: 0;">
                                <input type="checkbox" id="revsheet_split_by_category" name="split_by_category" value="1">
                                <span class="revsheet-slider round"></span>
                            </label>
                        </div>

                        <!-- Specific Categories Picker for Auto-Tab Creation -->
                        <div id="revsheet_split_categories_wrap" style="display: none; margin-top: 14px; padding-top: 14px; border-top: 1px dashed #86efac;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 6px; flex-wrap: wrap;">
                                <label class="revsheet-label" for="revsheet_split_categories" style="margin: 0; color: #166534; font-size: 12.5px; font-weight: 700;">
                                    <?php esc_html_e( 'Select Specific Categories to Create Tabs:', 'revboost-store-data-sync' ); ?>
                                </label>
                                <div style="display: inline-flex; gap: 6px;">
                                    <button type="button" class="button button-small" id="revsheet_split_cats_select_all" style="font-size: 11px; min-height: 24px; line-height: 22px; padding: 0 8px; border-color: #86efac; color: #166534; background: #ffffff;">
                                        <?php esc_html_e( 'Select All', 'revboost-store-data-sync' ); ?>
                                    </button>
                                    <button type="button" class="button button-small" id="revsheet_split_cats_clear" style="font-size: 11px; min-height: 24px; line-height: 22px; padding: 0 8px; border-color: #cbd5e1; color: #475569; background: #ffffff;">
                                        <?php esc_html_e( 'Clear', 'revboost-store-data-sync' ); ?>
                                    </button>
                                </div>
                            </div>
                            <div class="revsheet-select2-wrapper" style="position: relative; width: 100%; background: #ffffff; border-radius: 6px;">
                                <select id="revsheet_split_categories" name="split_categories[]" class="revsheet-category-select2" multiple="multiple" style="width: 100%;" data-placeholder="<?php esc_attr_e( 'Choose specific categories to create tabs for (Leave empty for All)...', 'revboost-store-data-sync' ); ?>">
                                    <?php
                                    if ( ! empty( $product_cats ) && ! is_wp_error( $product_cats ) ) {
                                        foreach ( $product_cats as $cat ) {
                                            printf(
                                                '<option value="%s">%s (%d %s)</option>',
                                                esc_attr( $cat->slug ),
                                                esc_html( $cat->name ),
                                                intval( $cat->count ),
                                                esc_html__( 'products', 'revboost-store-data-sync' )
                                            );
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <span class="revsheet-field-hint" style="margin-top: 6px; color: #15803d;">
                                <span class="dashicons dashicons-filter" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #16a34a;"></span>
                                <?php esc_html_e( 'Only the categories you select here will have tabs created in Google Sheets. Leave empty to create tabs for all synced categories.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>
                    </div>
                    </div>
                </div>

                <!-- 2. ORDER FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-order" style="display: none; margin-top: 18px; margin-bottom: 20px; border-left: 4px solid #10b981; background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-cart" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'Order Status & Date Filter (Sync by Status)', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Choose which WooCommerce order statuses and date ranges to synchronize to Google Sheets.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: #dcfce7; color: #15803d; font-weight: 600;"><?php esc_html_e( 'Order Filter', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div>
                        <label class="revsheet-label" for="revsheet_export_order_status">
                            <?php esc_html_e( 'Filter by Order Status:', 'revboost-store-data-sync' ); ?>
                        </label>
                        <select id="revsheet_export_order_status" name="export_order_status" class="revsheet-select" style="width: 100%; max-width: 480px; height: 42px; border-radius: 6px;">
                            <option value="all" selected><?php esc_html_e( 'All Order Statuses (Completed, Processing, On Hold, etc.)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-completed"><?php esc_html_e( 'Completed Orders Only (wc-completed)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-processing"><?php esc_html_e( 'Processing Orders Only (wc-processing)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-on-hold"><?php esc_html_e( 'On Hold Orders Only (wc-on-hold)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-pending"><?php esc_html_e( 'Pending Payment Orders Only (wc-pending)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-cancelled"><?php esc_html_e( 'Cancelled Orders Only (wc-cancelled)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-refunded"><?php esc_html_e( 'Refunded Orders Only (wc-refunded)', 'revboost-store-data-sync' ); ?></option>
                            <option value="wc-failed"><?php esc_html_e( 'Failed Orders Only (wc-failed)', 'revboost-store-data-sync' ); ?></option>
                        </select>
                        <span class="revsheet-field-hint" style="margin-top: 6px;">
                            <span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #10b981;"></span>
                            <?php esc_html_e( 'Select an order status or sync all historical order statuses.', 'revboost-store-data-sync' ); ?>
                        </span>
                    </div>
                </div>

                <!-- 3. POST FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-post" style="display: none; margin-top: 18px; margin-bottom: 20px; border-left: 4px solid var(--rev-purple); background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--rev-purple-light); color: var(--rev-purple); display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-admin-post" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'Post Filters (Post Type, Category & Status)', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Sync WordPress posts or Custom Post Types (CPTs) by type, category, and status.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: var(--rev-purple-light); color: var(--rev-purple); font-weight: 600;"><?php esc_html_e( 'Post / CPT Filter', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label class="revsheet-label" for="revsheet_export_post_type">
                            <?php esc_html_e( 'Post Type / Custom Post Type (CPT):', 'revboost-store-data-sync' ); ?>
                        </label>
                        <select id="revsheet_export_post_type" name="export_post_type" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                            <option value="all" selected><?php esc_html_e( 'All Post Types (Posts & All CPTs)', 'revboost-store-data-sync' ); ?></option>
                            <?php
                            $revsheet_syncable_post_types = function_exists( 'revsheet_get_syncable_post_types' ) ? revsheet_get_syncable_post_types() : [];
                            foreach ( $revsheet_syncable_post_types as $pt_slug => $pt_obj ) :
                                $pt_label = ( is_object( $pt_obj ) && ! empty( $pt_obj->labels->name ) ) ? $pt_obj->labels->name : ucfirst( $pt_slug );
                                ?>
                                <option value="<?php echo esc_attr( $pt_slug ); ?>">
                                    <?php echo esc_html( sprintf( '%s (%s)', $pt_label, $pt_slug ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="revsheet-field-hint" style="margin-top: 6px;">
                            <span class="dashicons dashicons-category" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: var(--rev-purple);"></span>
                            <?php esc_html_e( 'Choose a specific Custom Post Type (CPT) or sync all public post types (pages excluded).', 'revboost-store-data-sync' ); ?>
                        </span>
                    </div>

                    <div class="revsheet-grid-2col" style="gap: 20px;">
                        <div>
                            <label class="revsheet-label" for="revsheet_export_post_categories">
                                <?php esc_html_e( 'Filter by Post Category:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <div class="revsheet-select2-wrapper" style="position: relative; width: 100%;">
                                <select id="revsheet_export_post_categories" name="export_post_categories[]" class="revsheet-select revsheet-category-select2" multiple="multiple" style="width: 100%;" data-placeholder="<?php esc_attr_e( 'Select categories (Leave empty for All)...', 'revboost-store-data-sync' ); ?>">
                                    <?php
                                    $categories = get_categories( [ 'hide_empty' => false ] );
                                    if ( ! empty( $categories ) ) {
                                        foreach ( $categories as $pcat ) {
                                            printf(
                                                '<option value="%s">%s (%d %s)</option>',
                                                esc_attr( $pcat->term_id ),
                                                esc_html( $pcat->name ),
                                                intval( $pcat->count ),
                                                esc_html__( 'posts', 'revboost-store-data-sync' )
                                            );
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-tag" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: var(--rev-purple);"></span>
                                <?php esc_html_e( 'Leave empty to sync posts from all categories.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>

                        <div>
                            <label class="revsheet-label" for="revsheet_export_post_status_select">
                                <?php esc_html_e( 'Post Status Filter:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <select id="revsheet_export_post_status_select" name="export_post_status" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                                <option value="publish" selected><?php esc_html_e( 'Published Posts Only (publish)', 'revboost-store-data-sync' ); ?></option>
                                <option value="draft"><?php esc_html_e( 'Draft Posts Only (draft)', 'revboost-store-data-sync' ); ?></option>
                                <option value="all"><?php esc_html_e( 'All Statuses (Published, Drafts, Scheduled, Pending)', 'revboost-store-data-sync' ); ?></option>
                                <option value="pending"><?php esc_html_e( 'Pending Review Only (pending)', 'revboost-store-data-sync' ); ?></option>
                                <option value="future"><?php esc_html_e( 'Scheduled Posts Only (future)', 'revboost-store-data-sync' ); ?></option>
                                <option value="private"><?php esc_html_e( 'Private Posts Only (private)', 'revboost-store-data-sync' ); ?></option>
                            </select>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #10b981;"></span>
                                <?php esc_html_e( 'Choose which post publication statuses to export.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 4. USER FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-user" style="display: none; margin-top: 18px; margin-bottom: 20px; border-left: 4px solid var(--rev-amber); background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--rev-amber-light); color: var(--rev-amber); display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-admin-users" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'User Filters (Sync by Role)', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Choose which user roles to synchronize to Google Sheets.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: var(--rev-amber-light); color: #b45309; font-weight: 600;"><?php esc_html_e( 'User Filter', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div style="max-width: 480px;">
                        <label class="revsheet-label" for="revsheet_export_user_role">
                            <?php esc_html_e( 'Filter by User Role:', 'revboost-store-data-sync' ); ?>
                        </label>
                        <select id="revsheet_export_user_role" name="export_user_role" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                            <option value="all" selected><?php esc_html_e( 'All User Roles (Customers, Admins, Subscribers, etc.)', 'revboost-store-data-sync' ); ?></option>
                            <option value="customer"><?php esc_html_e( 'Customers Only (customer)', 'revboost-store-data-sync' ); ?></option>
                            <option value="subscriber"><?php esc_html_e( 'Subscribers Only (subscriber)', 'revboost-store-data-sync' ); ?></option>
                            <option value="administrator"><?php esc_html_e( 'Administrators Only (administrator)', 'revboost-store-data-sync' ); ?></option>
                            <option value="shop_manager"><?php esc_html_e( 'Shop Managers Only (shop_manager)', 'revboost-store-data-sync' ); ?></option>
                        </select>
                        <span class="revsheet-field-hint" style="margin-top: 6px;">
                            <span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #10b981;"></span>
                            <?php esc_html_e( 'Select a specific role or synchronize all users.', 'revboost-store-data-sync' ); ?>
                        </span>
                    </div>
                </div>

                <!-- 5. VISITOR FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-visitor" style="display: none; margin-top: 18px; margin-bottom: 20px; border-left: 4px solid #10b981; background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(16, 185, 129, 0.12); color: #059669; display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-visibility" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'Visitor Tracking Scope & Filters', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Choose which visitors to collect and stream into your Google Sheet.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: rgba(16, 185, 129, 0.12); color: #059669; font-weight: 600;"><?php esc_html_e( 'Visitor Scope', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div style="max-width: 640px;">
                        <!-- Unified Visitor Collection Scope Box -->
                        <div class="revsheet-scope-guide-box" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-left: 4px solid #10b981; border-radius: 8px; padding: 16px 18px; box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);">
                            <!-- Header & Label inside box -->
                            <div style="margin-bottom: 8px;">
                                <label class="revsheet-label" for="revsheet_visitor_track_scope" style="font-weight: 700; font-size: 13.5px; color: #0f172a; margin-bottom: 0; display: flex; align-items: center; gap: 6px;">
                                    <span class="dashicons dashicons-visibility" style="color: #10b981; font-size: 18px; width: 18px; height: 18px;"></span>
                                    <?php esc_html_e( 'Visitor Collection Scope:', 'revboost-store-data-sync' ); ?>
                                    <span class="revsheet-tooltip-wrap">
                                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Choose what to track: Frontend Site Only, Both Frontend & Admin, or Admin Dashboard Only.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                                        <span class="revsheet-tooltip-box">
                                            <strong><?php esc_html_e( 'Visitor Collection Scope', 'revboost-store-data-sync' ); ?></strong>
                                            <?php esc_html_e( 'Choose which visits to record in your Google Sheet.', 'revboost-store-data-sync' ); ?>
                                        </span>
                                    </span>
                                </label>
                            </div>

                            <!-- Select Dropdown inside box -->
                            <div style="margin-bottom: 14px;">
                                <select id="revsheet_visitor_track_scope" name="visitor_track_scope" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; font-weight: 500; font-size: 13px; color: #1e293b;">
                                    <option value="frontend" selected><?php esc_html_e( 'Frontend Site Only (Recommended: Single Products, Shop, Pages)', 'revboost-store-data-sync' ); ?></option>
                                    <option value="both"><?php esc_html_e( 'Both Frontend & Admin Dashboard', 'revboost-store-data-sync' ); ?></option>
                                    <option value="admin"><?php esc_html_e( 'Admin Dashboard Only (/wp-admin/)', 'revboost-store-data-sync' ); ?></option>
                                </select>
                            </div>

                            <!-- Scope Guide breakdown inside box -->
                            <div style="border-top: 1px solid #e2e8f0; padding-top: 12px; display: flex; flex-direction: column; gap: 8px; font-size: 12px; line-height: 1.5;">
                                <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px;">
                                    <?php esc_html_e( 'Scope Breakdown:', 'revboost-store-data-sync' ); ?>
                                </div>
                                <div class="revsheet-scope-row is-active" data-scope="frontend" style="display: flex; align-items: flex-start; gap: 8px; padding: 6px 8px; border-radius: 6px; background: rgba(255, 255, 255, 0.95); box-shadow: 0 1px 2px rgba(0,0,0,0.04); transition: all 0.2s ease;">
                                    <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; white-space: nowrap;">
                                        <?php esc_html_e( 'Frontend Site Only', 'revboost-store-data-sync' ); ?>
                                    </span>
                                    <span style="color: #334155;">
                                        <strong style="color: #15803d;"><?php esc_html_e( '(Recommended)', 'revboost-store-data-sync' ); ?></strong> <?php esc_html_e( 'Tracks customer visits on WooCommerce Single Products, Shop Catalog, Cart & Frontend Pages. Excludes internal /wp-admin/ visits.', 'revboost-store-data-sync' ); ?>
                                    </span>
                                </div>
                                <div class="revsheet-scope-row" data-scope="both" style="display: flex; align-items: flex-start; gap: 8px; padding: 6px 8px; border-radius: 6px; opacity: 0.75; transition: all 0.2s ease;">
                                    <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; white-space: nowrap;">
                                        <?php esc_html_e( 'Both Frontend & Admin', 'revboost-store-data-sync' ); ?>
                                    </span>
                                    <span style="color: #334155;">
                                        <?php esc_html_e( 'Tracks all visits across both customer-facing storefront pages and the /wp-admin/ admin dashboard.', 'revboost-store-data-sync' ); ?>
                                    </span>
                                </div>
                                <div class="revsheet-scope-row" data-scope="admin" style="display: flex; align-items: flex-start; gap: 8px; padding: 6px 8px; border-radius: 6px; opacity: 0.75; transition: all 0.2s ease;">
                                    <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; white-space: nowrap;">
                                        <?php esc_html_e( 'Admin Dashboard Only', 'revboost-store-data-sync' ); ?>
                                    </span>
                                    <span style="color: #334155;">
                                        <?php esc_html_e( 'Tracks only internal administrative visits inside /wp-admin/. Customer product and storefront visits are ignored.', 'revboost-store-data-sync' ); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. ABANDONED CART / CHECKOUT DRAFTS FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-abandoned_cart" style="display: none; margin-top: 18px; margin-bottom: 20px; border-left: 4px solid #f59e0b; background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(245, 158, 11, 0.12); color: #d97706; display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-undo" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'Abandoned Checkout & WhatsApp Recovery Settings', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Capture customers who start filling out checkout fields and abandon before ordering.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: rgba(245, 158, 11, 0.12); color: #d97706; font-weight: 600;"><?php esc_html_e( 'Abandoned Recovery', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div class="revsheet-grid-2col" style="gap: 20px;">
                        <div>
                            <label class="revsheet-label" for="revsheet_abandoned_delay">
                                <?php esc_html_e( 'Inactivity Delay (Mark Abandoned After):', 'revboost-store-data-sync' ); ?>
                            </label>
                            <select id="revsheet_abandoned_delay" name="abandoned_delay" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                                <option value="0"><?php esc_html_e( 'Instant (Sync Now / Immediately)', 'revboost-store-data-sync' ); ?></option>
                                <option value="5"><?php esc_html_e( '5 Minutes of Inactivity', 'revboost-store-data-sync' ); ?></option>
                                <option value="15"><?php esc_html_e( '15 Minutes of Inactivity', 'revboost-store-data-sync' ); ?></option>
                                <option value="30"><?php esc_html_e( '30 Minutes of Inactivity', 'revboost-store-data-sync' ); ?></option>
                                <option value="60" selected><?php esc_html_e( '1 Hour (Recommended: Wait 60 mins before syncing)', 'revboost-store-data-sync' ); ?></option>
                                <option value="120"><?php esc_html_e( '2 Hours of Inactivity', 'revboost-store-data-sync' ); ?></option>
                            </select>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-clock" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #f59e0b;"></span>
                                <?php esc_html_e( 'Ensures active customers who are in the middle of placing an order are not synced as abandoned.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>

                        <div>
                            <label class="revsheet-label" for="revsheet_abandoned_phone_required">
                                <?php esc_html_e( 'Phone Number Filter:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <select id="revsheet_abandoned_phone_required" name="abandoned_phone_required" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                                <option value="yes" selected><?php esc_html_e( 'Only Sync When Phone Number Is Entered (Recommended)', 'revboost-store-data-sync' ); ?></option>
                                <option value="no"><?php esc_html_e( 'Sync All (Even with only Name or Email)', 'revboost-store-data-sync' ); ?></option>
                            </select>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-smartphone" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #10b981;"></span>
                                <?php esc_html_e( 'Ensures every row in Google Sheet has a WhatsApp direct chat link ready.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 7. STOCK REQUESTS (BACK IN STOCK) FILTER CARD -->
                <div class="revsheet-card revsheet-source-filter-card" id="revsheet-filter-card-stock_request" style="display: none; margin-top: 18px; margin-bottom: 20px; border-left: 4px solid #16a34a; background: #ffffff;">
                    <div class="revsheet-card-header" style="padding-bottom: 12px; border-bottom: 1px solid var(--rev-slate-200); margin-bottom: 16px;">
                        <div class="revsheet-card-header-left">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(22, 163, 74, 0.12); color: #16a34a; display: flex; align-items: center; justify-content: center;">
                                    <span class="dashicons dashicons-bell" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--rev-slate-800);"><?php esc_html_e( 'Stock Requests & WhatsApp Notification Filters', 'revboost-store-data-sync' ); ?></h3>
                                    <span style="font-size: 12px; color: var(--rev-slate-500);"><?php esc_html_e( 'Sync customers who requested restock alerts on out-of-stock items with direct WhatsApp messaging buttons.', 'revboost-store-data-sync' ); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="revsheet-card-header-right">
                            <span class="revsheet-badge-tag" style="background: rgba(22, 163, 74, 0.12); color: #16a34a; font-weight: 600;"><?php esc_html_e( 'Back-in-Stock Alerts', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div class="revsheet-grid-2col" style="gap: 20px;">
                        <div>
                            <label class="revsheet-label" for="revsheet_stock_req_status_filter">
                                <?php esc_html_e( 'Sync Request Status:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <select id="revsheet_stock_req_status_filter" name="stock_req_status_filter" class="revsheet-select" style="width: 100%; height: 42px; border-radius: 6px;">
                                <option value="all" selected><?php esc_html_e( 'All Requests (Pending & Restocked Items)', 'revboost-store-data-sync' ); ?></option>
                                <option value="pending"><?php esc_html_e( 'Pending Requests Only (Currently Out of Stock)', 'revboost-store-data-sync' ); ?></option>
                                <option value="restocked"><?php esc_html_e( 'Restocked Items Only (Ready to Notify)', 'revboost-store-data-sync' ); ?></option>
                            </select>
                            <span class="revsheet-field-hint" style="margin-top: 6px;">
                                <span class="dashicons dashicons-filter" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle; color: #16a34a;"></span>
                                <?php esc_html_e( 'Filter stock requests based on whether the product is currently back in stock.', 'revboost-store-data-sync' ); ?>
                            </span>
                        </div>

                        <div>
                            <label class="revsheet-label">
                                <?php esc_html_e( '1-Click WhatsApp Button Feature:', 'revboost-store-data-sync' ); ?>
                            </label>
                            <div style="padding: 10px 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; font-size: 13px; color: #166534;">
                                <span class="dashicons dashicons-yes-alt" style="color: #16a34a; vertical-align: middle;"></span>
                                <strong><?php esc_html_e( 'Auto-formatted WhatsApp Links:', 'revboost-store-data-sync' ); ?></strong>
                                <?php esc_html_e( 'Every row in your Google Sheet includes a clickable button that pre-fills customer greeting and product link.', 'revboost-store-data-sync' ); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="revsheet-fields-card">
                    <div class="revsheet-fields-header">
                        <div class="revsheet-fields-actions-left">
                            <span class="revsheet-source-label-current">
                                <?php esc_html_e( 'Selected Data Type: ', 'revboost-store-data-sync' ); ?>
                                <strong id="revsheet-current-source-title"><?php esc_html_e( 'WooCommerce Products', 'revboost-store-data-sync' ); ?></strong>
                            </span>
                        </div>
                        <div class="revsheet-fields-actions-right">
                            <button type="button" class="button button-small" id="revsheet-btn-select-all"><?php esc_html_e( 'Select All', 'revboost-store-data-sync' ); ?></button>
                            <button type="button" class="button button-small" id="revsheet-btn-deselect-all"><?php esc_html_e( 'Deselect All', 'revboost-store-data-sync' ); ?></button>
                            <button type="button" class="button button-small" id="revsheet-btn-reset-fields"><?php esc_html_e( 'Reset Defaults', 'revboost-store-data-sync' ); ?></button>
                        </div>
                    </div>

                    <!-- Search & Select Meta Field / Attribute Bar -->
                    <?php $revsheet_active_addon = apply_filters( 'revsheet_check_active_addon', false ); ?>
                    <div class="revsheet-meta-search-toolbar">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
                            <div class="revsheet-meta-search-title" style="margin-bottom: 0; display: flex; align-items: center; gap: 6px;">
                                <span class="dashicons dashicons-admin-settings"></span>
                                <strong><?php esc_html_e( 'Search & Add Custom Meta Fields / Attributes:', 'revboost-store-data-sync' ); ?></strong>
                                <?php if ( ! $revsheet_active_addon ) : ?>
                                    <span style="display: inline-flex; align-items: center; gap: 3px; background: #d97706; color: #fff; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 999px; letter-spacing: 0.4px; text-transform: uppercase;">PRO</span>
                                <?php endif; ?>
                            </div>
                            <!-- Table columns search / filter input -->
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="text" id="revsheet-table-quick-filter" class="revsheet-input" placeholder="<?php esc_attr_e( '🔍 Filter table columns (e.g. price, stock)...', 'revboost-store-data-sync' ); ?>" style="width: 250px; height: 38px; font-size: 13px; padding: 6px 12px !important; border-radius: 6px;">
                            </div>
                        </div>

                        <?php if ( $revsheet_active_addon ) : ?>
                            <div class="revsheet-meta-search-controls" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                <div class="revsheet-meta-select-wrap" style="flex: 1; min-width: 280px;">
                                    <select id="revsheet-meta-select-preset" class="revsheet-select revsheet-meta-select" style="width: 100%; height: 42px !important; min-height: 42px !important; line-height: 1.4 !important; padding: 0 32px 0 12px !important; font-size: 13px !important; border-radius: 6px !important; background-color: #fff !important;">
                                        <option value=""><?php esc_html_e( '-- Choose Custom Field / Meta Key --', 'revboost-store-data-sync' ); ?></option>
                                        <?php do_action( 'revsheet_render_custom_meta_preset_options' ); ?>
                                    </select>
                                </div>
                                <input type="text" id="revsheet-custom-key-input" class="regular-text revsheet-input" placeholder="<?php esc_attr_e( 'e.g. _custom_meta_field', 'revboost-store-data-sync' ); ?>" style="display: none; max-width: 200px; height: 42px; border-radius: 6px;">
                                <button type="button" class="button button-primary" id="revsheet-btn-add-meta-field" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 42px; padding: 0 18px; font-weight: 600; white-space: nowrap; border-radius: 6px;">
                                    <span class="dashicons dashicons-plus-alt2" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px; margin: 0;"></span>
                                    <span><?php esc_html_e( 'Add Field to Table', 'revboost-store-data-sync' ); ?></span>
                                </button>
                            </div>
                        <?php else : ?>
                            <div class="revsheet-pro-notice-box" id="revsheet-mapping-pro-notice-box" style="background: #fffdf6; border: 1px solid #f59e0b; padding: 14px 18px; border-radius: 8px; margin: 8px 0 4px 0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="font-size: 20px;">👑</span>
                                    <p style="margin: 0; font-size: 13.5px; color: #b45309; font-weight: 500; line-height: 1.5;">
                                        <strong><?php esc_html_e( 'Available in Premium Extension:', 'revboost-store-data-sync' ); ?></strong>
                                        <span id="revsheet-mapping-notice-text">
                                            <?php esc_html_e( 'Need to sync more Product fields? Unlock SKU, Categories, Tags, Weight, Dimensions, Gallery Images, Stock Management, and Custom ACF / Meta Attributes in Premium.', 'revboost-store-data-sync' ); ?>
                                        </span>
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
                    </div>

                    <!-- Dynamic Fields Table Container -->
                    <div class="revsheet-mapping-table-wrapper">
                        <table class="revsheet-mapping-table" id="revsheet-mapping-table">
                            <thead>
                                <tr>
                                    <th style="width: 8%; text-align: center;"><?php esc_html_e( 'Sync', 'revboost-store-data-sync' ); ?></th>
                                    <th style="width: 12%; text-align: center;"><?php esc_html_e( 'Sheet Col', 'revboost-store-data-sync' ); ?></th>
                                    <th style="width: 35%;"><?php esc_html_e( 'WordPress Field / Attribute', 'revboost-store-data-sync' ); ?></th>
                                    <th style="width: 45%;"><?php esc_html_e( 'Google Sheet Header Label (Row 1 - Fixed)', 'revboost-store-data-sync' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="revsheet-fields-tbody">
                                <!-- Populated dynamically by admin.js according to selected data type -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="revsheet-options-inline">
                    <label class="revsheet-checkbox-label">
                        <input type="checkbox" name="auto_freeze_header" value="1" checked>
                        <span><?php esc_html_e( 'Freeze header row (Row 1) in Google Sheet automatically', 'revboost-store-data-sync' ); ?></span>
                    </label>
                    <label class="revsheet-checkbox-label" style="margin-left: 20px;">
                        <input type="checkbox" name="auto_style_header" value="1" checked>
                        <span><?php esc_html_e( 'Apply stylish bold header styling & background color to Row 1', 'revboost-store-data-sync' ); ?></span>
                    </label>
                    <label class="revsheet-checkbox-label" id="revsheet-whatsapp-chat-option-wrap" style="margin-left: 20px; display: none;">
                        <input type="checkbox" id="revsheet_toggle_whatsapp_chat" value="1" checked>
                        <span><?php esc_html_e( 'Show WhatsApp Chat Column (1-Click Chat Link)', 'revboost-store-data-sync' ); ?></span>
                    </label>
                </div>

                <div class="revsheet-wizard-buttons">
                    <button type="button" class="button button-secondary revsheet-btn-prev" data-prev="3">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <?php esc_html_e( 'Back', 'revboost-store-data-sync' ); ?>
                    </button>
                    <button type="button" class="button button-primary button-hero revsheet-btn-next" data-next="5" id="revsheet-wizard-btn-next-step4">
                        <span class="btn-text"><?php esc_html_e( 'Next: Grant Editor Access', 'revboost-store-data-sync' ); ?></span>
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </button>
                </div>
            </div>

            <!-- ======================================================= -->
            <!-- STEP 5: Dedicated Editor Access & Real-Time Sheet Verify-->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step" id="wizard-step-5">
                <div class="revsheet-step-header">
                    <h2>
                        <?php esc_html_e( 'Give', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-pill pill-editor"><?php esc_html_e( 'Editor', 'revboost-store-data-sync' ); ?></span>
                        <?php esc_html_e( 'access to the following ID', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Google Sheets requires Editor access for the Service Account to read and write rows.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                    </h2>
                    <p class="description">
                        <?php esc_html_e( 'Copy the Service Account email on the left and share your Google Sheet with Editor permission.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <!-- 2-Column Layout: Left (Email Copy + Steps) | Right (Video Guide) -->
                <div class="revsheet-grid-2col revsheet-editor-grid" style="margin-top: 18px;">
                    <!-- Left Column: Service Account Email Box + 4 Step Instructions -->
                    <div class="revsheet-editor-instructions-col">
                        <div class="revsheet-video-card revsheet-editor-left-card">
                            <div class="revsheet-video-card-header" style="margin-bottom: 10px;">
                                <h4>
                                    <span class="dashicons dashicons-email-alt" style="color: #0F9D58; vertical-align: -2px; margin-right: 4px;"></span>
                                    <?php esc_html_e( 'Service Account Email ID', 'revboost-store-data-sync' ); ?>
                                </h4>
                                <span class="revsheet-guide-pill"><?php esc_html_e( 'Step-by-Step', 'revboost-store-data-sync' ); ?></span>
                            </div>

                            <!-- Active Service Account Email Box with Copy Button (Left-aligned) -->
                            <div class="revsheet-editor-box-container">
                                <div class="revsheet-editor-email-bar">
                                    <span class="dashicons dashicons-admin-network revsheet-email-bar-icon"></span>
                                    <input type="text" id="revsheet-editor-access-email" class="revsheet-editor-email-input" readonly value="<?php echo esc_attr( $first_email ); ?>">
                                    <button type="button" class="button button-primary revsheet-btn-copy-email" data-copy="revsheet-editor-access-email">
                                        <span class="dashicons dashicons-clipboard"></span>
                                        <span class="copy-text"><?php esc_html_e( 'Copy', 'revboost-store-data-sync' ); ?></span>
                                    </button>
                                </div>
                            </div>

                            <ol class="revsheet-editor-steps-list">
                                <li>
                                    <span class="revsheet-step-num-badge">1</span>
                                    <span class="revsheet-step-row-text">
                                        <?php esc_html_e( 'Copy the email ID from the box above', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Click the blue Copy button above.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                                    </span>
                                </li>
                                <li>
                                    <span class="revsheet-step-num-badge">2</span>
                                    <span class="revsheet-step-row-text">
                                        <?php esc_html_e( 'Go to your Google Sheet & click', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-pill pill-share"><?php esc_html_e( 'Share', 'revboost-store-data-sync' ); ?></span>
                                        <?php esc_html_e( 'button at the top-right position', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Look for the green or blue Share button in Google Sheets.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                                    </span>
                                </li>
                                <li>
                                    <span class="revsheet-step-num-badge">3</span>
                                    <span class="revsheet-step-row-text">
                                        <?php esc_html_e( 'Paste the Email ID that you copied and give', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-pill pill-editor"><?php esc_html_e( 'Editor', 'revboost-store-data-sync' ); ?></span>
                                        <?php esc_html_e( 'access', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Make sure role dropdown is set to Editor, not Viewer.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                                    </span>
                                </li>
                                <li>
                                    <span class="revsheet-step-num-badge">4</span>
                                    <span class="revsheet-step-row-text">
                                        <?php esc_html_e( 'Then, click the', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-pill pill-send"><?php esc_html_e( 'Send', 'revboost-store-data-sync' ); ?></span>
                                        <?php esc_html_e( 'or', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-pill pill-send"><?php esc_html_e( 'Share', 'revboost-store-data-sync' ); ?></span>
                                        <?php esc_html_e( 'button to confirm', 'revboost-store-data-sync' ); ?>
                                        <span class="revsheet-info-icon" title="<?php esc_attr_e( 'Confirm the share dialog in Google Sheets.', 'revboost-store-data-sync' ); ?>">ⓘ</span>
                                    </span>
                                </li>
                            </ol>
                        </div>
                    </div>

                    <!-- Right: Editor Access Video Guide -->
                    <div class="revsheet-editor-video-col">
                        <?php
                        $revsheet_editor_video_url = apply_filters( 'revsheet_editor_access_video_url', 'https://www.youtube.com/watch?v=4QBaiSPyyYk' );
                        $revsheet_editor_video_id  = '';
                        if ( ! empty( $revsheet_editor_video_url ) && preg_match( '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{11})/', (string) $revsheet_editor_video_url, $yt_editor_matches ) ) {
                            $revsheet_editor_video_id = $yt_editor_matches[1];
                        }
                        $revsheet_editor_thumb_url = $revsheet_editor_video_id ? 'https://img.youtube.com/vi/' . $revsheet_editor_video_id . '/hqdefault.jpg' : '';
                        ?>
                        <div class="revsheet-video-card revsheet-instruction-card">
                            <div class="revsheet-video-card-header">
                                <h4>
                                    <span class="dashicons dashicons-video-alt3" style="color: #059669; vertical-align: -2px; margin-right: 4px;"></span>
                                    <?php esc_html_e( 'How to set editor access?', 'revboost-store-data-sync' ); ?>
                                </h4>
                                <span class="revsheet-guide-pill" style="background: #ecfdf5; color: #059669; border-color: #a7f3d0;"><?php esc_html_e( 'Video Guide', 'revboost-store-data-sync' ); ?></span>
                            </div>

                            <!-- Inline YouTube Video Player -->
                            <div class="revsheet-inline-video-player revsheet-video-play-btn" data-video-url="<?php echo esc_url( $revsheet_editor_video_url ); ?>" title="<?php esc_attr_e( 'Click to play quick tutorial video', 'revboost-store-data-sync' ); ?>" role="button" tabindex="0">
                                <div class="revsheet-thumb-bg-gradient editor-video-bg">
                                    <?php if ( $revsheet_editor_thumb_url ) : ?>
                                        <img src="<?php echo esc_url( $revsheet_editor_thumb_url ); ?>" alt="<?php esc_attr_e( 'How to set Editor access tutorial video', 'revboost-store-data-sync' ); ?>" class="revsheet-yt-thumb-img" onerror="this.style.display='none';">
                                        <div class="revsheet-yt-thumb-scrim"></div>
                                    <?php endif; ?>
                                    <div class="revsheet-play-circle play-circle-red">
                                        <span class="dashicons dashicons-controls-play"></span>
                                    </div>
                                    <span class="revsheet-video-overlay-label">
                                        <span class="dashicons dashicons-controls-play" style="font-size: 13px; width: 13px; height: 13px;"></span>
                                        <?php esc_html_e( 'Watch Editor Access Guide', 'revboost-store-data-sync' ); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="revsheet-instruction-footer">
                                <span class="dashicons dashicons-yes-alt" style="color: #10b981; vertical-align: -2px; margin-right: 4px;"></span>
                                <?php esc_html_e( 'Check the confirmation box below after sharing, then click Next.', 'revboost-store-data-sync' ); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Confirmation Checkbox Box -->
                <div class="revsheet-editor-confirm-box" id="revsheet-editor-confirm-box" style="margin-top: 20px;">
                    <label class="revsheet-checkbox-label" for="revsheet-confirm-editor-access">
                        <input type="checkbox" id="revsheet-confirm-editor-access" name="confirm_editor_access" value="1" class="revsheet-editor-checkbox">
                        <span class="confirm-text">
                            <?php esc_html_e( 'I have granted', 'revboost-store-data-sync' ); ?>
                            <span class="revsheet-pill pill-editor" style="margin: 0 2px; font-size: 11px; padding: 2px 7px;"><?php esc_html_e( 'Editor', 'revboost-store-data-sync' ); ?></span>
                            <?php esc_html_e( 'access to this Service Account email ID', 'revboost-store-data-sync' ); ?>
                        </span>
                        <span class="revsheet-confirm-required-badge"><?php esc_html_e( 'Required to continue', 'revboost-store-data-sync' ); ?></span>
                    </label>
                    <div id="revsheet-confirm-error-msg" class="revsheet-inline-error" style="display: none; color: #ef4444; font-size: 12px; margin-top: 8px; font-weight: 500;">
                        <span class="dashicons dashicons-warning" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px;"></span>
                        <?php esc_html_e( 'Please check the Editor Access confirmation box above before proceeding.', 'revboost-store-data-sync' ); ?>
                    </div>
                </div>

                <!-- Live Status / Verification Alert (Hidden by default) -->
                <div id="revsheet-editor-verify-status" style="display: none; margin-top: 20px;"></div>

                <!-- Wizard Navigation Buttons -->
                <div class="revsheet-wizard-buttons" style="margin-top: 26px;">
                    <button type="button" class="button button-secondary revsheet-btn-prev" data-prev="4">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <?php esc_html_e( 'Back', 'revboost-store-data-sync' ); ?>
                    </button>
                    <button type="button" class="button button-primary button-hero revsheet-btn-disabled" id="revsheet-btn-verify-editor-access" disabled="disabled">
                        <span class="btn-text"><?php esc_html_e( 'Next', 'revboost-store-data-sync' ); ?></span>
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </button>
                </div>
            </div>

            <!-- ======================================================= -->
            <!-- STEP 6: Configure Apps Script & Triggers                -->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step" id="wizard-step-6">
                <div class="revsheet-step-header">
                    <h2><?php esc_html_e( 'Step 6: Configure Google Apps Script & Automation Setup', 'revboost-store-data-sync' ); ?></h2>
                    <p class="description">
                        <?php esc_html_e( 'Configure how updates trigger automatically. Google Apps Script is only needed when two-way sync is enabled.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <?php
                $revsheet_appscript_file = REVSHEET_PATH . 'assets/js/revsheet-appscript.js';
                $revsheet_appscript_content = '';
                $revsheet_raw_script = '';
                if ( file_exists( $revsheet_appscript_file ) ) {
                    $revsheet_raw_script = file_get_contents( $revsheet_appscript_file );
                    $revsheet_webhook_tok = function_exists( 'revsheet_get_webhook_token' ) ? revsheet_get_webhook_token() : get_option( 'revsheet_webhook_token', '758deaf421' );

                    // Pre-substitute site URL and webhook token directly inside the raw template
                    $revsheet_raw_script = str_replace(
                        array( '{site_url}', '{token}', '{split_by_category}' ),
                        array( esc_url( home_url() ), esc_js( $revsheet_webhook_tok ), 'false' ),
                        $revsheet_raw_script
                    );
                    $revsheet_raw_script = preg_replace( '/const\s+baseURL\s*=\s*"[^"]*";/', 'const baseURL     = "' . esc_url( home_url() ) . '";', $revsheet_raw_script );
                    $revsheet_raw_script = preg_replace( '/const\s+accessToken\s*=\s*"[^"]*";/', 'const accessToken = "' . esc_js( $revsheet_webhook_tok ) . '";', $revsheet_raw_script );
                    $revsheet_raw_script = preg_replace( '/const\s+splitByCategory\s*=\s*[^;]+;/', 'const splitByCategory  = false;', $revsheet_raw_script );

                    if ( function_exists( 'revsheet_get_tailored_appscript' ) ) {
                        $revsheet_appscript_content = revsheet_get_tailored_appscript( 'product', 'Products', false );
                    } else {
                        $revsheet_appscript_content = str_replace(
                            array( '{site_url}', '{token}', '{sheet_tab}', '{mode}', '{split_by_category}' ),
                            array( esc_url( home_url() ), esc_js( $revsheet_webhook_tok ), 'Products', 'product', 'false' ),
                            $revsheet_raw_script
                        );
                    }
                }

                $revsheet_appscript_video_url = apply_filters( 'revsheet_apps_script_video_url', 'https://www.youtube.com/watch?v=HjOKUXvVmFg' );
                $revsheet_appscript_video_id  = '';
                if ( ! empty( $revsheet_appscript_video_url ) && preg_match( '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{11})/', (string) $revsheet_appscript_video_url, $yt_appscript_matches ) ) {
                    $revsheet_appscript_video_id = $yt_appscript_matches[1];
                }
                $revsheet_appscript_thumb_url = $revsheet_appscript_video_id ? 'https://img.youtube.com/vi/' . $revsheet_appscript_video_id . '/hqdefault.jpg' : '';
                ?>
                <textarea id="revsheet-appscript-raw" style="display:none;" data-site-url="<?php echo esc_url( home_url() ); ?>" data-token="<?php echo esc_attr( $revsheet_webhook_tok ); ?>"><?php echo esc_textarea( $revsheet_raw_script ); ?></textarea>

                <!-- CONDITIONAL CONTAINER 5.1: When 2-Way Sync is Selected -->
                <div class="revsheet-conditional-box" id="revsheet-box-two-way">
                    <div class="revsheet-card revsheet-inner-card revsheet-simple-script-card">
                        <!-- Top Header: Title, Description & Main Copy Button -->
                        <div class="revsheet-simple-script-header">
                            <div class="revsheet-script-title-area">
                                <div class="revsheet-script-icon">
                                    <span class="dashicons dashicons-editor-code"></span>
                                </div>
                                <div>
                                    <h3 class="revsheet-script-heading">
                                        <?php esc_html_e( 'Google Apps Script Code', 'revboost-store-data-sync' ); ?>
                                    </h3>
                                    <p class="revsheet-script-subheading">
                                        <?php esc_html_e( 'Copy this script into your Google Sheet to enable real-time two-way synchronization.', 'revboost-store-data-sync' ); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="revsheet-script-action-area">
                                <button type="button" class="button button-primary revsheet-btn-copy revsheet-btn-copy-main" data-copy="revsheet-appscript-code">
                                    <span class="dashicons dashicons-clipboard"></span>
                                    <span class="copy-text"><?php esc_html_e( 'Copy Apps Script Code', 'revboost-store-data-sync' ); ?></span>
                                </button>
                            </div>
                        </div>

                        <!-- 2-Column Split: Left = Copy Apps Script Code | Right = Visual Setup Guide -->
                        <div class="revsheet-step6-split-grid">
                            <div class="revsheet-step6-left-col">
                                <!-- Compact Code Preview Box with Embedded Webhook -->
                                <div class="revsheet-code-container revsheet-code-compact">
                                    <div class="revsheet-code-header-bar">
                                        <span class="revsheet-code-tag"><span class="dashicons dashicons-media-code"></span> revsheet-sync.gs</span>
                                        <div class="revsheet-code-header-actions">
                                            <span class="revsheet-code-hint"><?php esc_html_e( '✓ Realtime Webhook Endpoint Included in Code', 'revboost-store-data-sync' ); ?></span>
                                            <button type="button" class="button button-secondary revsheet-btn-copy revsheet-code-copy-btn" data-copy="revsheet-appscript-code" title="<?php esc_attr_e( 'Copy Code to Clipboard', 'revboost-store-data-sync' ); ?>">
                                                <span class="dashicons dashicons-clipboard"></span>
                                                <span class="copy-text"><?php esc_html_e( 'Copy Code', 'revboost-store-data-sync' ); ?></span>
                                            </button>
                                        </div>
                                    </div>
                                    <pre><code id="revsheet-appscript-code"><?php echo esc_html( $revsheet_appscript_content ); ?></code></pre>
                                </div>
                            </div>

                            <div class="revsheet-step6-right-col">
                                <!-- Apps Script Video Guide -->
                                <div class="revsheet-guide-image-container">
                                    <div class="revsheet-guide-image-header">
                                        <div class="revsheet-guide-image-title">
                                            <span class="dashicons dashicons-video-alt3" style="color: #0F9D58;"></span>
                                            <strong><?php esc_html_e( 'Apps Script Video Guide', 'revboost-store-data-sync' ); ?></strong>
                                            <span class="revsheet-guide-steps-hint"><?php esc_html_e( '3 Simple Steps', 'revboost-store-data-sync' ); ?></span>
                                        </div>
                                        <a href="<?php echo esc_url( $revsheet_appscript_video_url ); ?>" target="_blank" rel="noopener noreferrer" class="revsheet-guide-zoom-btn" title="<?php esc_attr_e( 'Open Video on YouTube', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-external"></span>
                                            <span><?php esc_html_e( 'Watch on YouTube', 'revboost-store-data-sync' ); ?></span>
                                        </a>
                                    </div>

                                    <div class="revsheet-inline-video-player revsheet-video-play-btn" data-video-url="<?php echo esc_url( $revsheet_appscript_video_url ); ?>" title="<?php esc_attr_e( 'Click to play Apps Script tutorial video', 'revboost-store-data-sync' ); ?>" role="button" tabindex="0">
                                        <div class="revsheet-thumb-bg-gradient editor-video-bg">
                                            <?php if ( $revsheet_appscript_thumb_url ) : ?>
                                                <img src="<?php echo esc_url( $revsheet_appscript_thumb_url ); ?>" alt="<?php esc_attr_e( 'Google Apps Script Trigger Setup Video Guide', 'revboost-store-data-sync' ); ?>" class="revsheet-yt-thumb-img" onerror="this.style.display='none';">
                                                <div class="revsheet-yt-thumb-scrim"></div>
                                            <?php endif; ?>
                                            <div class="revsheet-play-circle play-circle-red">
                                                <span class="dashicons dashicons-controls-play"></span>
                                            </div>
                                            <span class="revsheet-video-overlay-label">
                                                <span class="dashicons dashicons-controls-play" style="font-size: 13px; width: 13px; height: 13px;"></span>
                                                <?php esc_html_e( 'Watch Apps Script Setup', 'revboost-store-data-sync' ); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="revsheet-guide-steps-pills">
                                        <span class="revsheet-guide-step-pill">
                                            <strong>1</strong> <?php esc_html_e( 'Extensions ➔ Apps Script', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-guide-arrow">➔</span>
                                        <span class="revsheet-guide-step-pill">
                                            <strong>2</strong> <?php esc_html_e( 'Paste Code & Save', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-guide-arrow">➔</span>
                                        <span class="revsheet-guide-step-pill">
                                            <strong>3</strong> <?php esc_html_e( 'Add "On edit" Trigger', 'revboost-store-data-sync' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Niche Trigger Notification (As requested: "niche notication") -->
                        <div class="revsheet-trigger-alert-banner">
                            <div class="revsheet-trigger-alert-icon">
                                <span class="dashicons dashicons-clock"></span>
                            </div>
                            <div class="revsheet-trigger-alert-content">
                                <strong><?php esc_html_e( 'Crucial Step: Set up "On edit" Trigger in Google Sheet', 'revboost-store-data-sync' ); ?></strong>
                                <p><?php esc_html_e( 'After pasting the script into Apps Script, click Triggers (alarm clock icon on the left sidebar) > click "+ Add Trigger" > choose "onEditTrigger" > set Event type to "On edit" > click Save.', 'revboost-store-data-sync' ); ?></p>
                                <p style="margin: 6px 0 0 0; font-size: 11.5px; color: #475569;">
                                    <?php esc_html_e( '⚡ Batch Quota & Limit: Automatically batches requests in 100-item chunks. Supports up to 7,000 items per Push operation safely within Google execution quotas.', 'revboost-store-data-sync' ); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Trigger Confirmation Checkbox -->
                        <div class="revsheet-trigger-confirm-box" id="revsheet-trigger-confirm-box-two-way">
                            <label class="revsheet-checkbox-label" for="revsheet-confirm-trigger-two-way">
                                <input type="checkbox" id="revsheet-confirm-trigger-two-way" name="confirm_trigger_two_way" value="1" class="revsheet-trigger-checkbox revsheet-trigger-confirm-input">
                                <span class="confirm-text">
                                    <span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 19px; width: 19px; height: 19px; vertical-align: -3px;"></span>
                                    <?php esc_html_e( 'I have created and saved the', 'revboost-store-data-sync' ); ?>
                                    <span class="revsheet-pill" style="margin: 0 4px; font-size: 11.5px; padding: 2px 8px; background: #e6f4ea; color: #0B8043; border: 1px solid #bfdbfe; font-weight: 700; border-radius: 4px;"><?php esc_html_e( 'On edit', 'revboost-store-data-sync' ); ?></span>
                                    <?php esc_html_e( 'trigger in Google Sheet (onEditTrigger)', 'revboost-store-data-sync' ); ?>
                                </span>
                            </label>
                            <div class="revsheet-trigger-error-msg" style="display: none; color: #ef4444; font-size: 12px; margin-top: 8px; font-weight: 500;">
                                <span class="dashicons dashicons-warning" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px;"></span>
                                <?php esc_html_e( 'Please add the On edit trigger in Google Sheet and check this box to proceed.', 'revboost-store-data-sync' ); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CONDITIONAL CONTAINER 5.2: When 1-Way (WP to Sheet) is Selected -->
                <div class="revsheet-conditional-box" id="revsheet-box-wp-to-sheet" style="display: none;">
                    <div class="revsheet-notice-banner banner-success">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <div>
                            <strong><?php esc_html_e( 'No Apps Script Required for One-Way Sync!', 'revboost-store-data-sync' ); ?></strong>
                            <p><?php esc_html_e( 'WordPress pushes new or updated data straight into your Google Sheet via API whenever actions occur on your site.', 'revboost-store-data-sync' ); ?></p>
                        </div>
                    </div>

                    <div class="revsheet-card revsheet-inner-card" style="margin-top: 15px;">
                        <h3>
                            <span class="dashicons dashicons-clock"></span>
                            <?php esc_html_e( 'Realtime Hook & Event Triggers', 'revboost-store-data-sync' ); ?>
                        </h3>
                        <p class="description"><?php esc_html_e( 'Choose which WordPress events instantly send rows to Google Sheet:', 'revboost-store-data-sync' ); ?></p>
                        
                        <div class="revsheet-events-grid" style="margin-top: 15px;">
                            <label class="revsheet-checkbox-card">
                                <input type="checkbox" name="trigger_on_create" value="1" checked>
                                <span class="dashicons dashicons-plus-alt"></span>
                                <div>
                                    <strong><?php esc_html_e( 'On Create / New Record', 'revboost-store-data-sync' ); ?></strong>
                                    <p><?php esc_html_e( 'Append a new row to Google Sheet when a record is created.', 'revboost-store-data-sync' ); ?></p>
                                </div>
                            </label>

                            <label class="revsheet-checkbox-card">
                                <input type="checkbox" name="trigger_on_update" value="1" checked>
                                <span class="dashicons dashicons-update"></span>
                                <div>
                                    <strong><?php esc_html_e( 'On Update / Edit', 'revboost-store-data-sync' ); ?></strong>
                                    <p><?php esc_html_e( 'Update the existing matching row in Google Sheet immediately.', 'revboost-store-data-sync' ); ?></p>
                                </div>
                            </label>

                            <label class="revsheet-checkbox-card">
                                <input type="checkbox" name="trigger_on_delete" value="1">
                                <span class="dashicons dashicons-trash"></span>
                                <div>
                                    <strong><?php esc_html_e( 'On Trash / Delete', 'revboost-store-data-sync' ); ?></strong>
                                    <p><?php esc_html_e( 'Clear the matching row in Google Sheet when item is deleted in WP.', 'revboost-store-data-sync' ); ?></p>
                                </div>
                            </label>
                        </div>

                        <!-- Real-Time Trigger Documentation & Architecture Guide -->
                        <div class="revsheet-trigger-docs-wrap" style="margin-top: 18px; border-top: 1px solid var(--rev-slate-200); padding-top: 18px;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                                <span class="dashicons dashicons-book" style="color: var(--rev-primary); font-size: 19px;"></span>
                                <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: var(--rev-slate-900);">
                                    <?php esc_html_e( 'How Real-Time Trigger Automation Works (Documentation)', 'revboost-store-data-sync' ); ?>
                                </h4>
                            </div>
                            <p style="margin: 0 0 14px 0; font-size: 12.5px; color: var(--rev-slate-600); line-height: 1.5;">
                                <?php esc_html_e( 'WordPress triggers detect changes immediately when you save in admin or when customer actions occur. Data is pushed directly to Google Sheets via your Service Account credentials without delay:', 'revboost-store-data-sync' ); ?>
                            </p>

                            <div class="revsheet-trigger-flow-grid">
                                <div class="revsheet-trigger-doc-step">
                                    <div class="revsheet-doc-step-num step-blue">1</div>
                                    <div>
                                        <strong><?php esc_html_e( 'Instant Action Hook', 'revboost-store-data-sync' ); ?></strong>
                                        <p><?php esc_html_e( 'Hooks directly into save_post, woocommerce_update_product, or woocommerce_new_order when an item is saved.', 'revboost-store-data-sync' ); ?></p>
                                    </div>
                                </div>
                                <div class="revsheet-trigger-doc-step">
                                    <div class="revsheet-doc-step-num step-green">2</div>
                                    <div>
                                        <strong><?php esc_html_e( 'Data Compilation', 'revboost-store-data-sync' ); ?></strong>
                                        <p><?php esc_html_e( 'Packages your mapped fields (Col A, B, C...) based on Step 4 Field Mapping into Google Sheets API row format.', 'revboost-store-data-sync' ); ?></p>
                                    </div>
                                </div>
                                <div class="revsheet-trigger-doc-step">
                                    <div class="revsheet-doc-step-num step-purple">3</div>
                                    <div>
                                        <strong><?php esc_html_e( 'Direct API Dispatch', 'revboost-store-data-sync' ); ?></strong>
                                        <p><?php esc_html_e( 'Pushes directly to Google Sheets API (< 1s latency). No background cron or Google Apps Script needed for 1-way sync!', 'revboost-store-data-sync' ); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CONDITIONAL CONTAINER 5.3: When 1-Way (Sheet to WP) is Selected -->
                <div class="revsheet-conditional-box" id="revsheet-box-sheet-to-wp" style="display: none;">
                    <div class="revsheet-card revsheet-inner-card revsheet-simple-script-card">
                        <!-- Top Header: Title, Description & Main Copy Button -->
                        <div class="revsheet-simple-script-header">
                            <div class="revsheet-script-title-area">
                                <div class="revsheet-script-icon">
                                    <span class="dashicons dashicons-editor-code"></span>
                                </div>
                                <div>
                                    <h3 class="revsheet-script-heading">
                                        <?php esc_html_e( 'Google Apps Script Code (Sheet ➔ WordPress)', 'revboost-store-data-sync' ); ?>
                                    </h3>
                                    <p class="revsheet-script-subheading">
                                        <?php esc_html_e( 'Copy this script into your Google Sheet to detect cell edits and send updates to WordPress.', 'revboost-store-data-sync' ); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="revsheet-script-action-area">
                                <button type="button" class="button button-primary revsheet-btn-copy revsheet-btn-copy-main" data-copy="revsheet-appscript-code-sheet2wp">
                                    <span class="dashicons dashicons-clipboard"></span>
                                    <span class="copy-text"><?php esc_html_e( 'Copy Apps Script Code', 'revboost-store-data-sync' ); ?></span>
                                </button>
                            </div>
                        </div>

                        <!-- 2-Column Split: Left = Copy Apps Script Code | Right = Visual Setup Guide -->
                        <div class="revsheet-step6-split-grid">
                            <div class="revsheet-step6-left-col">
                                <!-- Compact Code Preview Box with Embedded Webhook -->
                                <div class="revsheet-code-container revsheet-code-compact">
                                    <div class="revsheet-code-header-bar">
                                        <span class="revsheet-code-tag"><span class="dashicons dashicons-media-code"></span> revsheet-sync.gs</span>
                                        <div class="revsheet-code-header-actions">
                                            <span class="revsheet-code-hint"><?php esc_html_e( '✓ Realtime Webhook Endpoint Included in Code', 'revboost-store-data-sync' ); ?></span>
                                            <button type="button" class="button button-secondary revsheet-btn-copy revsheet-code-copy-btn" data-copy="revsheet-appscript-code-sheet2wp" title="<?php esc_attr_e( 'Copy Code to Clipboard', 'revboost-store-data-sync' ); ?>">
                                                <span class="dashicons dashicons-clipboard"></span>
                                                <span class="copy-text"><?php esc_html_e( 'Copy Code', 'revboost-store-data-sync' ); ?></span>
                                            </button>
                                        </div>
                                    </div>
                                    <pre><code id="revsheet-appscript-code-sheet2wp"><?php echo esc_html( $revsheet_appscript_content ); ?></code></pre>
                                </div>
                            </div>

                            <div class="revsheet-step6-right-col">
                                <!-- Apps Script Video Guide -->
                                <div class="revsheet-guide-image-container">
                                    <div class="revsheet-guide-image-header">
                                        <div class="revsheet-guide-image-title">
                                            <span class="dashicons dashicons-video-alt3" style="color: #0F9D58;"></span>
                                            <strong><?php esc_html_e( 'Apps Script Video Guide', 'revboost-store-data-sync' ); ?></strong>
                                            <span class="revsheet-guide-steps-hint"><?php esc_html_e( '3 Simple Steps', 'revboost-store-data-sync' ); ?></span>
                                        </div>
                                        <a href="<?php echo esc_url( $revsheet_appscript_video_url ); ?>" target="_blank" rel="noopener noreferrer" class="revsheet-guide-zoom-btn" title="<?php esc_attr_e( 'Open Video on YouTube', 'revboost-store-data-sync' ); ?>">
                                            <span class="dashicons dashicons-external"></span>
                                            <span><?php esc_html_e( 'Watch on YouTube', 'revboost-store-data-sync' ); ?></span>
                                        </a>
                                    </div>

                                    <div class="revsheet-inline-video-player revsheet-video-play-btn" data-video-url="<?php echo esc_url( $revsheet_appscript_video_url ); ?>" title="<?php esc_attr_e( 'Click to play Apps Script tutorial video', 'revboost-store-data-sync' ); ?>" role="button" tabindex="0">
                                        <div class="revsheet-thumb-bg-gradient editor-video-bg">
                                            <?php if ( $revsheet_appscript_thumb_url ) : ?>
                                                <img src="<?php echo esc_url( $revsheet_appscript_thumb_url ); ?>" alt="<?php esc_attr_e( 'Google Apps Script Trigger Setup Video Guide', 'revboost-store-data-sync' ); ?>" class="revsheet-yt-thumb-img" onerror="this.style.display='none';">
                                                <div class="revsheet-yt-thumb-scrim"></div>
                                            <?php endif; ?>
                                            <div class="revsheet-play-circle play-circle-red">
                                                <span class="dashicons dashicons-controls-play"></span>
                                            </div>
                                            <span class="revsheet-video-overlay-label">
                                                <span class="dashicons dashicons-controls-play" style="font-size: 13px; width: 13px; height: 13px;"></span>
                                                <?php esc_html_e( 'Watch Apps Script Setup', 'revboost-store-data-sync' ); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="revsheet-guide-steps-pills">
                                        <span class="revsheet-guide-step-pill">
                                            <strong>1</strong> <?php esc_html_e( 'Extensions ➔ Apps Script', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-guide-arrow">➔</span>
                                        <span class="revsheet-guide-step-pill">
                                            <strong>2</strong> <?php esc_html_e( 'Paste Code & Save', 'revboost-store-data-sync' ); ?>
                                        </span>
                                        <span class="revsheet-guide-arrow">➔</span>
                                        <span class="revsheet-guide-step-pill">
                                            <strong>3</strong> <?php esc_html_e( 'Add "On edit" Trigger', 'revboost-store-data-sync' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Niche Trigger Notification (As requested: "niche notication") -->
                        <div class="revsheet-trigger-alert-banner">
                            <div class="revsheet-trigger-alert-icon">
                                <span class="dashicons dashicons-clock"></span>
                            </div>
                            <div class="revsheet-trigger-alert-content">
                                <strong><?php esc_html_e( 'Crucial Step: Set up "On edit" Trigger in Google Sheet', 'revboost-store-data-sync' ); ?></strong>
                                <p><?php esc_html_e( 'After pasting the script into Apps Script, click Triggers (alarm clock icon on the left sidebar) > click "+ Add Trigger" > choose "onEditTrigger" > set Event type to "On edit" > click Save.', 'revboost-store-data-sync' ); ?></p>
                                <p style="margin: 6px 0 0 0; font-size: 11.5px; color: #475569;">
                                    <?php esc_html_e( '⚡ Batch Quota & Limit: Automatically batches requests in 100-item chunks. Supports up to 7,000 items per Push operation safely within Google execution quotas.', 'revboost-store-data-sync' ); ?>
                                </p>
                            </div>
                        </div>

                        <!-- Trigger Confirmation Checkbox -->
                        <div class="revsheet-trigger-confirm-box" id="revsheet-trigger-confirm-box-sheet2wp">
                            <label class="revsheet-checkbox-label" for="revsheet-confirm-trigger-sheet2wp">
                                <input type="checkbox" id="revsheet-confirm-trigger-sheet2wp" name="confirm_trigger_sheet2wp" value="1" class="revsheet-trigger-checkbox revsheet-trigger-confirm-input">
                                <span class="confirm-text">
                                    <span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 19px; width: 19px; height: 19px; vertical-align: -3px;"></span>
                                    <?php esc_html_e( 'I have created and saved the', 'revboost-store-data-sync' ); ?>
                                    <span class="revsheet-pill" style="margin: 0 4px; font-size: 11.5px; padding: 2px 8px; background: #e6f4ea; color: #0B8043; border: 1px solid #bfdbfe; font-weight: 700; border-radius: 4px;"><?php esc_html_e( 'On edit', 'revboost-store-data-sync' ); ?></span>
                                    <?php esc_html_e( 'trigger in Google Sheet (onEditTrigger)', 'revboost-store-data-sync' ); ?>
                                </span>
                            </label>
                            <div class="revsheet-trigger-error-msg" style="display: none; color: #ef4444; font-size: 12px; margin-top: 8px; font-weight: 500;">
                                <span class="dashicons dashicons-warning" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px;"></span>
                                <?php esc_html_e( 'Please add the On edit trigger in Google Sheet and check this box to proceed.', 'revboost-store-data-sync' ); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Backup Configuration: Manual snapshot only, zero cron / zero background triggers -->
                <input type="hidden" name="backup_schedule" id="revsheet_backup_schedule" value="manual">
                <input type="hidden" name="backup_strategy" id="revsheet_backup_strategy" value="overwrite">

                <div class="revsheet-wizard-buttons">
                    <button type="button" class="button button-secondary revsheet-btn-prev" data-prev="5">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <?php esc_html_e( 'Back', 'revboost-store-data-sync' ); ?>
                    </button>
                    <button type="button" class="button button-primary button-hero revsheet-btn-next revsheet-btn-disabled" id="revsheet-wizard-btn-next-step6" data-next="7" disabled="disabled">
                        <span class="btn-text"><?php esc_html_e( 'Next: Review & Start Sync', 'revboost-store-data-sync' ); ?></span>
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </button>
                </div>
            </div>

            <!-- ======================================================= -->
            <!-- STEP 7: Review Configuration & Initial Sync Launch      -->
            <!-- ======================================================= -->
            <div class="revsheet-wizard-step" id="wizard-step-7">
                <div class="revsheet-step-header">
                    <h2><?php esc_html_e( 'Step 7: Review Configuration & Launch Sync', 'revboost-store-data-sync' ); ?></h2>
                    <p class="description">
                        <?php esc_html_e( 'Everything is configured! Review your settings below and click "Save & Run Initial Sync" to populate your sheet.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <!-- Review Summary Card -->
                <div class="revsheet-card revsheet-summary-card">
                    <div class="revsheet-summary-header">
                        <div class="revsheet-summary-badge">
                            <span class="dashicons dashicons-saved"></span>
                        </div>
                        <div>
                            <h3 id="summary-task-name"><?php esc_html_e( 'WooCommerce Products Sync', 'revboost-store-data-sync' ); ?></h3>
                            <span class="revsheet-tagline"><?php esc_html_e( 'Ready for deployment and automated synchronization', 'revboost-store-data-sync' ); ?></span>
                        </div>
                    </div>

                    <div class="revsheet-summary-grid">
                        <!-- 1. Google Account -->
                        <div class="revsheet-summary-item">
                            <div class="revsheet-summary-icon-box icon-box-cred">
                                <span class="dashicons dashicons-admin-network"></span>
                            </div>
                            <div class="revsheet-summary-body">
                                <span class="summary-label"><?php esc_html_e( 'Google Account', 'revboost-store-data-sync' ); ?></span>
                                <strong class="summary-val" id="summary-cred-name"><?php echo esc_html( $first_cred ? $first_cred['name'] : 'Primary' ); ?></strong>
                            </div>
                        </div>

                        <!-- 2. Data Source -->
                        <div class="revsheet-summary-item">
                            <div class="revsheet-summary-icon-box icon-box-source" id="summary-source-icon">
                                <span class="dashicons dashicons-cart"></span>
                            </div>
                            <div class="revsheet-summary-body">
                                <span class="summary-label"><?php esc_html_e( 'Data Source', 'revboost-store-data-sync' ); ?></span>
                                <strong class="summary-val" id="summary-data-source"><?php esc_html_e( 'WooCommerce Products', 'revboost-store-data-sync' ); ?></strong>
                            </div>
                        </div>

                        <!-- 3. Sync Direction -->
                        <div class="revsheet-summary-item">
                            <div class="revsheet-summary-icon-box icon-box-direction" id="summary-direction-icon">
                                <span class="dashicons dashicons-randomize"></span>
                            </div>
                            <div class="revsheet-summary-body">
                                <span class="summary-label"><?php esc_html_e( 'Sync Direction', 'revboost-store-data-sync' ); ?></span>
                                <strong class="summary-val" id="summary-sync-direction"><?php esc_html_e( 'Two-Way Sync (Bidirectional ⇄)', 'revboost-store-data-sync' ); ?></strong>
                            </div>
                        </div>

                        <!-- 4. Target Sheet & Tab -->
                        <div class="revsheet-summary-item">
                            <div class="revsheet-summary-icon-box icon-box-sheet">
                                <span class="dashicons dashicons-media-spreadsheet"></span>
                            </div>
                            <div class="revsheet-summary-body">
                                <span class="summary-label"><?php esc_html_e( 'Target Sheet & Tab', 'revboost-store-data-sync' ); ?></span>
                                <strong class="summary-val" id="summary-sheet-target">revboost-store-data-sync (Tab: Products)</strong>
                            </div>
                        </div>

                        <!-- 5. Mapped Columns -->
                        <div class="revsheet-summary-item">
                            <div class="revsheet-summary-icon-box icon-box-columns">
                                <span class="dashicons dashicons-grid-view"></span>
                            </div>
                            <div class="revsheet-summary-body">
                                <span class="summary-label"><?php esc_html_e( 'Mapped Header Columns', 'revboost-store-data-sync' ); ?></span>
                                <strong class="summary-val" id="summary-columns-count">9 Columns Mapped</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Execution Progress Box -->
                <div class="revsheet-sync-progress-box" id="revsheet-sync-progress-box" style="display: none;">
                    <div class="revsheet-progress-header">
                        <span class="revsheet-progress-status-title">
                            <span class="dashicons dashicons-update revsheet-spin"></span>
                            <?php esc_html_e( 'Executing Initial Synchronization...', 'revboost-store-data-sync' ); ?>
                        </span>
                        <span class="revsheet-progress-percentage" id="revsheet-progress-percentage">0%</span>
                    </div>
                    <div class="revsheet-progress-bar-track">
                        <div class="revsheet-progress-bar-fill" id="revsheet-progress-fill" style="width: 0%;"></div>
                    </div>
                    <p class="revsheet-progress-log" id="revsheet-progress-log">
                        <?php esc_html_e( 'Connecting to Google Sheets API and creating header row in sheet...', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>

                <!-- Final Action Buttons -->
                <div class="revsheet-final-actions">
                    <!-- Prominent Done Button for Visitors -->
                    <button type="button" class="button button-primary revsheet-btn-done-visitor" id="revsheet-btn-done-visitor" style="display: none;">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <span><?php esc_html_e( 'Done', 'revboost-store-data-sync' ); ?></span>
                    </button>

                    <button type="button" class="button button-primary revsheet-btn-launch-sync" id="revsheet-btn-launch-sync">
                        <span class="dashicons dashicons-update"></span>
                        <span><?php esc_html_e( 'Save Task & Run Initial Sync Now', 'revboost-store-data-sync' ); ?></span>
                    </button>
                    
                    <button type="button" class="button button-secondary revsheet-btn-save-draft" id="revsheet-btn-save-draft">
                        <span class="dashicons dashicons-saved"></span>
                        <span><?php esc_html_e( 'Save Without Syncing', 'revboost-store-data-sync' ); ?></span>
                    </button>

                    <button type="button" class="revsheet-btn-back-link revsheet-btn-prev" data-prev="6" id="revsheet-btn-step7-back">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <span><?php esc_html_e( 'Go Back to Edit', 'revboost-store-data-sync' ); ?></span>
                    </button>
                </div>

            </div>

        </form>
    </div>
</div>
</div>

<!-- Video Tutorial Modal Popup -->
<div id="revsheet-video-modal" class="revsheet-modal-backdrop" style="display: none;">
    <div class="revsheet-modal-content">
        <div class="revsheet-modal-header">
            <h3>
                <span class="dashicons dashicons-video-alt3"></span>
                <?php esc_html_e( 'Setup Guide & Video Tutorial', 'revboost-store-data-sync' ); ?>
            </h3>
            <button type="button" class="revsheet-modal-close" id="revsheet-close-video-modal">&times;</button>
        </div>
        <div class="revsheet-modal-body">
            <div class="revsheet-video-screen">
                <div style="width: 64px; height: 64px; border-radius: 14px; background: #ffffff; padding: 6px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
                    <img src="<?php echo esc_url( REVSHEET_PUBLIC . 'org-assets/icon.svg' ); ?>" alt="<?php esc_attr_e( 'RevBoost Store Data Sync', 'revboost-store-data-sync' ); ?>" style="width: 52px; height: 52px; object-fit: contain; display: block;">
                </div>
                <h4><?php esc_html_e( 'Google Sheet Editor Access & Trigger Setup', 'revboost-store-data-sync' ); ?></h4>
                <p><?php esc_html_e( 'Follow these simple steps inside your Google Sheet:', 'revboost-store-data-sync' ); ?></p>
            </div>
            <div class="revsheet-video-steps">
                <div class="revsheet-video-step-item">
                    <span class="step-num">1</span>
                    <div>
                        <strong><?php esc_html_e( 'Click "Share" & Add Service Account Email', 'revboost-store-data-sync' ); ?></strong>
                        <p><?php esc_html_e( 'Paste the Service Account email address into the share box and assign "Editor" access.', 'revboost-store-data-sync' ); ?></p>
                    </div>
                </div>
                <div class="revsheet-video-step-item">
                    <span class="step-num">2</span>
                    <div>
                        <strong><?php esc_html_e( 'Open Extensions > Apps Script (For 2-Way Sync)', 'revboost-store-data-sync' ); ?></strong>
                        <p><?php esc_html_e( 'Paste the generated webhook script and save your project.', 'revboost-store-data-sync' ); ?></p>
                    </div>
                </div>
                <div class="revsheet-video-step-item">
                    <span class="step-num">3</span>
                    <div>
                        <strong><?php esc_html_e( 'Add "On edit" Trigger', 'revboost-store-data-sync' ); ?></strong>
                        <p><?php esc_html_e( 'In Apps Script, click Triggers (alarm clock icon) > "+ Add Trigger" > choose "onEditTrigger" > Event type: "On edit" > Save.', 'revboost-store-data-sync' ); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <div class="revsheet-modal-footer">
            <button type="button" class="button button-primary button-large" id="revsheet-btn-video-done">
                <span class="dashicons dashicons-yes"></span>
                <?php esc_html_e( 'Got It! Continue Setup', 'revboost-store-data-sync' ); ?>
            </button>
        </div>
    </div>
</div>

<!-- FlexStock / RevBoost Error Modal: Ops! Something went wrong -->
<div id="revsheet-editor-error-modal" class="revsheet-modal-backdrop" style="display: none;">
    <div class="revsheet-modal-content revsheet-error-modal-box">
        <div class="revsheet-error-modal-header">
            <div class="revsheet-error-header-title">
                <div class="revsheet-error-badge-icon">✕</div>
                <h3><?php esc_html_e( 'RevBoost: Ops! Something went wrong', 'revboost-store-data-sync' ); ?></h3>
            </div>
            <button type="button" class="revsheet-modal-close" id="revsheet-close-error-modal">&times;</button>
        </div>
        <div class="revsheet-modal-body">
            <div class="revsheet-error-lead" id="revsheet-error-modal-lead">
                <?php esc_html_e( 'RevBoost: Something went wrong', 'revboost-store-data-sync' ); ?>
            </div>
            <p class="revsheet-error-detail" id="revsheet-error-modal-detail">
                <?php esc_html_e( 'Google Sheets API returned permission denied. The Service Account cannot write headers or rows to this spreadsheet.', 'revboost-store-data-sync' ); ?>
            </p>
            <div class="revsheet-error-troubleshoot-box">
                <strong><?php esc_html_e( 'Please check the following steps to resolve this:', 'revboost-store-data-sync' ); ?></strong>
                <ol>
                    <li>
                        <?php esc_html_e( 'Confirm that you copied this Service Account email address:', 'revboost-store-data-sync' ); ?>
                        <code id="revsheet-error-modal-email" class="revsheet-error-code-email"></code>
                    </li>
                    <li>
                        <?php esc_html_e( 'In your Google Sheet, click the', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-pill pill-share" style="padding: 1px 7px; font-size: 11px;"><?php esc_html_e( 'Share', 'revboost-store-data-sync' ); ?></span>
                        <?php esc_html_e( 'button at top-right.', 'revboost-store-data-sync' ); ?>
                    </li>
                    <li>
                        <?php esc_html_e( 'Make sure the role is explicitly set to', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-pill pill-editor" style="padding: 1px 7px; font-size: 11px;"><?php esc_html_e( 'Editor', 'revboost-store-data-sync' ); ?></span>
                        <?php esc_html_e( '(Viewer role cannot write data or headers).', 'revboost-store-data-sync' ); ?>
                    </li>
                    <li>
                        <?php esc_html_e( 'Click the', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-pill pill-send" style="padding: 1px 7px; font-size: 11px;"><?php esc_html_e( 'Send', 'revboost-store-data-sync' ); ?></span>
                        <?php esc_html_e( 'or', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-pill pill-send" style="padding: 1px 7px; font-size: 11px;"><?php esc_html_e( 'Share', 'revboost-store-data-sync' ); ?></span>
                        <?php esc_html_e( 'button to confirm permission.', 'revboost-store-data-sync' ); ?>
                    </li>
                    <li>
                        <?php esc_html_e( 'Verify that your Google Sheet URL & Tab Name in Step 3 are accurate.', 'revboost-store-data-sync' ); ?>
                    </li>
                </ol>
            </div>
        </div>
        <div class="revsheet-modal-footer revsheet-error-footer">
            <button type="button" class="button button-secondary" id="revsheet-btn-back-to-step3">
                <span class="dashicons dashicons-arrow-left-alt"></span>
                <?php esc_html_e( 'Check Sheet URL (Step 3)', 'revboost-store-data-sync' ); ?>
            </button>
            <button type="button" class="button button-primary" id="revsheet-btn-retry-verify">
                <span class="dashicons dashicons-update"></span>
                <?php esc_html_e( 'I\'ve Fixed It, Try Again', 'revboost-store-data-sync' ); ?>
            </button>
        </div>
    </div>
</div>


