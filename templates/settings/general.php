<?php
/**
 * General Settings Tab for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$settings              = get_option( 'revsheet_settings', revsheet_get_defaults() );
$revsheet_active_addon = apply_filters( 'revsheet_check_active_addon', false );
$batch_size            = ! empty( $settings['batch_size'] ) ? intval( $settings['batch_size'] ) : 100;
$api_timeout           = ! empty( $settings['api_timeout'] ) ? intval( $settings['api_timeout'] ) : 30;
$notify_email          = ! empty( $settings['notify_email'] ) ? $settings['notify_email'] : get_option( 'admin_email' );
$detailed_logs         = ! isset( $settings['enable_detailed_logs'] ) || '1' === (string) $settings['enable_detailed_logs'];
$stock_request_sync    = ! isset( $settings['enable_stock_request_sync'] ) || '1' === (string) $settings['enable_stock_request_sync'];
$abandoned_cart_sync      = ! isset( $settings['enable_abandoned_cart_sync'] ) || '1' === (string) $settings['enable_abandoned_cart_sync'];
$visitor_track            = ! isset( $settings['enable_visitor_track'] ) || '1' === (string) $settings['enable_visitor_track'];
$default_whatsapp_country = function_exists( 'revsheet_get_default_whatsapp_country' ) ? revsheet_get_default_whatsapp_country() : 'US';
$whatsapp_countries       = function_exists( 'revsheet_get_whatsapp_country_codes' ) ? revsheet_get_whatsapp_country_codes() : [];
?>
<div id="general" class="revsheet-tab-content">
    <div class="revsheet-card">
        <div class="revsheet-card-header">
            <div class="revsheet-card-header-left">
                <h2><?php esc_html_e( 'System & Performance Configuration', 'revboost-store-data-sync' ); ?></h2>
                <span class="revsheet-card-subtitle"><?php esc_html_e( 'Configure background workers, sync throttling, memory optimization, and alerting.', 'revboost-store-data-sync' ); ?></span>
            </div>
        </div>

        <form class="revsheet-form" id="revsheet-general-settings-form">
            <div class="revsheet-form-grid" style="margin-top: 20px;">
                <div class="revsheet-form-group">
                    <label class="revsheet-label" for="revsheet_batch_size"><?php esc_html_e( 'Sync Batch Size (Records per chunk)', 'revboost-store-data-sync' ); ?></label>
                    <input type="number" id="revsheet_batch_size" name="batch_size" class="small-text revsheet-input" value="<?php echo esc_attr( $batch_size ); ?>" min="10" max="1000">
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Lower this value if your server encounters PHP timeout or memory limits during bulk sync.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label" for="revsheet_api_timeout"><?php esc_html_e( 'Google API Timeout (Seconds)', 'revboost-store-data-sync' ); ?></label>
                    <input type="number" id="revsheet_api_timeout" name="api_timeout" class="small-text revsheet-input" value="<?php echo esc_attr( $api_timeout ); ?>" min="10" max="120">
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Maximum seconds to wait for Google Sheets API to respond.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label" for="revsheet_notify_email"><?php esc_html_e( 'Failure Alert Email Notification', 'revboost-store-data-sync' ); ?></label>
                    <input type="email" id="revsheet_notify_email" name="notify_email" class="regular-text revsheet-input" value="<?php echo esc_attr( $notify_email ); ?>">
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Get notified immediately if an automated sync task fails.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <?php if ( ! $revsheet_active_addon ) : ?>
                    <div class="revsheet-form-group">
                        <label class="revsheet-label">
                            <?php esc_html_e( 'Auto-Clear Sync Logs After', 'revboost-store-data-sync' ); ?>
                            <span class="revsheet-pill" style="font-size: 11px; padding: 2px 7px; background: #dbeafe; color: #1e40af; font-weight: 700; border-radius: 4px; margin-left: 6px;">PRO</span>
                        </label>
                        <select class="revsheet-select" style="max-width: 380px;" disabled>
                            <option><?php esc_html_e( 'Keep Last 5 Updates (Free Plan Default)', 'revboost-store-data-sync' ); ?></option>
                        </select>
                        <span class="revsheet-field-hint" style="color: #64748b;">
                            <?php esc_html_e( 'In the Free version, only the latest 5 updates are kept. Upgrade to Pro to customize automatic log clearing (7, 14, 30, 60, 90 days or unlimited) to keep your database lean.', 'revboost-store-data-sync' ); ?>
                        </span>
                    </div>
                <?php else : ?>
                    <?php do_action( 'revsheet_render_general_pro_settings', $settings ); ?>
                <?php endif; ?>

                <div class="revsheet-form-group">
                    <label class="revsheet-label" for="revsheet_webhook_token"><?php esc_html_e( 'Google Apps Script Webhook Token', 'revboost-store-data-sync' ); ?></label>
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; max-width: 580px;">
                        <input type="password" id="revsheet_webhook_token" name="webhook_token" class="regular-text revsheet-input" autocomplete="off" value="<?php echo esc_attr( function_exists( 'revsheet_get_webhook_token' ) ? revsheet_get_webhook_token() : get_option( 'revsheet_webhook_token', '758deaf421' ) ); ?>" style="flex: 1; min-width: 220px; height: 38px; font-family: monospace; font-size: 13px; letter-spacing: 0.5px;">
                        <button type="button" id="revsheet-toggle-webhook-token" class="button button-secondary" title="<?php esc_attr_e( 'Show / Hide Webhook Token', 'revboost-store-data-sync' ); ?>" style="display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 13px; border-radius: 6px; font-weight: 600; background: #ffffff; border: 1px solid #cbd5e1; color: #334155; white-space: nowrap; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                            <span class="dashicons dashicons-visibility" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px; margin: 0;"></span>
                            <span class="toggle-text"><?php esc_html_e( 'Show', 'revboost-store-data-sync' ); ?></span>
                        </button>
                        <button type="button" class="button button-secondary revsheet-btn-copy revsheet-btn-copy-main" data-copy="revsheet_webhook_token" title="<?php esc_attr_e( 'Copy Webhook Token', 'revboost-store-data-sync' ); ?>" style="display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 14px; border-radius: 6px; font-weight: 600; background: #f8fafc; border: 1px solid #cbd5e1; color: #1e293b; white-space: nowrap; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                            <span class="dashicons dashicons-clipboard" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px; margin: 0;"></span>
                            <span class="copy-text"><?php esc_html_e( 'Copy', 'revboost-store-data-sync' ); ?></span>
                        </button>
                    </div>
                    <span class="revsheet-field-hint"><?php esc_html_e( 'This secret token authenticates Google Sheets Apps Script webhook sync requests with your WordPress site.', 'revboost-store-data-sync' ); ?></span>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label"><?php esc_html_e( 'Real-time Event Webhook Logging', 'revboost-store-data-sync' ); ?></label>
                    <label class="revsheet-checkbox-label">
                        <input type="checkbox" name="enable_detailed_logs" value="1" <?php checked( $detailed_logs ); ?>>
                        <span><?php esc_html_e( 'Log all incoming Apps Script webhook calls and outgoing sync payloads', 'revboost-store-data-sync' ); ?></span>
                    </label>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label"><?php esc_html_e( 'Out-of-Stock Request Collection (On / Off)', 'revboost-store-data-sync' ); ?></label>
                    <label class="revsheet-checkbox-label">
                        <input type="checkbox" name="enable_stock_request_sync" value="1" <?php checked( $stock_request_sync ); ?>>
                        <span><?php esc_html_e( 'Collect customer WhatsApp stock requests and sync to connected Google Sheets (Default: ON). Only collects after a Stock Request Sheet is connected; turn off to stop all collection & sheet sync.', 'revboost-store-data-sync' ); ?></span>
                    </label>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label" for="revsheet_default_whatsapp_country"><?php esc_html_e( 'Default Country Code (Out-of-Stock WhatsApp Form)', 'revboost-store-data-sync' ); ?></label>
                    <select id="revsheet_default_whatsapp_country" name="default_whatsapp_country" class="revsheet-select" style="max-width: 380px;">
                        <?php foreach ( $whatsapp_countries as $iso_code => $country_info ) : ?>
                            <option value="<?php echo esc_attr( $iso_code ); ?>" <?php selected( $default_whatsapp_country, $iso_code ); ?>>
                                <?php echo esc_html( $country_info['label'] ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="revsheet-field-hint"><?php esc_html_e( 'Default country code pre-selected in the Out-of-Stock WhatsApp number input on product pages (Default: United States +1).', 'revboost-store-data-sync' ); ?></span>
                </div>

                <?php
                $sa_defaults = function_exists( 'revsheet_get_defaults' ) ? revsheet_get_defaults() : [];
                $sa_text_fields = [
                    'stock_alert_title'             => __( 'Notice Heading / Title', 'revboost-store-data-sync' ),
                    'stock_alert_subtitle'          => __( 'Notice Description / Subtitle', 'revboost-store-data-sync' ),
                    'stock_alert_placeholder'       => __( 'Phone Input Placeholder', 'revboost-store-data-sync' ),
                    'stock_alert_button_text'       => __( 'Submit Button Text', 'revboost-store-data-sync' ),
                    'stock_alert_invalid_phone_msg' => __( 'Invalid Phone Notice', 'revboost-store-data-sync' ),
                    'stock_alert_success_msg'       => __( 'Success Confirmation Message', 'revboost-store-data-sync' ),
                    'stock_alert_duplicate_msg'     => __( 'Already Requested Message', 'revboost-store-data-sync' ),
                    'stock_alert_error_msg'         => __( 'General Error Message', 'revboost-store-data-sync' ),
                    'stock_alert_server_error_msg'  => __( 'Server Error Message', 'revboost-store-data-sync' ),
                ];
                ?>
                <div class="revsheet-form-group" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                    <label class="revsheet-label" style="margin-bottom: 4px;"><?php esc_html_e( 'Out-of-Stock WhatsApp Notice & Messages (A–Z Customizable)', 'revboost-store-data-sync' ); ?></label>
                    <span class="revsheet-field-hint" style="display: block; margin-bottom: 12px;"><?php esc_html_e( 'Customize every text shown in the Out-of-Stock WhatsApp notification box on product pages. Default language is English.', 'revboost-store-data-sync' ); ?></span>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px;">
                        <?php foreach ( $sa_text_fields as $sa_key => $sa_label ) :
                            $sa_default = isset( $sa_defaults[ $sa_key ] ) ? $sa_defaults[ $sa_key ] : '';
                            $sa_val     = ( isset( $settings[ $sa_key ] ) && '' !== trim( (string) $settings[ $sa_key ] ) ) ? $settings[ $sa_key ] : $sa_default;
                            ?>
                            <div>
                                <label for="revsheet_<?php echo esc_attr( $sa_key ); ?>" style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px;">
                                    <?php echo esc_html( $sa_label ); ?>
                                </label>
                                <input
                                    type="text"
                                    id="revsheet_<?php echo esc_attr( $sa_key ); ?>"
                                    name="<?php echo esc_attr( $sa_key ); ?>"
                                    value="<?php echo esc_attr( $sa_val ); ?>"
                                    placeholder="<?php echo esc_attr( $sa_default ); ?>"
                                    class="revsheet-input"
                                    style="width: 100%;"
                                >
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label"><?php esc_html_e( 'Abandoned Checkout Lead Collection (On / Off)', 'revboost-store-data-sync' ); ?></label>
                    <label class="revsheet-checkbox-label">
                        <input type="checkbox" name="enable_abandoned_cart_sync" value="1" <?php checked( $abandoned_cart_sync ); ?>>
                        <span><?php esc_html_e( 'Capture abandoned checkout leads and sync to connected Google Sheets (Default: ON). Only collects after an Abandoned Cart Sheet is connected; turn off to stop all collection & sheet sync.', 'revboost-store-data-sync' ); ?></span>
                    </label>
                </div>

                <div class="revsheet-form-group">
                    <label class="revsheet-label"><?php esc_html_e( 'Frontend Visitor Page Tracking (On / Off)', 'revboost-store-data-sync' ); ?></label>
                    <label class="revsheet-checkbox-label">
                        <input type="checkbox" name="enable_visitor_track" value="1" <?php checked( $visitor_track ); ?>>
                        <span><?php esc_html_e( 'Enable privacy-safe frontend page visit tracking to connected Google Sheets (Default: ON). Only collects after a Visitor Tracking Sheet is connected; turn off to stop all collection & sheet sync.', 'revboost-store-data-sync' ); ?></span>
                    </label>
                </div>
            </div>

            <?php if ( ! $revsheet_active_addon ) : ?>
            <div class="revsheet-pro-notice-box" style="background: #fffdf6; border: 1px solid #f59e0b; padding: 14px 18px; border-radius: 6px; margin: 24px 0 10px 0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 16px;">👑</span>
                    <p style="margin: 0; font-size: 13px; color: #b45309; font-weight: 500;">
                        <strong><?php esc_html_e( 'Available in Premium Extension:', 'revboost-store-data-sync' ); ?></strong>
                        <?php esc_html_e( 'Connect multiple Google Sheets simultaneously, multi-sheet mesh sync, full audit rollback, and automated cron sync.', 'revboost-store-data-sync' ); ?>
                    </p>
                </div>
                <?php if ( defined( 'REVSHEET_PREM_FILE' ) ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=revsheet-premium-license' ) ); ?>" class="button button-primary" style="background: #7c3aed; border-color: #6d28d9; color: #fff; font-weight: 600; text-decoration: none; border-radius: 4px; padding: 5px 14px; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                        <span>🔑</span> <?php esc_html_e( 'Activate License', 'revboost-store-data-sync' ); ?>
                    </a>
                <?php else : ?>
                    <a href="https://revboostlab.com/revboost-store-data-sync" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background: #f59e0b; border-color: #d97706; color: #fff; font-weight: 600; text-decoration: none; border-radius: 4px; padding: 5px 14px; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                        <span>👑</span> <?php esc_html_e( 'Get Premium', 'revboost-store-data-sync' ); ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="revsheet-footer" style="margin-top: 30px;">
                <button type="submit" class="button button-primary button-large revsheet-btn-save">
                    <?php esc_html_e( 'Save Settings', 'revboost-store-data-sync' ); ?>
                </button>
                <span class="revsheet-save-status" style="margin-left: 10px; display: inline-block;"></span>
            </div>
        </form>
    </div>
</div>

