<?php
/**
 * Hook Class for RevBoost Store Data Sync
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( '\Revsheet\Hooks' ) ) {

    /**
     * Hook Class for RevBoost Store Data Sync
     *
     * @package RevBoostStoreDataSync
     * @since   1.0.0
     */
    final class Hooks {

        /**
         * Constructor
         */
        public function __construct() {
            $this->add_actions();
        }

        /**
         * Register core actions and filters
         *
         * @return void
         */
        public function add_actions() {
            add_filter( 'plugin_action_links_' . plugin_basename( REVSHEET_FILE ), [ $this, 'add_plugin_action_links' ] );
            add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
            add_action( 'admin_menu', [ $this, 'add_get_premium_menu' ], 40 );
            add_action( 'admin_enqueue_scripts', [ $this, 'admin_enqueue_scripts' ] );
            add_action( 'admin_head', [ $this, 'admin_menu_icon_styles' ] );
        }

        /**
         * Activation logic
         *
         * @return void
         */
        public function activate() {
            if ( function_exists( 'revsheet_activate_plugin' ) ) {
                revsheet_activate_plugin();
            } else {
                revsheet_create_database_tables();
                if ( false === get_option( 'revsheet_settings' ) ) {
                    add_option( 'revsheet_settings', revsheet_get_defaults() );
                }
                update_option( 'revsheet_version', REVSHEET_VERSION );
            }
        }

        /**
         * Add plugin action links (Settings link on Plugins page)
         *
         * @param array $links Action links.
         * @return array
         */
        public function add_plugin_action_links( $links ) {
            $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=revboost-store-data-sync' ) ) . '">' . esc_html__( 'Settings', 'revboost-store-data-sync' ) . '</a>';
            array_unshift( $links, $settings_link );
            return $links;
        }

        /**
         * Register Admin Menus
         *
         * @return void
         */
        public function add_admin_menu() {
            // Main Top Level Menu.
            add_menu_page(
                __( 'RevBoost Store Data Sync for Google Sheets', 'revboost-store-data-sync' ),
                __( 'Store Data Sync', 'revboost-store-data-sync' ),
                'manage_options',
                'revboost-store-data-sync',
                [ $this, 'render_settings_page' ],
                REVSHEET_PUBLIC . 'org-assets/icon.svg',
                56
            );

            // Submenu 1: All Sync Tasks (Default)
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Sync Tasks & Feeds', 'revboost-store-data-sync' ),
                __( 'Sync Tasks', 'revboost-store-data-sync' ),
                'manage_options',
                'revboost-store-data-sync',
                [ $this, 'render_settings_page' ]
            );

            // Submenu 2: Universal Google Sheet Importer
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Universal Google Sheet Importer', 'revboost-store-data-sync' ),
                __( 'Sheet Importer', 'revboost-store-data-sync' ),
                'manage_options',
                'revsheet-import',
                [ $this, 'render_import_page' ]
            );

            // Submenu 3: Google API Credentials
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Google API Credentials', 'revboost-store-data-sync' ),
                __( 'Google Credentials', 'revboost-store-data-sync' ),
                'manage_options',
                'revsheet-google-api',
                [ $this, 'render_google_api_page' ]
            );

            // Submenu 4: Google Sheet Sync Logs & History
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Sync Logs & History', 'revboost-store-data-sync' ),
                __( 'Sync Logs', 'revboost-store-data-sync' ),
                'manage_options',
                'revsheet-logs',
                [ $this, 'render_logs_page' ]
            );

            // Submenu 5: General Settings
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Settings', 'revboost-store-data-sync' ),
                __( 'Settings', 'revboost-store-data-sync' ),
                'manage_options',
                'revsheet-settings',
                [ $this, 'render_settings_sub_page' ]
            );

            // Submenu 6: Documentation & Support (Unified)
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Docs & Support', 'revboost-store-data-sync' ),
                __( 'Docs & Support', 'revboost-store-data-sync' ),
                'manage_options',
                'revsheet-docs',
                [ $this, 'render_docs_page' ]
            );

            // Submenu 7: Comparison Feature
            add_submenu_page(
                'revboost-store-data-sync',
                __( 'Comparison Feature', 'revboost-store-data-sync' ),
                __( 'Comparison Feature', 'revboost-store-data-sync' ) . ' <span class="awaiting-mod" style="background:#7c3aed;color:#ffffff;border-radius:10px;padding:1px 6px;font-size:9.5px;font-weight:700;margin-left:4px;">PRO</span>',
                'manage_options',
                'revsheet-compare',
                [ $this, 'render_compare_page' ]
            );

            // Hidden legacy route for Support (null parent so direct bookmarks/links continue working)
            add_submenu_page(
                null,
                __( 'Help & Support', 'revboost-store-data-sync' ),
                __( 'Support', 'revboost-store-data-sync' ),
                'manage_options',
                'revsheet-support',
                [ $this, 'render_support_page' ]
            );
        }

        /**
         * Register Get Premium Submenu if Premium plugin is not active on this site.
         *
         * @return void
         */
        public function add_get_premium_menu() {
            // If premium plugin is active on this site, do not show Get Premium submenu
            if ( defined( 'REVSHEET_PREM_FILE' ) ) {
                return;
            }

            $hook_name = add_submenu_page(
                'revboost-store-data-sync',
                __( 'Get Premium', 'revboost-store-data-sync' ),
                '<span style="color:#f59e0b; font-weight:700;">👑 ' . __( 'Get Premium', 'revboost-store-data-sync' ) . '</span>',
                'manage_options',
                'revsheet-get-premium',
                '__return_null'
            );

            add_action( "load-{$hook_name}", function() {
                wp_redirect( 'https://revboostlab.com/revboost-store-data-sync' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
                exit;
            } );
        }

        /**
         * Render admin menu icon CSS for the WordPress sidebar
         *
         * @return void
         */
        public function admin_menu_icon_styles() {
            ?>
            <style>
                #toplevel_page_revboost-store-data-sync .wp-menu-image img {
                    width: 20px;
                    height: 20px;
                    padding: 7px 0 0 0;
                    object-fit: contain;
                    opacity: 0.85;
                    transition: opacity 0.2s ease;
                }
                #toplevel_page_revboost-store-data-sync:hover .wp-menu-image img,
                #toplevel_page_revboost-store-data-sync.wp-has-current-submenu .wp-menu-image img {
                    opacity: 1;
                }
            </style>
            <?php
        }

        /**
         * Enqueue admin scripts and styles
         *
         * @param string $hook Current admin page hook.
         * @return void
         */
        public function admin_enqueue_scripts( $hook ) {
            // Allow all SheetSync top-level and sub-menu pages
            if ( false === strpos( $hook, 'revboost-store-data-sync' ) && false === strpos( $hook, 'revsheet' ) ) {
                return;
            }

            $css_ver = file_exists( REVSHEET_PATH . 'assets/css/admin.css' ) ? filemtime( REVSHEET_PATH . 'assets/css/admin.css' ) : REVSHEET_VERSION;
            $js_ver  = file_exists( REVSHEET_PATH . 'assets/js/admin.js' ) ? filemtime( REVSHEET_PATH . 'assets/js/admin.js' ) : REVSHEET_VERSION;

            // Enqueue Select2 / SelectWoo CSS if registered by WooCommerce or other plugins
            $select_css_dep = [];
            if ( wp_style_is( 'select2', 'registered' ) ) {
                wp_enqueue_style( 'select2' );
                $select_css_dep[] = 'select2';
            } elseif ( function_exists( 'WC' ) && file_exists( WC()->plugin_path() . '/assets/css/select2.css' ) ) {
                wp_register_style( 'revsheet-wc-select2', WC()->plugin_url() . '/assets/css/select2.css', [], WC()->version );
                wp_enqueue_style( 'revsheet-wc-select2' );
                $select_css_dep[] = 'revsheet-wc-select2';
            } elseif ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
                wp_enqueue_style( 'woocommerce_admin_styles' );
                $select_css_dep[] = 'woocommerce_admin_styles';
            }

            // Enqueue Select2 / SelectWoo Script if registered by WooCommerce or other plugins
            $script_deps = [ 'jquery' ];
            if ( wp_script_is( 'selectWoo', 'registered' ) ) {
                wp_enqueue_script( 'selectWoo' );
                $script_deps[] = 'selectWoo';
            } elseif ( wp_script_is( 'select2', 'registered' ) ) {
                wp_enqueue_script( 'select2' );
                $script_deps[] = 'select2';
            }

            wp_enqueue_style(
                'revsheet-admin-css',
                REVSHEET_PUBLIC . 'css/admin.css',
                $select_css_dep,
                $css_ver
            );

            wp_enqueue_script(
                'revsheet-admin-js',
                REVSHEET_PUBLIC . 'js/admin.js',
                $script_deps,
                $js_ver,
                true
            );

            // If on the License page, ensure SDK stylesheet & script are enqueued
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $page_param = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
            if ( 'revsheet-premium-license' === $page_param || 'revsheet-license' === $page_param || false !== strpos( $page_param, 'license' ) ) {
                $sdk_css_url = file_exists( REVSHEET_PATH . 'sdk/css/revboostlab-sdk-style.css' )
                    ? plugins_url( 'sdk/css/revboostlab-sdk-style.css', REVSHEET_FILE )
                    : ( defined( 'REVSHEET_PREM_FILE' ) ? plugins_url( 'sdk/css/revboostlab-sdk-style.css', REVSHEET_PREM_FILE ) : '' );
                $sdk_js_url  = file_exists( REVSHEET_PATH . 'sdk/js/revboostlab-sdk-script.js' )
                    ? plugins_url( 'sdk/js/revboostlab-sdk-script.js', REVSHEET_FILE )
                    : ( defined( 'REVSHEET_PREM_FILE' ) ? plugins_url( 'sdk/js/revboostlab-sdk-script.js', REVSHEET_PREM_FILE ) : '' );

                wp_enqueue_style( 'dashicons' );
                if ( $sdk_css_url ) {
                    wp_enqueue_style( 'revsheet-sdk-style', $sdk_css_url, [ 'dashicons' ], REVSHEET_VERSION );
                }
                if ( $sdk_js_url ) {
                    wp_enqueue_script( 'revboostlab-sdk-script', $sdk_js_url, [ 'jquery' ], REVSHEET_VERSION, true );
                }
            }

            wp_localize_script(
                'revsheet-admin-js',
                'revsheet_admin_params',
                [
                    'ajax_url'             => admin_url( 'admin-ajax.php' ),
                    'site_url'             => home_url(),
                    'webhook_token'        => function_exists( 'revsheet_get_webhook_token' ) ? revsheet_get_webhook_token() : get_option( 'revsheet_webhook_token', '758deaf421' ),
                    'nonce'                => wp_create_nonce( 'revsheet_admin_nonce' ),
                    'is_pro_active'        => (bool) apply_filters( 'revsheet_check_active_addon', false ),
                    'extra_product_fields' => (array) apply_filters( 'revsheet_admin_extra_product_fields', [] ),
                    'extra_order_fields'   => (array) apply_filters( 'revsheet_admin_extra_order_fields', [] ),
                    'extra_user_fields'    => (array) apply_filters( 'revsheet_admin_extra_user_fields', [] ),
                    'extra_post_fields'    => (array) apply_filters( 'revsheet_admin_extra_post_fields', [] ),
                    'custom_meta_presets'  => (array) apply_filters( 'revsheet_admin_custom_meta_presets', [] ),
                    'order_itemmeta_keys'  => Column::get_order_itemmeta_keys(),
                    'i18n'                 => [
                        'saving'               => __( 'Saving settings...', 'revboost-store-data-sync' ),
                        'saved'                => __( 'Settings saved successfully!', 'revboost-store-data-sync' ),
                        'error'                => __( 'Failed to save settings.', 'revboost-store-data-sync' ),
                        'save_sync'            => __( 'Save Task & Run Initial Sync Now', 'revboost-store-data-sync' ),
                        'enable_api_required'  => __( 'Please enable Google Sheet API in Google Cloud Console and check the confirmation box to proceed.', 'revboost-store-data-sync' ),
                        'select_cred_required' => __( 'Please select or upload a Google Service Account JSON key before continuing.', 'revboost-store-data-sync' ),
                        'exporting_batch'      => __( 'Exporting batch of orders...', 'revboost-store-data-sync' ),
                        'export_complete'      => __( 'All orders exported successfully!', 'revboost-store-data-sync' ),
                        'notice_product'       => __( 'Need to sync more Product fields? Unlock SKU, Categories, Tags, Weight, Dimensions, Gallery Images, Stock Management, and Custom ACF / Meta Attributes in Premium.', 'revboost-store-data-sync' ),
                        'notice_order'         => __( 'Need to sync more Order fields? Unlock Customer Contact Details, Full Billing & Shipping Addresses, Line Items, Discounts, Taxes, Order Notes, and Custom Meta Fields in Premium.', 'revboost-store-data-sync' ),
                        'notice_user'          => __( 'Need to sync more User fields? Unlock First & Last Names, Nickname, Website, Full Billing & Shipping Addresses, Phone Number, and Custom User Meta / ACF Fields in Premium.', 'revboost-store-data-sync' ),
                        'notice_post'          => __( 'Need to sync more Post fields? Unlock Post Slug, Author, Categories, Tags, Post Excerpt, Featured Image URL, and Custom Post Meta / ACF Fields in Premium.', 'revboost-store-data-sync' ),
                        'notice_visitor'       => __( 'Need more Visitor Analytics fields? Unlock Referrer URL, Device Type, Browser, Geo-Location (Country & City), UTM Tracking Parameters, and Extended Analytics in Premium.', 'revboost-store-data-sync' ),
                    ],
                ]
            );
        }

        /**
         * Render the main settings & tasks page
         *
         * @return void
         */
        public function render_settings_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'RevBoost Store Data Sync', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'tasks' ] );
                    $this->load_template( 'settings/tasks-list' );
                    $this->load_template( 'settings/wizard' );
                    ?>
                </div>
                <div class="clear" style="clear: both;"></div>
            </div>
            <?php
        }

        /**
         * Render the standalone Import / Export sub-menu page
         *
         * @return void
         */
        public function render_import_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'Sheet Importer & Exporter', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'import' ] );
                    $this->load_template( 'settings/import-export', [ 'is_standalone' => true ] );
                    ?>
                </div>
                <div class="clear" style="clear: both;"></div>
            </div>
            <?php
        }

        /**
         * Render Google API sub-menu page
         *
         * @return void
         */
        public function render_google_api_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'Google API Credentials', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'google-api' ] );
                    $this->load_template( 'settings/google-api', [ 'is_standalone' => true ] );
                    ?>
                </div>
                <div class="clear" style="clear: both;"></div>
            </div>
            <?php
        }

        /**
         * Render Settings sub-menu page
         *
         * @return void
         */
        public function render_settings_sub_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'General Settings', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'settings' ] );
                    $this->load_template( 'settings/settings-tabs' );
                    $this->load_template( 'settings/general', [ 'is_active' => true ] );
                    ?>
                </div>
                <div class="clear" style="clear: both;"></div>
            </div>
            <?php
        }

        /**
         * Render Sync Logs & History page
         *
         * @return void
         */
        public function render_logs_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'Sync Logs & History', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'logs' ] );
                    $this->load_template( 'settings/logs-page' );
                    ?>
                </div>
                <div class="clear" style="clear: both;"></div>
            </div>
            <?php
        }

        /**
         * Render Documentation & Support page
         *
         * @return void
         */
        public function render_docs_page() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation parameter only.
            $active_subtab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'guide';
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'Docs & Support', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'docs' ] );
                    $this->load_template( 'settings/docs', [ 'active_subtab' => $active_subtab ] );
                    ?>
                </div>
            </div>
            <?php
        }

        /**
         * Render Support route (opens Support subtab in Docs & Support)
         *
         * @return void
         */
        public function render_support_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'Help & Support', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'docs' ] );
                    $this->load_template( 'settings/docs', [ 'active_subtab' => 'support' ] );
                    ?>
                </div>
            </div>
            <?php
        }

        /**
         * Render Comparison Feature page
         *
         * @return void
         */
        public function render_compare_page() {
            ?>
            <div class="revsheet-wrapper wrap">
                <h1 class="screen-reader-text"><?php esc_html_e( 'Comparison Feature', 'revboost-store-data-sync' ); ?></h1>
                <hr class="wp-header-end">
                <div class="revsheet-container">
                    <?php
                    $this->load_template( 'settings/header', [ 'active_page' => 'compare' ] );
                    $this->load_template( 'settings/feature-comparison' );
                    ?>
                </div>
            </div>
            <?php
        }

        /**
         * Load template helper
         *
         * @param string $template Template path relative to templates directory.
         * @param array  $data Optional data to pass to template.
         * @return void
         */
        public function load_template( $template, $data = [] ) {
            $file = REVSHEET_TEMPLATES . $template . '.php';
            if ( file_exists( $file ) ) {
                if ( ! empty( $data ) ) {
                    extract( $data ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
                }
                include $file;
            }
        }
    }

    class_alias( '\Revsheet\Hooks', '\Revsheet\AdminHooks' );
    class_alias( '\Revsheet\Hooks', '\RevBoostSheetSync\Hooks' );
    class_alias( '\Revsheet\Hooks', '\RevBoostSheetSync\AdminHooks' );

    // Instantiate Hooks.
    new Hooks();
}
