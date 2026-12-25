<?php
/**
 * Google API Credentials Tab for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$credentials = revsheet_get_credentials();
$is_active   = ! isset( $active_tab ) || 'google-api' === $active_tab || ! empty( $is_standalone );
?>
<div id="google-api" class="revsheet-tab-content <?php echo $is_active ? 'active' : ''; ?>">
    <div class="revsheet-card">
        <div class="revsheet-card-header">
            <div class="revsheet-card-header-left">
                <h2><?php esc_html_e( 'Google Cloud & API Credentials', 'revboost-store-data-sync' ); ?></h2>
                <span class="revsheet-card-subtitle">
                    <?php esc_html_e( 'Manage your Google Service Accounts stored in the database, or create a Service Account from your ', 'revboost-store-data-sync' ); ?>
                    <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer" style="color: #0F9D58; text-decoration: underline; font-weight: 500;">
                        <?php esc_html_e( 'Google Cloud Platform', 'revboost-store-data-sync' ); ?>
                        <span class="dashicons dashicons-external" style="font-size: 13px; width: 13px; height: 13px; vertical-align: -1px;"></span>
                    </a>
                </span>
            </div>
            <div class="revsheet-card-header-right">
                <button type="button" class="button button-primary revsheet-btn-create-top" id="revsheet-tab-btn-add-cred">
                    <svg class="revsheet-btn-svg-icon" width="15" height="15" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M8 2.5V13.5M2.5 8H13.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span><?php esc_html_e( 'Add New Service Account', 'revboost-store-data-sync' ); ?></span>
                </button>
            </div>
        </div>

        <div class="revsheet-grid-2col" style="margin-top: 20px;">
            <!-- Left: Saved Credentials List & Add New Form -->
            <div class="revsheet-credentials-left">
                
                <!-- Saved Credentials List -->
                <div class="revsheet-saved-creds-container" id="revsheet-saved-creds-list">
                    <h3 style="margin-top: 0; font-size: 15px; color: var(--rev-slate-800);">
                        <span class="dashicons dashicons-database"></span>
                        <?php esc_html_e( 'Saved Accounts in Database', 'revboost-store-data-sync' ); ?>
                        <span class="revsheet-tab-count" style="margin-left: 6px;" id="revsheet-creds-count"><?php echo count( $credentials ); ?></span>
                    </h3>

                    <div class="revsheet-creds-table-wrapper">
                        <?php if ( empty( $credentials ) ) : ?>
                            <p class="description"><?php esc_html_e( 'No Google credentials found in database. Add one below to begin.', 'revboost-store-data-sync' ); ?></p>
                        <?php else : ?>
                            <table class="revsheet-data-table revsheet-creds-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Account Name & Email', 'revboost-store-data-sync' ); ?></th>
                                        <th><?php esc_html_e( 'Project ID', 'revboost-store-data-sync' ); ?></th>
                                        <th style="text-align: right;"><?php esc_html_e( 'Actions', 'revboost-store-data-sync' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody id="revsheet-creds-tbody">
                                    <?php foreach ( $credentials as $id => $cred ) : ?>
                                        <tr data-id="<?php echo esc_attr( $id ); ?>">
                                            <td>
                                                <strong class="revsheet-cred-item-name"><?php echo esc_html( $cred['name'] ); ?></strong>
                                                <div class="revsheet-cred-item-email">
                                                    <code><?php echo esc_html( $cred['client_email'] ); ?></code>
                                                    <button type="button" class="button button-small revsheet-btn-copy" data-copy="cred-email-<?php echo esc_attr( $id ); ?>" title="<?php esc_attr_e( 'Copy Email', 'revboost-store-data-sync' ); ?>">
                                                        <span class="dashicons dashicons-clipboard"></span>
                                                    </button>
                                                    <span id="cred-email-<?php echo esc_attr( $id ); ?>" style="display: none;"><?php echo esc_html( $cred['client_email'] ); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="revsheet-badge-tag"><?php echo esc_html( ! empty( $cred['project_id'] ) ? $cred['project_id'] : 'Google Cloud' ); ?></span>
                                            </td>
                                            <td style="text-align: right;">
                                                <button type="button" class="button button-small revsheet-btn-delete-cred" data-id="<?php echo esc_attr( $id ); ?>" title="<?php esc_attr_e( 'Delete Credential', 'revboost-store-data-sync' ); ?>">
                                                    <span class="dashicons dashicons-trash"></span>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Add New Credential Form -->
                <div class="revsheet-card revsheet-inner-card" id="revsheet-tab-add-cred-box" style="margin-top: 20px;">
                    <h3>
                        <span class="dashicons dashicons-cloud-upload"></span>
                        <?php esc_html_e( 'Upload / Add Service Account JSON', 'revboost-store-data-sync' ); ?>
                    </h3>
                    
                    <div class="revsheet-form-group" style="margin-top: 15px;">
                        <label class="revsheet-label" for="revsheet_tab_cred_name"><?php esc_html_e( 'Account Label / Friendly Name', 'revboost-store-data-sync' ); ?></label>
                        <input type="text" id="revsheet_tab_cred_name" class="regular-text revsheet-input" placeholder="<?php esc_attr_e( 'e.g. Primary Store Sheet Account', 'revboost-store-data-sync' ); ?>">
                    </div>

                    <div class="revsheet-form-group">
                        <label class="revsheet-label" for="revsheet_tab_cred_file"><?php esc_html_e( 'Upload JSON Key File', 'revboost-store-data-sync' ); ?></label>
                        <input type="file" id="revsheet_tab_cred_file" accept=".json" class="revsheet-file-input">
                    </div>

                    <div class="revsheet-form-group">
                        <label class="revsheet-label" for="revsheet_tab_cred_json"><?php esc_html_e( 'Or Paste JSON Content directly', 'revboost-store-data-sync' ); ?></label>
                        <textarea id="revsheet_tab_cred_json" class="large-text code revsheet-textarea" rows="5" placeholder='{"type": "service_account", "project_id": "...", "client_email": "...", "private_key": "..."}'></textarea>
                    </div>

                    <div style="margin-top: 15px; display: flex; gap: 10px; align-items: center;">
                        <button type="button" class="button button-primary button-large" id="revsheet-btn-tab-save-cred">
                            <span class="dashicons dashicons-saved"></span>
                            <?php esc_html_e( 'Save Credential to Database', 'revboost-store-data-sync' ); ?>
                        </button>
                        <span id="revsheet-tab-cred-status" class="revsheet-inline-status"></span>
                    </div>
                </div>
            </div>

            <!-- Right: Video Guide Only & Google Cloud Credentials Link -->
            <div class="revsheet-credentials-right" style="align-self: start;">
                <?php
                $revsheet_cred_video_url = apply_filters( 'revsheet_credentials_video_url', 'https://www.youtube.com/watch?v=QAhOMrSe29s&list=PLQEZsl_HJRl0&index=4' );
                $revsheet_cred_video_id  = '';
                if ( ! empty( $revsheet_cred_video_url ) && preg_match( '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{11})/', (string) $revsheet_cred_video_url, $yt_matches ) ) {
                    $revsheet_cred_video_id = $yt_matches[1];
                }
                $revsheet_cred_thumb_url = $revsheet_cred_video_id ? 'https://img.youtube.com/vi/' . $revsheet_cred_video_id . '/hqdefault.jpg' : '';
                ?>
                <div class="revsheet-video-card revsheet-instruction-card" style="height: auto;">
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

                    <div style="margin-top: 4px;">
                        <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; text-decoration: none; font-weight: 600; padding: 8px 12px; height: auto; background: #ffffff; border-color: #0F9D58; color: #0F9D58; border-radius: 8px;">
                            <span class="dashicons dashicons-external" style="font-size: 16px; width: 16px; height: 16px; vertical-align: -2px;"></span>
                            <span><?php esc_html_e( 'Open Google Cloud Platform (Credentials)', 'revboost-store-data-sync' ); ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
