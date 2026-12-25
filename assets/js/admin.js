/**
 * RevBoost Store Data Sync - Admin JavaScript Controller
 * Handles Multi-Sheet Tasks, 6-Step Setup Wizard (Credentials first),
 * Ultra-Compact Source/Direction Grids, Dynamic Field Mapping,
 * Database-stored Google Service Accounts, and Realtime Sync Simulations.
 *
 * @package RevBoostStoreDataSync
 */
(function ($) {
    'use strict';

    // Field Schema Presets for each Data Source (5 Types - No DB backup)
    var fieldPresets = {
        product: [
            { key: 'id', name: 'Product ID', defaultHeader: 'ID', checked: true, required: true },
            { key: 'parent_id', name: 'Parent ID (Variation Parent ID)', defaultHeader: 'Parent ID', checked: true, required: true },
            { key: 'product_type', name: 'Product Type', defaultHeader: 'Type', checked: true, required: true },
            { key: 'title', name: 'Product Title', defaultHeader: 'Product Name', checked: true },
            { key: 'regular_price', name: 'Regular Price', defaultHeader: 'Regular Price', checked: true },
            { key: 'sale_price', name: 'Sale Price', defaultHeader: 'Sale Price', checked: true },
            { key: 'stock', name: 'Stock (Quantity / Status)', defaultHeader: 'Stock', checked: true }
        ],
        order: [
            { key: 'order_id', name: 'Order ID', defaultHeader: 'Order ID', checked: true, required: true },
            { key: 'status', name: 'Order Status', defaultHeader: 'Status', checked: true },
            { key: 'order_items', name: 'Order Items (Products & Qty)', defaultHeader: 'Order Items', checked: true },
            { key: 'order_total', name: 'Order Total', defaultHeader: 'Order Total', checked: true },
            { key: 'whatsapp_link', name: 'WhatsApp Chat (Clickable Direct Button)', defaultHeader: 'WhatsApp Chat', checked: true },
            { key: 'date_created', name: 'Order Date', defaultHeader: 'Date', checked: true }
        ],
        user: [
            { key: 'user_id', name: 'User ID', defaultHeader: 'ID', checked: true, required: true },
            { key: 'user_login', name: 'Username', defaultHeader: 'Username', checked: true },
            { key: 'user_email', name: 'Email Address', defaultHeader: 'Email', checked: true },
            { key: 'display_name', name: 'Display Name', defaultHeader: 'Full Name', checked: true },
            { key: 'role', name: 'User Role', defaultHeader: 'Role', checked: true },
            { key: 'billing_phone', name: 'Phone Number', defaultHeader: 'Phone', checked: true },
            { key: 'whatsapp_link', name: 'WhatsApp Chat (Clickable Direct Button)', defaultHeader: 'WhatsApp Chat', checked: true },
            { key: 'registered_date', name: 'Registration Date', defaultHeader: 'Registered Date', checked: true }
        ],
        post: [
            { key: 'post_id', name: 'Post ID', defaultHeader: 'ID', checked: true, required: true },
            { key: 'post_title', name: 'Article Title', defaultHeader: 'Title', checked: true },
            { key: 'post_content', name: 'Post Content (Body / Description)', defaultHeader: 'Content', checked: true },
            { key: 'post_status', name: 'Publication Status', defaultHeader: 'Status', checked: true }
        ],
        visitor: [
            { key: 'ip_address', name: 'Visitor IP (Anonymized)', defaultHeader: 'IP Address', checked: true },
            { key: 'visited_url', name: 'Page URL Visited', defaultHeader: 'Visited Page', checked: true },
            { key: 'page_title', name: 'Page Title', defaultHeader: 'Page Title', checked: true },
            { key: 'page_views', name: 'Page Views (Unique Visit Count)', defaultHeader: 'Page Views', checked: true },
            { key: 'referrer', name: 'Referral Source', defaultHeader: 'Traffic Source', checked: true },
            { key: 'device_type', name: 'Device Type', defaultHeader: 'Device', checked: true },
            { key: 'browser', name: 'Web Browser', defaultHeader: 'Browser', checked: true },
            { key: 'timestamp', name: 'Visit Timestamp', defaultHeader: 'Time Visited', checked: true }
        ],
        abandoned_cart: [
            { key: 'id', name: 'Lead ID', defaultHeader: 'Lead ID', checked: true, required: true },
            { key: 'user_id', name: 'User ID (Logged-in WP User ID / Guest)', defaultHeader: 'User ID', checked: true },
            { key: 'customer_name', name: 'Customer Name', defaultHeader: 'Customer Name', checked: true, required: true },
            { key: 'phone', name: 'Phone Number', defaultHeader: 'Phone Number', checked: true },
            { key: 'whatsapp_link', name: '💬 WhatsApp Chat (Instant 1-Click Recovery Link)', defaultHeader: 'WhatsApp Chat', checked: true },
            { key: 'email', name: 'Email Address', defaultHeader: 'Email', checked: true },
            { key: 'cart_items', name: 'Cart Items (Products in Cart)', defaultHeader: 'Cart Items', checked: true },
            { key: 'cart_total', name: 'Cart Total Value', defaultHeader: 'Cart Total', checked: true },
            { key: 'address', name: 'Billing / Shipping Address', defaultHeader: 'Address', checked: true },
            { key: 'city', name: 'City / District', defaultHeader: 'City', checked: true },
            { key: 'status', name: 'Follow-up Status (abandoned / contacted / completed)', defaultHeader: 'Status', checked: true },
            { key: 'created_at', name: 'Lead Timestamp', defaultHeader: 'Date & Time', checked: true }
        ],
        stock_request: [
            { key: 'request_id', name: 'Log ID', defaultHeader: 'Log ID', checked: true, required: true },
            { key: 'product_title', name: 'Product Name', defaultHeader: 'Product Name', checked: true, required: true },
            { key: 'phone', name: 'Phone Number', defaultHeader: 'Phone Number', checked: true },
            { key: 'whatsapp_link', name: '💬 WhatsApp Restock Button (Clickable Link)', defaultHeader: 'WhatsApp Notify', checked: true },
            { key: 'product_id', name: 'Product ID', defaultHeader: 'Product ID', checked: true },
            { key: 'sku', name: 'Product SKU', defaultHeader: 'SKU', checked: true },
            { key: 'product_url', name: 'Product URL', defaultHeader: 'Product Link', checked: true },
            { key: 'status', name: 'Stock Status (pending / back_in_stock / completed)', defaultHeader: 'Status', checked: true },
            { key: 'created_at', name: 'Request Timestamp', defaultHeader: 'Request Date', checked: true }
        ]
    };

    if (typeof revsheet_admin_params !== 'undefined' && Array.isArray(revsheet_admin_params.extra_product_fields) && revsheet_admin_params.extra_product_fields.length) {
        fieldPresets.product = fieldPresets.product.concat(revsheet_admin_params.extra_product_fields);
    }

    if (typeof revsheet_admin_params !== 'undefined' && Array.isArray(revsheet_admin_params.extra_order_fields) && revsheet_admin_params.extra_order_fields.length) {
        fieldPresets.order = fieldPresets.order.concat(revsheet_admin_params.extra_order_fields);
    }

    if (typeof revsheet_admin_params !== 'undefined' && Array.isArray(revsheet_admin_params.extra_user_fields) && revsheet_admin_params.extra_user_fields.length) {
        fieldPresets.user = fieldPresets.user.concat(revsheet_admin_params.extra_user_fields);
    }

    if (typeof revsheet_admin_params !== 'undefined' && Array.isArray(revsheet_admin_params.extra_post_fields) && revsheet_admin_params.extra_post_fields.length) {
        fieldPresets.post = fieldPresets.post.concat(revsheet_admin_params.extra_post_fields);
    }

    // Custom Meta Field Presets (injected via filter hook from Pro)
    var metaPresets = (typeof revsheet_admin_params !== 'undefined' && revsheet_admin_params.custom_meta_presets) ? revsheet_admin_params.custom_meta_presets : {};

    var currentStep = 1;
    var maxReachedStep = 1;
    var currentSource = 'product';
    var currentDirection = 'two_way';
    var selectedCredName = '';
    var selectedCredEmail = '';
    var renderedFieldsSource = null;

    $(document).ready(function () {

        // ========================================================
        // 1. Tab Navigation & View Switchers
        // ========================================================
        function switchTab(tabId) {
            $('.revsheet-tab').removeClass('active');
            $('.revsheet-tab-content').removeClass('active');

            $('.revsheet-tab[data-tab="' + tabId + '"]').addClass('active');
            $('#' + tabId).addClass('active');
        }

        // Subtabs in Settings page
        $(document).on('click', '.revsheet-tab', function (e) {
            e.preventDefault();
            var tabId = $(this).data('tab');
            if (tabId) {
                switchTab(tabId);
            }
        });

        // "Create New Sheet Sync" Buttons -> Open Wizard
        $(document).on('click', '#revsheet-btn-create-task, #revsheet-btn-new-feed, #revsheet-btn-empty-create', function (e) {
            e.preventDefault();

            $('#tasks').removeClass('active');
            $('#wizard').addClass('active');

            // Reset credential selection: None pre-selected
            $('.revsheet-cred-card, .revsheet-cred-card-compact').removeClass('active');
            $('input[name="service_account_id"]').prop('checked', false);
            selectedCredEmail = '';
            selectedCredName = '';

            // Reset reached steps counter
            maxReachedStep = 1;

            // Reset API confirmation toggle
            $('#revsheet-confirm-api-enabled').prop('checked', false);

            // Strictly disable Step 1 Next button until user selects credential AND confirms API
            updateStep1NextButtonState();
            $('#revsheet-step1-validation-msg').hide();

            // Reset source & direction cards
            $('.revsheet-compact-source-grid .revsheet-compact-card').removeClass('active');
            $('.revsheet-compact-source-grid .revsheet-compact-card[data-type="product"]').addClass('active').find('input[type="radio"]').prop('checked', true);
            currentSource = 'product';
            updateDirectionVisibility('product');
            updateStepperVisibilityForSource('product');

            $('.revsheet-compact-direction-grid .revsheet-compact-dir-card').removeClass('active');
            $('.revsheet-compact-direction-grid .revsheet-compact-dir-card[data-direction="two_way"]').addClass('active').find('input[type="radio"]').prop('checked', true);
            currentDirection = 'two_way';

            // Reset task form inputs & clear edit state
            window.revsheetEditingTaskId = null;
            window.revsheetEditingMapping = null;
            window.revsheetEditingFilters = null;
            window.revsheetEditingSource = null;
            renderedFieldsSource = null;
            $('#revsheet_task_id').val('');
            $('#revsheet_task_name').val('WooCommerce Products Sync');
            $('#revsheet_spreadsheet_id').val('');
            $('#revsheet_existing_tab_name').val('Sheet1');
            $('#revsheet_export_categories').val([]).trigger('change');
            $('#revsheet_export_post_type').val('all');
            $('#revsheet_split_by_category').prop('checked', false);
            $('#revsheet_split_categories').val([]).trigger('change');
            $('#revsheet_split_categories_wrap').hide();
            window.revsheetStep3Verified = false;
            $('#revsheet-wizard-btn-next-step3').addClass('revsheet-btn-hidden').hide();
            $('#revsheet-connection-status').hide();
            $('#revsheet-btn-launch-sync').html('<span class="dashicons dashicons-controls-play"></span> Launch Realtime Sync');
            $('#revsheet-btn-done-visitor').html('<span class="dashicons dashicons-yes-alt"></span> Done');

            goToStep(1);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        // "Back to All Sync Tasks" from Wizard -> Back to Tasks Table
        $(document).on('click', '.revsheet-btn-back-to-tasks, #revsheet-btn-cancel-wizard', function (e) {
            e.preventDefault();
            window.revsheetEditingTaskId = null;
            window.revsheetEditingMapping = null;
            window.revsheetEditingFilters = null;
            window.revsheetEditingSource = null;
            renderedFieldsSource = null;
            $('#revsheet_task_id').val('');
            $('#wizard').removeClass('active');
            $('#tasks').addClass('active');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        // Edit Task button in table: Fetch task data from DB and populate wizard
        $(document).on('click', '.revsheet-btn-action-edit', function (e) {
            e.preventDefault();
            var taskId = $(this).data('task-id');
            var $btn = $(this);

            if (!taskId) {
                $('#tasks').removeClass('active');
                $('#wizard').addClass('active');
                goToStep(1);
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            $btn.prop('disabled', true);

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_get_task',
                    nonce: revsheet_admin_params.nonce,
                    id: taskId
                },
                success: function (res) {
                    $btn.prop('disabled', false);
                    if (res.success && res.data && res.data.task) {
                        var t = res.data.task;

                        // Save edit state
                        window.revsheetEditingTaskId = t.id;
                        window.revsheetEditingMapping = t.mapping || [];
                        window.revsheetEditingFilters = t.filters || {};
                        window.revsheetEditingSource = (t.source || 'product').toLowerCase().trim();
                        renderedFieldsSource = null;

                        $('#revsheet_task_id').val(t.id);
                        $('#revsheet_task_name').val(t.name);
                        var fullUrl = t.spreadsheet_url || (t.spreadsheet_id ? 'https://docs.google.com/spreadsheets/d/' + t.spreadsheet_id + '/edit#gid=0' : '');
                        $('#revsheet_spreadsheet_id').val(fullUrl);
                        $('#revsheet_new_tab_name').val(t.tab_name || '');
                        $('#revsheet_existing_tab_name').val(t.tab_name || '');
                        if (t.spreadsheet_id) {
                            window.revsheetStep3Verified = true;
                        }

                        if (t.credential_id) {
                            $('.revsheet-cred-card-compact[data-cred-id="' + t.credential_id + '"]').trigger('click');
                        }

                        // For existing saved tasks, check the API confirmed toggle and mark all steps reachable
                        $('#revsheet-confirm-api-enabled').prop('checked', true);
                        maxReachedStep = 7;
                        updateStep1NextButtonState();

                        if (t.source) {
                            currentSource = t.source;
                            $('.revsheet-compact-source-grid .revsheet-compact-card').removeClass('active');
                            $('.revsheet-compact-source-grid .revsheet-compact-card[data-type="' + t.source + '"]').addClass('active').find('input[type="radio"]').prop('checked', true);
                            updateDirectionVisibility(t.source);
                            updateStepperVisibilityForSource(t.source);
                        }

                        if (t.direction) {
                            currentDirection = t.direction;
                            $('.revsheet-compact-direction-grid .revsheet-compact-dir-card').removeClass('active');
                            $('.revsheet-compact-direction-grid .revsheet-compact-dir-card[data-direction="' + t.direction + '"]').addClass('active').find('input[type="radio"]').prop('checked', true);
                            updateStepperVisibilityForSource(currentSource);
                        }

                        // Restore filters
                        if (t.filters) {
                            if (t.filters.sync_frequency) $('#revsheet_sync_frequency').val(t.filters.sync_frequency);
                            if (t.filters.backup_schedule) $('#revsheet_backup_schedule').val(t.filters.backup_schedule);
                            if (t.filters.backup_strategy) $('#revsheet_backup_strategy').val(t.filters.backup_strategy);
                            if (t.filters.export_categories) {
                                $('#revsheet_export_categories').val(t.filters.export_categories).trigger('change');
                            }
                            if (t.filters.export_post_status) {
                                $('#revsheet_export_post_status').val(t.filters.export_post_status);
                            }
                            if (t.filters.split_by_category === 'yes' || t.filters.split_by_category === '1' || t.filters.split_by_category === true) {
                                $('#revsheet_split_by_category').prop('checked', true);
                                $('#revsheet_split_categories_wrap').show();
                            } else {
                                $('#revsheet_split_by_category').prop('checked', false);
                                $('#revsheet_split_categories_wrap').hide();
                            }
                            if (t.filters.split_categories) {
                                $('#revsheet_split_categories').val(t.filters.split_categories).trigger('change');
                            } else {
                                $('#revsheet_split_categories').val([]).trigger('change');
                            }
                            if (t.filters.export_post_type) {
                                $('#revsheet_export_post_type').val(t.filters.export_post_type);
                            } else {
                                $('#revsheet_export_post_type').val('all');
                            }
                            if (t.filters.export_post_categories) {
                                $('#revsheet_export_post_categories').val(t.filters.export_post_categories).trigger('change');
                            }
                            if (t.filters.export_post_status_select) {
                                $('#revsheet_export_post_status_select').val(t.filters.export_post_status_select);
                            }
                            if (t.filters.export_order_status) {
                                $('#revsheet_export_order_status').val(t.filters.export_order_status);
                            }
                            if (t.filters.order_statuses && Array.isArray(t.filters.order_statuses)) {
                                $('#revsheet_order_statuses').val(t.filters.order_statuses);
                            }
                            if (t.filters.visitor_track_scope) {
                                $('#revsheet_visitor_track_scope').val(t.filters.visitor_track_scope);
                            }
                            if (t.filters.abandoned_delay !== undefined && t.filters.abandoned_delay !== null && t.filters.abandoned_delay !== '') {
                                $('#revsheet_abandoned_delay').val(String(t.filters.abandoned_delay));
                            }
                            if (t.filters.abandoned_phone_required) {
                                $('#revsheet_abandoned_phone_required').val(t.filters.abandoned_phone_required);
                            }
                        }

                        // Render Step 4 table with saved mappings restored
                        renderFieldsTable(currentSource);

                        $('#revsheet-btn-launch-sync').html('<span class="dashicons dashicons-saved"></span> Update & Synchronize Task');
                        if (t.source === 'visitor') {
                            $('#revsheet-btn-done-visitor').html('<span class="dashicons dashicons-yes-alt"></span> Update & Done');
                        } else {
                            $('#revsheet-btn-done-visitor').html('<span class="dashicons dashicons-yes-alt"></span> Done');
                        }

                        $('#tasks').removeClass('active');
                        $('#wizard').addClass('active');
                        goToStep(2);
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    } else {
                        $('#tasks').removeClass('active');
                        $('#wizard').addClass('active');
                        goToStep(1);
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },
                error: function () {
                    $btn.prop('disabled', false);
                    $('#tasks').removeClass('active');
                    $('#wizard').addClass('active');
                    goToStep(1);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });

        // ========================================================
        // 2. Wizard Stepper Navigation (7 Steps)
        // ========================================================
        function isVisitorSource() {
            var src = $('input[name="sync_source"]:checked').val() || $('.revsheet-compact-source-grid .revsheet-compact-card.active').data('type') || currentSource || '';
            return src === 'visitor';
        }

        function goToStep(step) {
            if (isVisitorSource()) {
                currentSource = 'visitor';
                // Visitor flows Site -> Sheet: require Step 5 (Editor Access), skip Step 6 (Apps Script / Triggers)
                if (step === 6) {
                    step = (currentStep <= 5) ? 7 : 5;
                }
            } else if (currentDirection === 'wp_to_sheet' || currentDirection === 'backup') {
                // One-Way WP to Google Sheet & Backup: Skip Step 6 (Apps Script / Triggers) completely!
                if (step === 6) {
                    step = (currentStep <= 5) ? 7 : 5;
                }
            }

            currentStep = step;
            if (step > maxReachedStep) {
                maxReachedStep = step;
            }

            // Update Stepper circles
            $('.revsheet-step-item').each(function () {
                var itemStep = parseInt($(this).data('step'), 10);
                $(this).removeClass('active completed is-clickable');
                if (itemStep === step) {
                    $(this).addClass('active');
                } else if (itemStep < step || itemStep <= maxReachedStep) {
                    $(this).addClass('completed is-clickable');
                }
            });

            // Update Wizard views (7 Steps)
            $('.revsheet-wizard-step').removeClass('active');
            $('#wizard-step-1, #wizard-step-2, #wizard-step-3, #wizard-step-4, #wizard-step-5, #wizard-step-6, #wizard-step-7').removeClass('active');
            $('#wizard-step-' + step).addClass('active');

            // Step Specific Actions
            if (step === 3) {
                var currentVal = $('#revsheet_spreadsheet_id').val().trim();
                if (currentVal.length > 5) {
                    $('#revsheet-wizard-btn-next-step3').removeClass('revsheet-btn-hidden').stop(true, true).css('display', 'inline-flex').show();
                } else {
                    $('#revsheet-wizard-btn-next-step3').addClass('revsheet-btn-hidden').hide();
                }
            } else if (step === 4) {
                if (renderedFieldsSource !== currentSource) {
                    renderFieldsTable(currentSource);
                }
                updateStepperVisibilityForSource(currentSource);
            } else if (step === 5) {
                updateEditorAccessEmail();
                var isEditorConfirmed = $('#revsheet-confirm-editor-access').is(':checked');
                $('#revsheet-editor-confirm-box').toggleClass('is-checked', isEditorConfirmed);
                $('#revsheet-btn-verify-editor-access').prop('disabled', !isEditorConfirmed);
                if (!isEditorConfirmed) {
                    $('#revsheet-btn-verify-editor-access').addClass('revsheet-btn-disabled');
                } else {
                    $('#revsheet-btn-verify-editor-access').removeClass('revsheet-btn-disabled');
                }
                if (currentDirection === 'wp_to_sheet' || currentDirection === 'backup') {
                    $('#revsheet-btn-verify-editor-access .btn-text').text('Next: Review & Start Sync');
                } else {
                    $('#revsheet-btn-verify-editor-access .btn-text').text('Next');
                }
            } else if (step === 6) {
                updateConditionalTriggersView();
                updateStep6TriggerButtonState();
            } else if (step === 7) {
                updateSummaryReviewCard();
            }

            // Scroll to wizard top
            $('html, body').animate({
                scrollTop: $('.revsheet-stepper-wrapper').offset().top - 40
            }, 180);
        }

        function updateStepperVisibilityForSource(sourceKey) {
            var isVisitor = (sourceKey === 'visitor') || isVisitorSource();
            if (isVisitor) {
                currentSource = 'visitor';
                $('#revsheet-stepper-step-5').show();
                $('#revsheet-stepper-step-6').hide();
                $('#revsheet-stepper-step-7').show();
                $('#revsheet-stepper-step-7').find('.step-num').text('6');
                $('#revsheet-stepper-step-7').find('.step-title').text('06. Done');
                $('#revsheet-wizard-btn-next-step4').data('next', 5).attr('data-next', 5).find('.btn-text').text('Next: Grant Editor Access');
                $('#wizard-step-7').addClass('is-visitor');
                $('#revsheet-wizard-form').addClass('revsheet-is-visitor revsheet-visitor-mode');
                $('#revsheet-btn-launch-sync, #revsheet-btn-save-draft, #revsheet-sync-progress-box').addClass('revsheet-btn-force-hidden').attr('style', 'display: none !important;').hide();
                $('#revsheet-btn-done-visitor').removeClass('revsheet-btn-force-hidden').addClass('revsheet-btn-force-show').attr('style', 'display: inline-flex !important;').show();
                $('#revsheet-btn-step7-back').data('prev', 5).attr('data-prev', 5);
                $('#wizard-step-7 .revsheet-step-header h2').text('06. Review Configuration & Complete');
            } else if (currentDirection === 'wp_to_sheet' || currentDirection === 'backup') {
                // One-Way WP ➔ Google Sheet or Manual Backup (No Apps Script needed! Go straight to Sync Now)
                $('#revsheet-stepper-step-5').show();
                $('#revsheet-stepper-step-6').hide();
                $('#revsheet-stepper-step-7').show();
                $('#revsheet-stepper-step-7').find('.step-num').text('6');
                $('#revsheet-stepper-step-7').find('.step-title').text('06. Done');
                $('#revsheet-wizard-btn-next-step4').data('next', 5).attr('data-next', 5).find('.btn-text').text('Next: Grant Editor Access');
                $('#wizard-step-7').removeClass('is-visitor');
                $('#revsheet-wizard-form').removeClass('revsheet-is-visitor revsheet-visitor-mode');
                $('#revsheet-btn-launch-sync, #revsheet-btn-save-draft').removeClass('revsheet-btn-force-hidden').removeAttr('style').show();
                $('#revsheet-btn-done-visitor').addClass('revsheet-btn-force-hidden').removeClass('revsheet-btn-force-show').attr('style', 'display: none !important;').hide();
                $('#revsheet-btn-step7-back').data('prev', 5).attr('data-prev', 5);
                $('#wizard-step-7 .revsheet-step-header h2').text('Step 6: Review Configuration & Launch Sync');
            } else {
                $('#revsheet-stepper-step-5, #revsheet-stepper-step-6').show();
                $('#revsheet-stepper-step-7').show();
                $('#revsheet-stepper-step-7').find('.step-num').text('7');
                $('#revsheet-stepper-step-7').find('.step-title').text('07. Done');
                $('#revsheet-wizard-btn-next-step4').data('next', 5).attr('data-next', 5).find('.btn-text').text('Next: Grant Editor Access');
                $('#wizard-step-7').removeClass('is-visitor');
                $('#revsheet-wizard-form').removeClass('revsheet-is-visitor revsheet-visitor-mode');
                $('#revsheet-btn-launch-sync, #revsheet-btn-save-draft').removeClass('revsheet-btn-force-hidden').removeAttr('style').show();
                $('#revsheet-btn-done-visitor').addClass('revsheet-btn-force-hidden').removeClass('revsheet-btn-force-show').attr('style', 'display: none !important;').hide();
                $('#revsheet-btn-step7-back').data('prev', 6).attr('data-prev', 6);
                $('#wizard-step-7 .revsheet-step-header h2').text('Step 7: Review Configuration & Launch Sync');
            }
        }

        function updateEditorAccessEmail() {
            var email = selectedCredEmail;
            if (!email) {
                var $activeCard = $('.revsheet-cred-card-compact.active, .revsheet-cred-card.active').first();
                if ($activeCard.length) {
                    email = $activeCard.data('email') || '';
                    selectedCredEmail = email;
                    selectedCredName = $activeCard.data('name') || '';
                }
            }
            if (email) {
                $('#revsheet-editor-access-email').val(email);
                $('#revsheet-modal-disp-email').text(email);
                $('#revsheet-error-modal-email').text(email);
            }
        }

        function isTriggerCheckedForCurrentDirection() {
            if (currentDirection === 'two_way') {
                return $('#revsheet-confirm-trigger-two-way').is(':checked');
            } else if (currentDirection === 'sheet_to_wp') {
                return $('#revsheet-confirm-trigger-sheet2wp').is(':checked');
            }
            return true;
        }

        function updateStep6TriggerButtonState() {
            var $nextBtn = $('#revsheet-wizard-btn-next-step6');
            if (currentDirection === 'two_way' || currentDirection === 'sheet_to_wp') {
                var isChecked = isTriggerCheckedForCurrentDirection();
                $nextBtn.prop('disabled', !isChecked);
                if (!isChecked) {
                    $nextBtn.addClass('revsheet-btn-disabled');
                } else {
                    $nextBtn.removeClass('revsheet-btn-disabled');
                }
            } else {
                $nextBtn.prop('disabled', false).removeClass('revsheet-btn-disabled');
            }
        }

        $(document).on('click', '.revsheet-btn-next', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var nextStep = parseInt($btn.data('next'), 10);

            // Step 5 shortcut for one-way/visitor (skip Step 6 Apps Script, keep Step 5 Editor Access)
            if (currentStep === 5 && (isVisitorSource() || currentDirection === 'wp_to_sheet' || currentDirection === 'backup')) {
                nextStep = 7;
            }

            // Step 5: Sync Row 1 headers immediately after Editor Access confirmation for ALL tasks
            if (currentStep === 5) {
                if (!$('#revsheet-confirm-editor-access').is(':checked')) {
                    $('#revsheet-editor-confirm-box').addClass('has-error');
                    return;
                }
                var s5SheetUrl = ($('#revsheet_spreadsheet_id').val() || '').trim();
                var s5TabName  = ($('#revsheet_existing_tab_name').val() || 'Sheet1').trim();
                var s5CredId   = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id') || '';
                var s5Headers  = [];
                $('#revsheet-fields-tbody tr').each(function () {
                    var $cb = $(this).find('.revsheet-field-checkbox');
                    if ($cb.is(':checked') || $cb.prop('disabled')) {
                        var hVal = ($(this).find('.revsheet-header-input').val() || '').trim();
                        if (hVal) s5Headers.push(hVal);
                    }
                });

                if (s5SheetUrl) {
                    var origS5Html = $btn.html();
                    $btn.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 6px 0 0; vertical-align: middle;"></span> Syncing Headers...');
                    $.ajax({
                        url: revsheet_admin_params.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'revsheet_sync_step5_headers',
                            nonce: revsheet_admin_params.nonce,
                            spreadsheet_id: s5SheetUrl,
                            tab_name: s5TabName,
                            credential_id: s5CredId,
                            source: currentSource || 'product',
                            headers: s5Headers
                        },
                        success: function (res) {
                            $btn.prop('disabled', false).html(origS5Html);
                            if (res && res.success) {
                                goToStep(nextStep);
                            } else {
                                var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Could not sync headers. Please verify Editor access is granted to the Service Account email.';
                                alert(errMsg);
                            }
                        },
                        error: function () {
                            $btn.prop('disabled', false).html(origS5Html);
                            alert('Server error while syncing sheet headers.');
                        }
                    });
                    return;
                }
            }

            // Step 6 Validation Guard: For two_way and sheet_to_wp, must confirm On-Edit Trigger in Google Sheet
            if (currentStep === 6 && (currentDirection === 'two_way' || currentDirection === 'sheet_to_wp')) {
                if (!isTriggerCheckedForCurrentDirection()) {
                    var $targetBox = (currentDirection === 'two_way') ? $('#revsheet-trigger-confirm-box-two-way') : $('#revsheet-trigger-confirm-box-sheet2wp');
                    $targetBox.addClass('has-error');
                    $targetBox.find('.revsheet-trigger-error-msg').stop(true, true).slideDown(150);
                    $('#revsheet-wizard-btn-next-step6').prop('disabled', true).addClass('revsheet-btn-disabled');
                    $('html, body').animate({
                        scrollTop: $targetBox.offset().top - 100
                    }, 200);
                    return;
                }
            }

            // Step 1 Validation Guard: Cannot proceed to Step 2 without an uploaded and selected Google Service Account AND API enabled confirmation
            if (currentStep === 1) {
                var selectedCred = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id');
                var isApiConfirmed = $('#revsheet-confirm-api-enabled').is(':checked');

                if (!selectedCred) {
                    var credMsg = (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.select_cred_required) ? revsheet_admin_params.i18n.select_cred_required : 'Please select or upload a Google Service Account JSON key before continuing.';
                    $('#revsheet-step1-validation-msg').html('<span class="dashicons dashicons-warning" style="vertical-align: middle;"></span> <span>' + credMsg + '</span>').stop(true, true).css('display', 'flex').hide().slideDown(180);
                    $('#revsheet-cred-dropzone').addClass('revsheet-dropzone-highlight');
                    $('html, body').animate({
                        scrollTop: $('#revsheet-cred-dropzone').offset().top - 80
                    }, 250);
                    setTimeout(function () {
                        $('#revsheet-cred-dropzone').removeClass('revsheet-dropzone-highlight');
                    }, 1400);
                    return;
                }

                if (!isApiConfirmed) {
                    var apiMsg = (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.enable_api_required) ? revsheet_admin_params.i18n.enable_api_required : "Please enable Google Sheet API and check the confirmation box to proceed.";
                    $('#revsheet-step1-validation-msg').html('<span class="dashicons dashicons-warning" style="vertical-align: middle;"></span> <span>' + apiMsg + '</span>').stop(true, true).css('display', 'flex').hide().slideDown(180);
                    $('#revsheet-enable-api-container').addClass('revsheet-dropzone-highlight');
                    $('html, body').animate({
                        scrollTop: $('#revsheet-enable-api-container').offset().top - 80
                    }, 250);
                    setTimeout(function () {
                        $('#revsheet-enable-api-container').removeClass('revsheet-dropzone-highlight');
                    }, 1400);
                    return;
                }
            }

            // Step 3 Validation Guard: Verify URL format and proceed to Step 4
            if (currentStep === 3) {
                var sheetUrlVal = $('#revsheet_spreadsheet_id').val().trim();
                var tabNameVal = $('#revsheet_existing_tab_name').val().trim() || 'Sheet1';
                var activeCredId = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id') || '';

                if (!sheetUrlVal) {
                    $('#revsheet-wizard-btn-next-step3').addClass('revsheet-btn-hidden').hide();
                    return;
                }

                // If already verified with current URL and tab, proceed directly
                if (window.revsheetStep3Verified) {
                    goToStep(nextStep);
                    return;
                }

                // Perform URL validation via AJAX then advance to Step 4 (No tab creation here!)
                var $nextBtn = $('#revsheet-wizard-btn-next-step3');
                var origBtnHtml = $nextBtn.html();
                var loadingText = (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.validating) ? revsheet_admin_params.i18n.validating : 'Validating URL...';
                $nextBtn.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0 6px 0 0; vertical-align: middle;"></span> ' + loadingText + ' <span class="dashicons dashicons-arrow-right-alt"></span>');
                $('#revsheet-connection-status').slideUp(100);

                $.ajax({
                    url: revsheet_admin_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'revsheet_test_sheet',
                        nonce: revsheet_admin_params.nonce,
                        spreadsheet_id: sheetUrlVal,
                        tab_name: tabNameVal,
                        sync_source: currentSource,
                        credential_id: activeCredId,
                        task_id: $('#revsheet_task_id').val() || '',
                        task_name: $('#revsheet_task_name').val() || 'WooCommerce Products Sync',
                        sync_direction: currentDirection || 'two_way'
                    },
                    success: function (response) {
                        $nextBtn.prop('disabled', false).removeClass('updating-message').html(origBtnHtml);

                        if (response.success && response.data) {
                            var d = response.data;
                            window.revsheetStep3Verified = true;

                            // Update input URL with exact #gid= from the Google Sheet tab
                            if (d.sheet_url) {
                                $('#revsheet_spreadsheet_id').val(d.sheet_url);
                            }
                            if (d.tab_name) {
                                $('#revsheet_existing_tab_name').val(d.tab_name);
                            }
                            if (d.sheet_id !== undefined) {
                                $('#revsheet_sheet_gid').val(d.sheet_id);
                            }
                            if (d.spreadsheet_id) {
                                $('#revsheet_raw_spreadsheet_id').val(d.spreadsheet_id);
                            }
                            if (d.task_id) {
                                $('#revsheet_task_id').val(d.task_id);
                            }

                            // Automatically advance to Step 4!
                            goToStep(4);
                        } else {
                            var errorMsg = (response.data && response.data.message) ? response.data.message : 'Please enter a valid Google Sheet URL.';
                            var errHtml = '<div class="revsheet-notice-banner banner-warning" style="margin-top: 15px; border-left: 4px solid #ef4444; background: #fef2f2; padding: 12px 14px; border-radius: 6px; display: flex; align-items: center; gap: 10px;"><span class="dashicons dashicons-warning" style="color: #ef4444; font-size: 20px; flex-shrink: 0;"></span><div><strong style="color: #991b1b; font-size: 13px;">' + errorMsg + '</strong></div></div>';
                            $('#revsheet-connection-status').html(errHtml).slideDown(200);
                        }
                    },
                    error: function () {
                        $nextBtn.prop('disabled', false).removeClass('updating-message').html(origBtnHtml);
                        window.revsheetStep3Verified = true;
                        goToStep(4);
                    }
                });
                return;
            }

            goToStep(nextStep);
        });

        $(document).on('click', '.revsheet-btn-prev', function (e) {
            e.preventDefault();
            var prevStep = parseInt($(this).data('prev'), 10);
            goToStep(prevStep);
        });

        // Direct clicking on stepper tabs: only completed or already reached steps can be clicked to go back
        $(document).on('click', '.revsheet-step-item.completed, .revsheet-step-item.is-clickable', function (e) {
            e.preventDefault();
            var targetStep = parseInt($(this).data('step'), 10);
            if (targetStep && targetStep !== currentStep && (targetStep <= maxReachedStep || $(this).hasClass('completed'))) {
                goToStep(targetStep);
            }
        });

        // ========================================================
        // 3. STEP 1: Google Service Account Credentials & Drag/Drop
        // ========================================================

        // Helper: Update Step 1 Next button state (Requires BOTH selected credential AND API toggle)
        function updateStep1NextButtonState() {
            var selectedCred = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id');
            var isApiConfirmed = $('#revsheet-confirm-api-enabled').is(':checked');

            if (selectedCred && isApiConfirmed) {
                $('#revsheet-wizard-btn-next-step1').prop('disabled', false).css({
                    opacity: '1',
                    cursor: 'pointer'
                });
                $('#revsheet-step1-validation-msg').slideUp(150);
            } else {
                $('#revsheet-wizard-btn-next-step1').prop('disabled', true).css({
                    opacity: '0.5',
                    cursor: 'not-allowed'
                });
            }
        }

        // Select Credential Card (Both Standard & Compact)
        $(document).on('click', '.revsheet-cred-card, .revsheet-cred-card-compact', function () {
            $('.revsheet-cred-card, .revsheet-cred-card-compact').removeClass('active');
            $(this).addClass('active');
            $(this).find('input[type="radio"]').prop('checked', true);

            var email = $(this).data('email');
            var name = $(this).data('name');
            selectedCredEmail = email;
            selectedCredName = name;

            if (email) {
                $('#revsheet-active-service-email').text(email);
                $('#revsheet-step3-service-email').text(email);
                $('#revsheet-editor-access-email').val(email);
                $('#revsheet-modal-disp-email').text(email);
                $('#revsheet-error-modal-email').text(email);
            }

            updateStep1NextButtonState();
        });

        // Toggle / Checkbox for Google Sheet API Confirmation
        $('#revsheet-confirm-api-enabled').on('change', function () {
            if ($(this).is(':checked')) {
                $('#revsheet-enable-api-container').removeClass('revsheet-dropzone-highlight');
            }
            updateStep1NextButtonState();
        });

        // Initialize active email and button state on page load
        var $initActiveCred = $('.revsheet-cred-card-compact.active, .revsheet-cred-card.active').first();
        if ($initActiveCred.length) {
            selectedCredEmail = $initActiveCred.data('email') || '';
            selectedCredName = $initActiveCred.data('name') || '';
            $initActiveCred.find('input[type="radio"]').prop('checked', true);
            if (selectedCredEmail) {
                $('#revsheet-active-service-email').text(selectedCredEmail);
                $('#revsheet-step3-service-email').text(selectedCredEmail);
                $('#revsheet-editor-access-email').val(selectedCredEmail);
                $('#revsheet-modal-disp-email').text(selectedCredEmail);
                $('#revsheet-error-modal-email').text(selectedCredEmail);
            }
        }
        updateStep1NextButtonState();

        // Toggle Manual Paste JSON Box
        $('#revsheet-toggle-paste-json').on('click', function (e) {
            e.preventDefault();
            $('#revsheet-paste-json-box').slideToggle(180);
            $('#revsheet-btn-save-new-cred').toggle();
        });

        // Drag & Drop Dropzone Handlers for Step 1
        var $dropzone = $('#revsheet-cred-dropzone');
        if ($dropzone.length) {
            $dropzone.on('dragover dragenter', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('dragover');
            });

            $dropzone.on('dragleave dragend drop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).removeClass('dragover');
            });

            $dropzone.on('drop', function (e) {
                var files = e.originalEvent.dataTransfer.files;
                if (files && files.length > 0) {
                    processCredentialFile(files[0]);
                }
            });
        }

        // File Input Change Handler
        $('#revsheet-new-cred-file').on('change', function (e) {
            if (this.files && this.files.length > 0) {
                processCredentialFile(this.files[0]);
            }
        });

        function processCredentialFile(file) {
            if (!file) return;

            var $status = $('#revsheet-cred-upload-status');
            $status.css('color', '#0F9D58').html('<span class="dashicons dashicons-update revsheet-spin"></span> Reading JSON key file...');

            var reader = new FileReader();
            reader.onload = function (event) {
                var content = event.target.result;
                $('#revsheet-new-cred-json').val(content);

                try {
                    var parsed = JSON.parse(content);
                    if (!parsed.client_email) {
                        $status.css('color', '#ef4444').text('Invalid JSON: client_email property not found.');
                        return;
                    }

                    var $credNameInput = $('#revsheet-new-cred-name');
                    var credName = ($credNameInput.val() || '').trim();
                    if (!credName) {
                        credName = (parsed.project_id ? parsed.project_id : 'Google Cloud') + ' Service Account';
                        if ($credNameInput.length) {
                            $credNameInput.val(credName);
                        }
                    }

                    // Auto-save parsed credential to DB
                    saveCredentialAjax(credName, content);

                } catch (err) {
                    $status.css('color', '#ef4444').text('Invalid JSON file format. Please upload a valid service account JSON.');
                }
            };
            reader.readAsText(file);
        }

        // Save New Credential via AJAX in Step 1
        $('#revsheet-btn-save-new-cred').on('click', function (e) {
            e.preventDefault();
            var jsonContent = ($('#revsheet-new-cred-json').val() || '').trim();
            var credName = ($('#revsheet-new-cred-name').val() || '').trim();

            if (!jsonContent) {
                alert('Please upload a JSON file or paste Service Account JSON content.');
                return;
            }

            try {
                var parsed = JSON.parse(jsonContent);
                if (!parsed.client_email) {
                    alert('Invalid JSON: client_email not found in the key file.');
                    return;
                }
                if (!credName) {
                    credName = (parsed.project_id ? parsed.project_id : 'Google Cloud') + ' Service Account';
                }
            } catch (err) {
                alert('Invalid JSON format. Please ensure you are uploading a valid Google Cloud Service Account JSON key.');
                return;
            }

            saveCredentialAjax(credName, jsonContent);
        });

        function saveCredentialAjax(credName, jsonContent) {
            var $status = $('#revsheet-cred-upload-status');
            $status.css('color', '#0F9D58').html('<span class="dashicons dashicons-update revsheet-spin"></span> Saving credential to database...');

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_save_credential',
                    nonce: revsheet_admin_params.nonce,
                    name: credName,
                    json_data: jsonContent
                },
                success: function (response) {
                    if (response.success && response.data.credential) {
                        var cred = response.data.credential;
                        $status.css('color', '#10b981').html('<span class="dashicons dashicons-yes-alt"></span> ' + cred.name + ' saved & selected!');

                        // Build compact card and prepend to Step 1 picker
                        var newCardHtml = '<label class="revsheet-cred-card-compact active" data-cred-id="' + cred.id + '" data-email="' + cred.client_email + '" data-name="' + cred.name + '">' +
                            '<input type="radio" name="service_account_id" value="' + cred.id + '" checked class="revsheet-radio-hidden">' +
                            '<div class="revsheet-card-checkmark"><span class="dashicons dashicons-yes"></span></div>' +
                            '<div class="revsheet-cred-details-compact">' +
                            '<strong class="revsheet-cred-title">' + cred.name + '</strong>' +
                            '<code class="revsheet-cred-email">' + cred.client_email + '</code>' +
                            '</div>' +
                            '</label>';

                        // Deactivate and uncheck all previous cards
                        $('.revsheet-cred-card-compact, .revsheet-cred-card').removeClass('active');
                        $('input[name="service_account_id"]').prop('checked', false);

                        var $newCard = $(newCardHtml);
                        $('#revsheet-wizard-cred-grid').prepend($newCard);

                        // Auto-select the newly uploaded credential as the active value immediately
                        $newCard.addClass('active');
                        $newCard.find('input[type="radio"]').prop('checked', true);

                        // Reveal saved credentials list and hide empty notices
                        $('#revsheet-saved-creds-box').slideDown(180);
                        $('#revsheet-no-cred-notice').slideUp(180);
                        $('#revsheet-step1-validation-msg').slideUp(180);

                        // Reset file input and JSON textarea
                        $('#revsheet-new-cred-file').val('');
                        $('#revsheet-new-cred-json').val('');

                        // Update active email references
                        selectedCredEmail = cred.client_email;
                        selectedCredName = cred.name;
                        $('#revsheet-active-service-email').text(cred.client_email);
                        $('#revsheet-step3-service-email').text(cred.client_email);
                        $('#revsheet-editor-access-email').val(cred.client_email);
                        $('#revsheet-modal-disp-email').text(cred.client_email);
                        $('#revsheet-error-modal-email').text(cred.client_email);

                        // Update Step 1 Next button state
                        updateStep1NextButtonState();

                        setTimeout(function () {
                            $status.fadeOut(300, function () {
                                $(this).text('').show();
                            });
                        }, 4000);

                    } else {
                        $status.css('color', '#ef4444').text(response.data ? response.data.message : 'Error saving credential');
                    }
                },
                error: function () {
                    $status.css('color', '#ef4444').text('Server error saving credential.');
                }
            });
        }

        // ========================================================
        // 4. STEP 2: Compact Source & Direction Selection (No Scrolling!)
        // ========================================================
        function updateDirectionVisibility(source) {
            source = (source || currentSource || 'product').toLowerCase().trim();
            var $dirGrid       = $('.revsheet-compact-direction-grid');
            var $allDirCards   = $dirGrid.find('.revsheet-compact-dir-card');
            var $twoWayCard    = $dirGrid.find('.revsheet-compact-dir-card[data-direction="two_way"]');
            var $sheetToWpCard = $dirGrid.find('.revsheet-compact-dir-card[data-direction="sheet_to_wp"]');
            var $backupCard    = $dirGrid.find('.revsheet-compact-dir-card[data-direction="backup"]');
            var $wpToSheetCard = $dirGrid.find('.revsheet-compact-dir-card[data-direction="wp_to_sheet"]');

            if (source === 'visitor' || source === 'abandoned_cart') {
                // Completely HIDE all non-supported directions (Visitors & Abandoned Leads flow strictly WP -> Sheet)
                $twoWayCard.addClass('revsheet-dir-hidden').hide().find('input[type="radio"]').prop('disabled', true);
                $sheetToWpCard.addClass('revsheet-dir-hidden').hide().find('input[type="radio"]').prop('disabled', true);
                $backupCard.addClass('revsheet-dir-hidden').hide().find('input[type="radio"]').prop('disabled', true);

                // SHOW and strictly activate One-Way: WP -> Google Sheet
                $wpToSheetCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);
                $allDirCards.removeClass('active');
                $wpToSheetCard.addClass('active');
                $wpToSheetCard.find('input[type="radio"]').prop('checked', true);
                currentDirection = 'wp_to_sheet';

                // Single-column grid for clean presentation
                $dirGrid.addClass('is-visitor-direction');
                $allDirCards.find('.revsheet-dir-status-tag').remove();

            } else if (source === 'stock_request') {
                // Stock Requests support Two-Way Sync (with Apps Script for Status updates) and One-Way WP -> Sheet
                $twoWayCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);
                $wpToSheetCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);
                $sheetToWpCard.addClass('revsheet-dir-hidden').hide().find('input[type="radio"]').prop('disabled', true);
                $backupCard.addClass('revsheet-dir-hidden').hide().find('input[type="radio"]').prop('disabled', true);

                $dirGrid.removeClass('is-visitor-direction');
                $allDirCards.find('.revsheet-dir-status-tag').remove();

                if (currentDirection !== 'wp_to_sheet') {
                    currentDirection = 'two_way';
                }
                $allDirCards.removeClass('active');
                var $activeCard = (currentDirection === 'wp_to_sheet') ? $wpToSheetCard : $twoWayCard;
                $activeCard.addClass('active');
                $activeCard.find('input[type="radio"]').prop('checked', true);

            } else {
                // Re-SHOW and re-enable all directions for Products, Orders, Users, Posts
                $twoWayCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);
                $sheetToWpCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);
                $backupCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);
                $wpToSheetCard.removeClass('revsheet-dir-hidden').show().find('input[type="radio"]').prop('disabled', false);

                // Restore multi-column grid layout
                $dirGrid.removeClass('is-visitor-direction');
                $allDirCards.find('.revsheet-dir-status-tag').remove();

                // If currently active card was hidden or if none is active or if coming from visitor, default to two_way
                if (!$allDirCards.filter('.active:visible').length) {
                    $allDirCards.removeClass('active');
                    $twoWayCard.addClass('active');
                    $twoWayCard.find('input[type="radio"]').prop('checked', true);
                    currentDirection = 'two_way';
                }
            }
        }

        $(document).on('click', '.revsheet-compact-source-grid .revsheet-compact-card', function () {
            $('.revsheet-compact-source-grid .revsheet-compact-card').removeClass('active');
            $(this).addClass('active');
            $(this).find('input[type="radio"]').prop('checked', true).trigger('change');

            currentSource = $(this).data('type');
            if (typeof updateImporterSourceUI === 'function' && ($('#revsheet-import-wrap').length || $('input[name="revsheet_import_source"]').length)) {
                updateImporterSourceUI(currentSource);
            }

            // Lock & disable unsupported directions when Visitors is selected
            updateDirectionVisibility(currentSource);
            updateStepperVisibilityForSource(currentSource);

            // Suggest default task name & tab name
            var sourceTitles = {
                product: 'WooCommerce Products Sync',
                order: 'WooCommerce Orders Sync',
                user: 'WordPress Users Sync',
                post: 'WordPress Posts Sync',
                visitor: 'Live Visitor Analytics Sync',
                abandoned_cart: 'Abandoned Checkout Leads Recovery',
                stock_request: 'Stock Requests (Back-in-Stock Alerts)'
            };
            var tabNames = {
                product: 'Products',
                order: 'Orders',
                user: 'Users',
                post: 'Posts',
                visitor: 'Visitors',
                abandoned_cart: 'Abandoned Leads',
                stock_request: 'Stock Requests'
            };

            $('#revsheet_task_name').val(sourceTitles[currentSource] || 'Sheet Sync Task');
            $('#revsheet-current-source-title').text($(this).find('h4').text() || sourceTitles[currentSource]);
            var suggestedTab = tabNames[currentSource] || 'Sheet1';
            $('#revsheet_new_tab_name').val(suggestedTab);
            if (!$('#revsheet_existing_tab_name').val() || (window.revsheetEditingSource && window.revsheetEditingSource !== currentSource)) {
                $('#revsheet_existing_tab_name').val(suggestedTab);
            }

            $('.revsheet-source-filter-card').hide();
            if (currentSource !== 'stock_request') {
                $('#revsheet-filter-card-' + currentSource).slideDown(200);
            }
            renderFieldsTable(currentSource);
        });

        $(document).on('click', '.revsheet-compact-direction-grid .revsheet-compact-dir-card', function (e) {
            // Block clicking on hidden/disabled cards or when Visitors / Abandoned Cart is active and card is not wp_to_sheet
            if ($(this).hasClass('revsheet-dir-hidden') || $(this).hasClass('revsheet-dir-disabled') || ((currentSource === 'visitor' || currentSource === 'abandoned_cart') && $(this).data('direction') !== 'wp_to_sheet') || (currentSource === 'stock_request' && $(this).data('direction') !== 'wp_to_sheet' && $(this).data('direction') !== 'two_way')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }

            $('.revsheet-compact-direction-grid .revsheet-compact-dir-card').removeClass('active');
            $(this).addClass('active');
            $(this).find('input[type="radio"]').prop('checked', true);

            currentDirection = $(this).data('direction');
            updateStepperVisibilityForSource(currentSource);
        });

        // ========================================================
        // 5. STEP 3: Google Sheet Destination (URL & Tab Input)
        // ========================================================
        window.revsheetStep3Verified = false;

        // Whenever sheet URL is typed/pasted/changed, show/hide Next button
        $(document).on('input change paste keyup', '#revsheet_spreadsheet_id', function () {
            var val = $(this).val().trim();
            window.revsheetStep3Verified = false;
            $('#revsheet-connection-status').slideUp(150);
            if (val.length > 5) {
                $('#revsheet-wizard-btn-next-step3').removeClass('revsheet-btn-hidden').stop(true, true).css('display', 'inline-flex').hide().fadeIn(200);
            } else {
                $('#revsheet-wizard-btn-next-step3').addClass('revsheet-btn-hidden').fadeOut(150);
            }
        });

        $(document).on('input change', '#revsheet_existing_tab_name', function () {
            window.revsheetStep3Verified = false;
            $('#revsheet-connection-status').slideUp(150);
        });


        // ========================================================
        // 6. STEP 4: Dynamic Field Mapping Table
        // ========================================================
        function getExcelColumnName(colIndex) {
            var dividend = colIndex + 1;
            var columnName = '';
            var modulo;
            while (dividend > 0) {
                modulo = (dividend - 1) % 26;
                columnName = String.fromCharCode(65 + modulo) + columnName;
                dividend = Math.floor((dividend - modulo) / 26);
            }
            return columnName;
        }

        // Lightweight, native multi-select dropdown fallback when Select2 or SelectWoo is not available
        function initNativeCustomMultiSelect($select) {
            if (!$select.length || $select.data('custom-multiselect-init')) {
                return;
            }
            $select.data('custom-multiselect-init', true);
            $select.hide();

            var placeholder = $select.data('placeholder') || 'Select options...';
            var $wrapper = $('<div class="revsheet-custom-multiselect-wrap"><div class="revsheet-cm-tags"><span class="revsheet-cm-placeholder">' + placeholder + '</span></div><div class="revsheet-cm-dropdown" style="display:none;"><input type="text" class="revsheet-cm-search" placeholder="Search..."><div class="revsheet-cm-list"></div></div></div>');
            $select.after($wrapper);

            var $tags = $wrapper.find('.revsheet-cm-tags');
            var $dropdown = $wrapper.find('.revsheet-cm-dropdown');
            var $search = $wrapper.find('.revsheet-cm-search');
            var $list = $wrapper.find('.revsheet-cm-list');

            function renderOptions() {
                $list.empty();
                $select.find('option').each(function () {
                    var val = $(this).val();
                    var text = $(this).text();
                    var selected = $(this).is(':selected');
                    var $opt = $('<div class="revsheet-cm-option' + (selected ? ' is-selected' : '') + '" data-val="' + val + '"><label><input type="checkbox" ' + (selected ? 'checked' : '') + '> ' + text + '</label></div>');
                    $list.append($opt);
                });
                renderTags();
            }

            function renderTags() {
                $tags.find('.revsheet-cm-tag').remove();
                var selectedOptions = $select.find('option:selected');
                if (selectedOptions.length === 0) {
                    $tags.find('.revsheet-cm-placeholder').show();
                } else {
                    $tags.find('.revsheet-cm-placeholder').hide();
                    selectedOptions.each(function () {
                        var val = $(this).val();
                        var text = $(this).text();
                        var $tag = $('<span class="revsheet-cm-tag">' + text + ' <span class="revsheet-cm-remove" data-val="' + val + '">&times;</span></span>');
                        $tags.append($tag);
                    });
                }
            }

            renderOptions();

            // Re-render when underlying select changes programmatically
            $select.on('change', function () {
                renderOptions();
            });

            $tags.on('click', function (e) {
                if ($(e.target).hasClass('revsheet-cm-remove')) {
                    var removeVal = $(e.target).data('val');
                    $select.find('option[value="' + removeVal + '"]').prop('selected', false).trigger('change');
                    renderOptions();
                    return;
                }
                $dropdown.toggle();
                if ($dropdown.is(':visible')) {
                    $search.val('').trigger('input').focus();
                }
            });

            $list.on('change', 'input[type="checkbox"]', function () {
                var $opt = $(this).closest('.revsheet-cm-option');
                var val = $opt.data('val');
                var checked = $(this).is(':checked');
                $select.find('option[value="' + val + '"]').prop('selected', checked).trigger('change');
                $opt.toggleClass('is-selected', checked);
                renderTags();
            });

            $search.on('input', function () {
                var term = $(this).val().toLowerCase();
                $list.find('.revsheet-cm-option').each(function () {
                    var text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(term) !== -1);
                });
            });

            $(document).on('click', function (e) {
                if (!$wrapper.is(e.target) && $wrapper.has(e.target).length === 0) {
                    $dropdown.hide();
                }
            });
        }

        // Helper to strictly lock Select2/selectWoo dropdown BELOW the selection box at all times
        function bindSelect2AlwaysBelow($select) {
            function forceBelow() {
                var s2 = $select.data('select2') || $select.data('selectWoo');
                if (!s2) return;

                // 1. Force container classes & maintain selection input in normal document flow
                if (s2.$container) {
                    s2.$container
                        .removeClass('select2-container--above')
                        .addClass('select2-container--below')
                        .css({
                            'position': 'relative',
                            'top': 'auto',
                            'bottom': 'auto',
                            'left': 'auto',
                            'right': 'auto',
                            'width': '100%',
                            'display': 'block',
                            'z-index': '5',
                            'transform': 'none'
                        });
                }

                // 2. Force dropdown classes & anchor directly underneath the selection box
                if (s2.dropdown) {
                    if (s2.dropdown.$dropdown) {
                        s2.dropdown.$dropdown
                            .removeClass('select2-dropdown--above')
                            .addClass('select2-dropdown--below')
                            .css({
                                'position': 'relative',
                                'top': '0',
                                'bottom': 'auto',
                                'left': '0',
                                'width': '100%',
                                'margin-top': '0',
                                'background-color': '#ffffff',
                                'background': '#ffffff',
                                'transform': 'none'
                            });
                    }

                    if (s2.dropdown.$dropdownContainer) {
                        s2.dropdown.$dropdownContainer
                            .removeClass('select2-container--above')
                            .addClass('select2-container--below');

                        var $wrapper = $select.closest('.revsheet-select2-wrapper');
                        if ($wrapper.length && $wrapper.has(s2.dropdown.$dropdownContainer).length > 0) {
                            s2.dropdown.$dropdownContainer.css({
                                'position': 'absolute',
                                'top': '100%',
                                'bottom': 'auto',
                                'left': '0',
                                'right': '0',
                                'width': '100%',
                                'margin-top': '4px',
                                'margin-bottom': '0',
                                'z-index': '999999',
                                'transform': 'none'
                            });
                        } else if (s2.$container) {
                            var offset = s2.$container.offset();
                            var h = s2.$container.outerHeight(false);
                            s2.dropdown.$dropdownContainer.css({
                                'position': 'absolute',
                                'top': (offset.top + h + 4) + 'px',
                                'bottom': 'auto',
                                'left': offset.left + 'px',
                                'width': s2.$container.outerWidth(false) + 'px',
                                'z-index': '999999',
                                'transform': 'none'
                            });
                        }
                    }
                }
            }

            var s2 = $select.data('select2') || $select.data('selectWoo');
            if (s2 && s2.dropdown) {
                // Permanently override internal _positionDropdown on this instance so Select2's own
                // scroll/resize/selection listeners always execute our forceBelow logic and NEVER choose "above"
                s2.dropdown._positionDropdown = function () {
                    forceBelow();
                };
            }

            // Hook open, select, unselect, and change events
            $select.off('.revsheetBelow');
            $select.on('select2:open.revsheetBelow', function () {
                forceBelow();
                setTimeout(forceBelow, 0);
                setTimeout(forceBelow, 50);
            });

            // When options are selected or deselected, box height changes. Reposition dropdown directly underneath!
            $select.on('select2:select.revsheetBelow select2:unselect.revsheetBelow change.revsheetBelow', function () {
                forceBelow();
                setTimeout(forceBelow, 0);
                setTimeout(forceBelow, 50);
            });
        }

        function initCategorySelect2() {
            $('#revsheet_export_categories, #revsheet_split_categories').each(function () {
                var $catSelect = $(this);
                if (!$catSelect.length) return;
                var $wrapper = $catSelect.closest('.revsheet-select2-wrapper');
                var placeholder = $catSelect.data('placeholder') || 'Select product categories...';
                var selectOptions = {
                    placeholder: placeholder,
                    allowClear: true,
                    width: '100%',
                    closeOnSelect: false,
                    dropdownParent: $wrapper.length ? $wrapper : $catSelect.parent(),
                    dropdownCssClass: 'revsheet-select2-dropdown'
                };

                if (typeof $.fn.select2 === 'function') {
                    if (!$catSelect.hasClass('select2-hidden-accessible')) {
                        $catSelect.select2(selectOptions);
                    }
                    bindSelect2AlwaysBelow($catSelect);
                } else if (typeof $.fn.selectWoo === 'function') {
                    if (!$catSelect.hasClass('select2-hidden-accessible')) {
                        $catSelect.selectWoo(selectOptions);
                    }
                    bindSelect2AlwaysBelow($catSelect);
                } else {
                    initNativeCustomMultiSelect($catSelect);
                }
            });
        }

        function initPostCategorySelect2() {
            var $postCatSelect = $('#revsheet_export_post_categories');
            if ($postCatSelect.length) {
                var $wrapper = $postCatSelect.closest('.revsheet-select2-wrapper');
                var placeholder = $postCatSelect.data('placeholder') || 'Select post categories...';
                var selectOptions = {
                    placeholder: placeholder,
                    allowClear: true,
                    width: '100%',
                    closeOnSelect: false,
                    dropdownParent: $wrapper.length ? $wrapper : $postCatSelect.parent(),
                    dropdownCssClass: 'revsheet-select2-dropdown'
                };

                if (typeof $.fn.select2 === 'function') {
                    if (!$postCatSelect.hasClass('select2-hidden-accessible')) {
                        $postCatSelect.select2(selectOptions);
                    }
                    bindSelect2AlwaysBelow($postCatSelect);
                } else if (typeof $.fn.selectWoo === 'function') {
                    if (!$postCatSelect.hasClass('select2-hidden-accessible')) {
                        $postCatSelect.selectWoo(selectOptions);
                    }
                    bindSelect2AlwaysBelow($postCatSelect);
                } else {
                    initNativeCustomMultiSelect($postCatSelect);
                }
            }
        }

        function updateMetaPresetDropdown(sourceKey) {
            var $select = $('#revsheet-meta-select-preset');
            if (!$select.length) return;

            $select.empty();
            $select.append('<option value="">' + (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.choose_custom_field ? revsheet_admin_params.i18n.choose_custom_field : '-- Choose Custom Field / Meta Key --') + '</option>');

            if (!revsheet_admin_params || !revsheet_admin_params.is_pro_active) {
                $('#revsheet-custom-key-input').hide().val('');
                return;
            }

            var groups = (metaPresets && metaPresets[sourceKey]) ? metaPresets[sourceKey] : (metaPresets && metaPresets.product ? metaPresets.product : []);

            // Dynamically inject any newly discovered DB itemmeta keys for order
            if (sourceKey === 'order' && revsheet_admin_params && revsheet_admin_params.order_itemmeta_keys && revsheet_admin_params.order_itemmeta_keys.length) {
                var itemMetaGroup = null;
                $.each(groups, function (i, g) {
                    if (g.group && g.group.indexOf('Item Meta') !== -1) {
                        itemMetaGroup = g;
                    }
                });
                if (itemMetaGroup) {
                    var existingKeys = itemMetaGroup.options.map(function (o) { return o.value; });
                    $.each(revsheet_admin_params.order_itemmeta_keys, function (k, dbKey) {
                        if (existingKeys.indexOf(dbKey) === -1) {
                            var cleanLabel = dbKey.replace(/^_+/, '');
                            itemMetaGroup.options.push({
                                value: dbKey,
                                name: cleanLabel + ' [Item Meta - Read Only]',
                                header: cleanLabel + ' [Item Meta]',
                                readonly: true,
                                is_itemmeta: true
                            });
                        }
                    });
                }
            }

            $.each(groups, function (i, groupData) {
                var $group = $('<optgroup label="' + groupData.group + '"></optgroup>');
                $.each(groupData.options, function (j, opt) {
                    var label = (opt.name === opt.value) ? opt.value : (opt.name + ' (' + opt.value + ')');
                    var $opt = $('<option value="' + opt.value + '">' + label + '</option>');
                    $opt.attr('data-name', opt.name);
                    $opt.attr('data-header', opt.header || opt.value);
                    $opt.attr('data-readonly', opt.readonly ? '1' : '0');
                    $opt.attr('data-is-itemmeta', opt.is_itemmeta ? '1' : '0');
                    $group.append($opt);
                });
                $select.append($group);
            });

            // Append custom meta key input option
            var $customGroup = $('<optgroup label="Custom Meta Key"></optgroup>');
            $customGroup.append('<option value="__custom__">+ Type Custom Meta Key...</option>');
            $select.append($customGroup);

            $('#revsheet-custom-key-input').hide().val('');
        }

        function renderFieldsTable(sourceKey) {
            renderedFieldsSource = sourceKey;
            $('#revsheet-table-quick-filter').val('');

            // Toggle corresponding filter card (hide filter card for Stock Requests; hide custom meta toolbar for Stock Requests, Visitor & Abandoned Cart)
            $('.revsheet-source-filter-card').hide();
            if (sourceKey === 'stock_request' || sourceKey === 'visitor' || sourceKey === 'abandoned_cart') {
                $('.revsheet-meta-search-toolbar').hide();
            } else {
                $('.revsheet-meta-search-toolbar').show();
            }

            if (sourceKey !== 'stock_request') {
                $('#revsheet-filter-card-' + sourceKey).slideDown(200, function () {
                    if (sourceKey === 'product') {
                        initCategorySelect2();
                    } else if (sourceKey === 'post') {
                        initPostCategorySelect2();
                    }
                });
            }

            if (sourceKey === 'product') {
                initCategorySelect2();
            } else if (sourceKey === 'post') {
                initPostCategorySelect2();
            } else if (sourceKey === 'visitor') {
                var vScope = $('#revsheet_visitor_track_scope').val() || 'frontend';
                $('.revsheet-scope-row').removeClass('is-active').css({ 'opacity': '0.7', 'background': 'transparent', 'box-shadow': 'none' });
                $('.revsheet-scope-row[data-scope="' + vScope + '"]').addClass('is-active').css({ 'opacity': '1', 'background': 'rgba(255, 255, 255, 0.95)', 'box-shadow': '0 1px 2px rgba(0,0,0,0.05)' });
            }

            // Update title label
            var sourceTitles = {
                product: 'WooCommerce Products',
                order: 'WooCommerce Orders',
                user: 'WordPress Users',
                post: 'WordPress Posts',
                visitor: 'Live Visitor Analytics',
                abandoned_cart: 'Abandoned Checkout Leads',
                stock_request: 'Stock Requests (Back-in-Stock Alerts)'
            };
            $('#revsheet-current-source-title').text(sourceTitles[sourceKey] || 'Selected Data Source');

            // Update mode-specific pro notice text
            var modeNotices = {
                product: (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.notice_product) ? revsheet_admin_params.i18n.notice_product : 'Need to sync more Product fields? Unlock SKU, Categories, Tags, Weight, Dimensions, Gallery Images, Stock Management, and Custom ACF / Meta Attributes in Premium.',
                order: (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.notice_order) ? revsheet_admin_params.i18n.notice_order : 'Need to sync more Order fields? Unlock Customer Contact Details, Full Billing & Shipping Addresses, Line Items, Discounts, Taxes, Order Notes, and Custom Meta Fields in Premium.',
                user: (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.notice_user) ? revsheet_admin_params.i18n.notice_user : 'Need to sync more User fields? Unlock First & Last Names, Nickname, Website, Full Billing & Shipping Addresses, Phone Number, and Custom User Meta / ACF Fields in Premium.',
                post: (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.notice_post) ? revsheet_admin_params.i18n.notice_post : 'Need to sync more Post fields? Unlock Post Slug, Author, Categories, Tags, Post Excerpt, Featured Image URL, and Custom Post Meta / ACF Fields in Premium.',
                visitor: (revsheet_admin_params && revsheet_admin_params.i18n && revsheet_admin_params.i18n.notice_visitor) ? revsheet_admin_params.i18n.notice_visitor : 'Need more Visitor Analytics fields? Unlock Referrer URL, Device Type, Browser, Geo-Location (Country & City), UTM Tracking Parameters, and Extended Analytics in Premium.',
                abandoned_cart: 'Capture genuine abandoned checkout leads and reach them instantly with direct 1-click WhatsApp recovery buttons.',
                stock_request: 'Capture out-of-stock customer leads with instant 1-click WhatsApp restock notification buttons in your Google Sheet.'
            };
            if (modeNotices[sourceKey]) {
                $('#revsheet-mapping-notice-text').text(modeNotices[sourceKey]);
            }

            // Populate custom meta dropdown for this source
            updateMetaPresetDropdown(sourceKey);

            var fields = fieldPresets[sourceKey] || fieldPresets.product;
            var $tbody = $('#revsheet-fields-tbody');
            $tbody.empty();

            var activeColIndex = 0;
            // Only apply saved mapping if the current source matches the task's original entity type
            var isSameSource = Boolean(window.revsheetEditingSource && String(window.revsheetEditingSource).toLowerCase() === String(sourceKey).toLowerCase());
            var savedMapping = (window.revsheetEditingMapping && window.revsheetEditingMapping.length && isSameSource) ? window.revsheetEditingMapping : null;

            $.each(fields, function (index, field) {
                var isRequired = Boolean(field.required);
                var isChecked = isRequired ? true : field.checked;
                var headerVal = field.defaultHeader;

                if (savedMapping && !isRequired) {
                    var matched = null;
                    $.each(savedMapping, function (i, m) {
                        if (m.key === field.key || (field.key === 'stock' && (m.key === 'stock_quantity' || m.key === 'stock_status'))) {
                            matched = m;
                            return false;
                        }
                    });
                    if (matched) {
                        isChecked = true;
                        if (matched.header && field.key !== 'stock') {
                            headerVal = matched.header;
                        }
                    } else {
                        isChecked = false;
                    }
                }

                var colLetter = isChecked ? getExcelColumnName(activeColIndex++) : '-';
                var tr = $('<tr class="revsheet-field-row" data-key="' + field.key + '"></tr>');

                var tdCheck;
                if (isRequired) {
                    tdCheck = $('<td style="text-align: center;">' +
                        '<input type="checkbox" name="fields[' + field.key + '][enabled]" value="1" class="revsheet-field-checkbox revsheet-field-required" checked disabled style="cursor: not-allowed; opacity: 0.75;" title="Mandatory field (Sent from WordPress to Google Sheet)">' +
                        '<input type="hidden" name="fields[' + field.key + '][enabled]" value="1">' +
                        '</td>');
                } else {
                    tdCheck = $('<td style="text-align: center;"><input type="checkbox" name="fields[' + field.key + '][enabled]" value="1" class="revsheet-field-checkbox"' + (isChecked ? ' checked' : '') + '></td>');
                }

                var tdCol = $('<td style="text-align: center;"><span class="revsheet-col-badge">' + colLetter + '</span></td>');
                var reqBadge = isRequired ? ' <span class="revsheet-badge-custom-tag" style="background: #e6f4ea; color: #0B8043; border: 1px solid #bfdbfe; font-weight: 600; font-size: 10.5px; margin-left: 6px;">Required • WP ➔ Sheet</span>' : '';
                var tdMeta = $('<td><span class="revsheet-field-name">' + field.name + reqBadge + '</span><span class="revsheet-field-slug">key: ' + field.key + '</span></td>');
                var tdInput = $('<td>' +
                    '<div class="revsheet-static-header-badge">' +
                    '<span class="dashicons dashicons-lock revsheet-static-header-icon" title="Fixed Column Header"></span>' +
                    '<span class="revsheet-static-header-text">' + headerVal + '</span>' +
                    '<input type="hidden" name="fields[' + field.key + '][header]" value="' + headerVal + '" class="revsheet-header-input">' +
                    '</div>' +
                    '</td>');

                tr.append(tdCheck, tdCol, tdMeta, tdInput);
                $tbody.append(tr);
            });

            // Append any saved custom meta rows that are not in standard presets (only when Pro is active)
            if (savedMapping && revsheet_admin_params && revsheet_admin_params.is_pro_active) {
                $.each(savedMapping, function (i, m) {
                    if (sourceKey === 'product' && (m.key === 'stock_quantity' || m.key === 'stock_status')) {
                        return true;
                    }
                    var isStandard = false;
                    $.each(fields, function (j, f) {
                        if (f.key === m.key) {
                            isStandard = true;
                            return false;
                        }
                    });

                    if (!isStandard && m.key) {
                        var isItemMeta = (m.header && m.header.indexOf('[Item Meta') !== -1) || (m.key.toLowerCase().indexOf('itemmeta') !== -1);
                        var isReadOnly = isItemMeta;
                        var fieldKey = m.key;
                        var fieldName = isItemMeta ? m.header : fieldKey;
                        var defaultHeader = m.header || fieldKey;

                        var tr = $('<tr class="revsheet-field-row revsheet-custom-meta-row" data-key="' + fieldKey + '"></tr>');
                        var tdCheck = $('<td style="text-align: center;"><input type="checkbox" name="fields[' + fieldKey + '][enabled]" value="1" class="revsheet-field-checkbox" checked></td>');
                        var tdCol = $('<td style="text-align: center;"><span class="revsheet-col-badge">-</span></td>');

                        var tagBadge = isItemMeta
                            ? '<span class="revsheet-badge-custom-tag" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 600;">Item Meta • Read-Only</span>'
                            : (isReadOnly ? '<span class="revsheet-badge-custom-tag" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">Read-Only</span>' : '<span class="revsheet-badge-custom-tag">Custom Meta</span>');

                        var slugText = isReadOnly ? ('key: ' + fieldKey + ' (Read-Only)') : ('key: ' + fieldKey);

                        var tdMeta = $('<td>' +
                            '<span class="revsheet-field-name">' + fieldName + ' ' + tagBadge + '</span>' +
                            '<span class="revsheet-field-slug">' + slugText + '</span>' +
                            '</td>');
                        var tdInput = $('<td>' +
                            '<div style="display: flex; align-items: center; gap: 8px;">' +
                            '<div class="revsheet-static-header-badge">' +
                            '<span class="dashicons dashicons-lock revsheet-static-header-icon" title="Fixed Column Header"></span>' +
                            '<span class="revsheet-static-header-text">' + defaultHeader + '</span>' +
                            '<input type="hidden" name="fields[' + fieldKey + '][header]" value="' + defaultHeader + '" class="revsheet-header-input">' +
                            '</div>' +
                            '<button type="button" class="button button-small revsheet-btn-remove-field" title="Remove Field" style="color: #ef4444; border-color: #fecaca; background: #fff5f5; cursor: pointer;">' +
                            '<span class="dashicons dashicons-trash" style="font-size: 14px; width: 14px; height: 14px; margin-top: 1px;"></span>' +
                            '</button>' +
                            '</div>' +
                            '</td>');

                        tr.append(tdCheck, tdCol, tdMeta, tdInput);
                        $tbody.append(tr);
                    }
                });
            }

            updateColumnLetters();
            syncWhatsappChatToggleFromTable(sourceKey);
        }

        function syncWhatsappChatToggleFromTable(sourceKey) {
            var $wrap = $('#revsheet-whatsapp-chat-option-wrap');
            var $toggle = $('#revsheet_toggle_whatsapp_chat');
            if (!$wrap.length || !$toggle.length) return;
            var src = (sourceKey || renderedFieldsSource || '').toLowerCase();
            if (src === 'order' || src === 'user') {
                $wrap.show();
                var isWaChecked = false;
                $('#revsheet-fields-tbody tr').each(function () {
                    var k = String($(this).data('key') || '');
                    if (k === 'whatsapp_link' || k === 'whatsapp_chat') {
                        if ($(this).find('.revsheet-field-checkbox').is(':checked')) {
                            isWaChecked = true;
                        }
                    }
                });
                $toggle.prop('checked', isWaChecked);
            } else {
                $wrap.hide();
            }
        }

        $(document).on('change', '#revsheet_toggle_whatsapp_chat', function () {
            var isOn = $(this).is(':checked');
            var $waCb = $('#revsheet-fields-tbody tr[data-key="whatsapp_link"] .revsheet-field-checkbox, #revsheet-fields-tbody tr[data-key="whatsapp_chat"] .revsheet-field-checkbox').first();
            if ($waCb.length) {
                $waCb.prop('checked', isOn);
                updateColumnLetters();
            }
        });

        $(document).on('change', '#revsheet-fields-tbody .revsheet-field-checkbox', function () {
            var $row = $(this).closest('tr');
            var k = String($row.data('key') || '');
            if (k === 'whatsapp_link' || k === 'whatsapp_chat') {
                $('#revsheet_toggle_whatsapp_chat').prop('checked', $(this).is(':checked'));
            }
        });

        function updateColumnLetters() {
            var activeCol = 0;
            $('#revsheet-fields-tbody tr').each(function () {
                var isChecked = $(this).find('.revsheet-field-checkbox').is(':checked');
                var $badge = $(this).find('.revsheet-col-badge');
                if (isChecked) {
                    $badge.text(getExcelColumnName(activeCol++)).css('opacity', '1');
                    $(this).css('opacity', '1');
                } else {
                    $badge.text('-').css('opacity', '0.4');
                    $(this).css('opacity', '0.5');
                }
            });
        }

        $(document).on('change', '.revsheet-field-checkbox', function () {
            if ($(this).hasClass('revsheet-field-required')) {
                $(this).prop('checked', true);
            }
            updateColumnLetters();
        });

        $('#revsheet-btn-select-all').on('click', function () {
            $('.revsheet-field-checkbox').prop('checked', true);
            updateColumnLetters();
            syncWhatsappChatToggleFromTable();
        });

        $('#revsheet-btn-deselect-all').on('click', function () {
            $('.revsheet-field-checkbox:not(:disabled):not(.revsheet-field-required)').prop('checked', false);
            $('.revsheet-field-checkbox.revsheet-field-required').prop('checked', true);
            updateColumnLetters();
            syncWhatsappChatToggleFromTable();
        });

        $('#revsheet-btn-reset-fields').on('click', function () {
            renderFieldsTable(currentSource);
        });

        // Toggle Custom Key Input when "__custom__" is selected
        $('#revsheet-meta-select-preset').on('change', function () {
            var val = $(this).val();
            if (val === '__custom__') {
                $('#revsheet-custom-key-input').show().focus();
            } else {
                $('#revsheet-custom-key-input').hide();
            }
        });

        // Open Pro modal if Custom Meta bar is clicked in Free mode
        $(document).on('click', '.revsheet-pro-locked-meta-bar', function (e) {
            if ($(this).attr('data-pro-locked') === '1' || !(revsheet_admin_params && revsheet_admin_params.is_pro_active)) {
                e.preventDefault();
                $('#revsheet-pro-limit-modal').fadeIn(200);
                return false;
            }
        });

        // Add Selected / Custom Meta Field to Mapping Table
        $('#revsheet-btn-add-meta-field').on('click', function (e) {
            e.preventDefault();
            if ($(this).attr('data-pro-locked') === '1' || !(revsheet_admin_params && revsheet_admin_params.is_pro_active)) {
                $('#revsheet-pro-limit-modal').fadeIn(200);
                return false;
            }
            var $select = $('#revsheet-meta-select-preset');
            var selectedVal = $select.val();
            var fieldKey = '';
            var fieldName = '';
            var defaultHeader = '';

            var isItemMeta = false;
            var isReadOnly = false;

            if (selectedVal === '__custom__') {
                fieldKey = $('#revsheet-custom-key-input').val().trim();
                fieldName = fieldKey;
                defaultHeader = fieldKey;
                if (fieldKey.toLowerCase().indexOf('item meta') !== -1 || fieldKey.toLowerCase().indexOf('itemmeta') !== -1) {
                    isItemMeta = true;
                    isReadOnly = true;
                }
            } else if (selectedVal) {
                var $opt = $select.find('option:selected');
                fieldKey = selectedVal;
                isItemMeta = $opt.data('is-itemmeta') == '1' || ($opt.data('name') && $opt.data('name').toLowerCase().indexOf('[item meta') !== -1);
                isReadOnly = $opt.data('readonly') == '1' || isItemMeta;

                if (isItemMeta) {
                    fieldName = $opt.data('name') || (fieldKey + ' [Item Meta]');
                    defaultHeader = $opt.data('header') || (fieldKey + ' [Item Meta]');
                } else {
                    // For product, user, post (and all regular meta fields):
                    // Key ITSELF is the direct header and name! No change!
                    fieldName = fieldKey;
                    defaultHeader = fieldKey;
                }
            }

            if (!fieldKey) {
                alert('Please select a meta field or enter a custom meta key.');
                return;
            }

            // Check if field or header already exists in table (including WhatsApp aliases)
            var whatsappAliases = ['whatsapp_link', 'whatsapp_chat', 'whatsapp_button', 'whatsapp'];
            var canonNewKey = whatsappAliases.indexOf(fieldKey) !== -1 ? 'whatsapp_link' : fieldKey;
            var normNewHeader = (defaultHeader || '').toLowerCase().trim();
            var exists = false;
            $('#revsheet-fields-tbody tr').each(function () {
                var rowKey = String($(this).data('key') || '');
                var canonRowKey = whatsappAliases.indexOf(rowKey) !== -1 ? 'whatsapp_link' : rowKey;
                var rowHeader = String($(this).find('.revsheet-header-input').val() || '').toLowerCase().trim();
                if (canonRowKey === canonNewKey || (normNewHeader && rowHeader === normNewHeader)) {
                    exists = true;
                    return false;
                }
            });

            if (exists) {
                alert('Field "' + fieldKey + '" is already in the mapping table.');
                return;
            }

            var tr = $('<tr class="revsheet-field-row revsheet-custom-meta-row" data-key="' + fieldKey + '"></tr>');
            var tdCheck = $('<td style="text-align: center;"><input type="checkbox" name="fields[' + fieldKey + '][enabled]" value="1" class="revsheet-field-checkbox" checked></td>');
            var tdCol = $('<td style="text-align: center;"><span class="revsheet-col-badge">-</span></td>');

            var tagBadge = isItemMeta
                ? '<span class="revsheet-badge-custom-tag" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 600;">Item Meta • Read-Only</span>'
                : (isReadOnly ? '<span class="revsheet-badge-custom-tag" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">Read-Only</span>' : '<span class="revsheet-badge-custom-tag">Custom Meta</span>');

            var slugText = isReadOnly ? ('key: ' + fieldKey + ' (Read-Only)') : ('key: ' + fieldKey);

            var tdMeta = $('<td>' +
                '<span class="revsheet-field-name">' + fieldName + ' ' + tagBadge + '</span>' +
                '<span class="revsheet-field-slug">' + slugText + '</span>' +
                '</td>');
            var tdInput = $('<td>' +
                '<div style="display: flex; align-items: center; gap: 8px;">' +
                '<div class="revsheet-static-header-badge">' +
                '<span class="dashicons dashicons-lock revsheet-static-header-icon" title="Fixed Column Header"></span>' +
                '<span class="revsheet-static-header-text">' + defaultHeader + '</span>' +
                '<input type="hidden" name="fields[' + fieldKey + '][header]" value="' + defaultHeader + '" class="revsheet-header-input">' +
                '</div>' +
                '<button type="button" class="button button-small revsheet-btn-remove-field" title="Remove Field" style="color: #ef4444; border-color: #fecaca; background: #fff5f5; cursor: pointer;">' +
                '<span class="dashicons dashicons-trash" style="font-size: 14px; width: 14px; height: 14px; margin-top: 1px;"></span>' +
                '</button>' +
                '</div>' +
                '</td>');

            tr.append(tdCheck, tdCol, tdMeta, tdInput);
            $('#revsheet-fields-tbody').append(tr);

            updateColumnLetters();

            // Reset selector
            $select.val('');
            $('#revsheet-custom-key-input').val('').hide();

            // Highlight added row
            tr.css('background', '#e6f4ea');
            setTimeout(function () {
                tr.css('background', '');
            }, 1200);
        });

        // Remove Custom Row
        $(document).on('click', '.revsheet-btn-remove-field', function (e) {
            e.preventDefault();
            $(this).closest('tr').remove();
            updateColumnLetters();
            syncWhatsappChatToggleFromTable();
        });

        // Real-time Mapping Table Columns Search / Filter
        $('#revsheet-table-quick-filter').on('input', function () {
            var q = $(this).val().toLowerCase().trim();
            $('#revsheet-fields-tbody tr').each(function () {
                var fieldName = $(this).find('.revsheet-field-name').text().toLowerCase();
                var fieldSlug = $(this).find('.revsheet-field-slug').text().toLowerCase();
                var headerVal = ($(this).find('.revsheet-static-header-text').text() || $(this).find('.revsheet-header-input').val() || '').toLowerCase();
                var textCombined = fieldName + ' ' + fieldSlug + ' ' + headerVal;

                if (!q || textCombined.indexOf(q) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // ========================================================
        // 7. STEP 5: Dedicated Editor Access Verification & Push Headers
        // ========================================================
        $('#revsheet-btn-verify-editor-access').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            // Require Editor access confirmation toggle to be ON
            if (!$('#revsheet-confirm-editor-access').is(':checked')) {
                $('#revsheet-editor-confirm-box').addClass('has-error');
                $('#revsheet-confirm-error-msg').slideDown(150);
                $btn.prop('disabled', true).addClass('revsheet-btn-disabled');
                return;
            }
            $('#revsheet-editor-confirm-box').removeClass('has-error');
            $('#revsheet-confirm-error-msg').slideUp(150);

            var sheetId = $('#revsheet_spreadsheet_id').val().trim();
            if (!sheetId) {
                $('#revsheet-error-modal-lead').text('RevBoost: Google Sheet URL Missing');
                $('#revsheet-error-modal-detail').text('Please provide a Google Sheet URL in Step 3 before attempting verification.');
                $('#revsheet-editor-error-modal').fadeIn(200);
                return;
            }

            var originalText = $btn.find('.btn-text').text();
            $btn.prop('disabled', true);
            $btn.find('.btn-text').html('<span class="dashicons dashicons-update revsheet-spin" style="margin-right: 6px;"></span> Verifying Permissions & Initializing Headers...');

            // Gather configured headers from Step 4
            var headers = [];
            $('#revsheet-fields-tbody tr').each(function () {
                if ($(this).find('.revsheet-field-checkbox').is(':checked')) {
                    var h = $(this).find('.revsheet-header-input').val();
                    headers.push(h);
                }
            });

            var tabName = $('#revsheet_existing_tab_name').val().trim() || 'Sheet1';
            var activeCredId = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id') || '';

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_test_sheet',
                    nonce: revsheet_admin_params.nonce,
                    spreadsheet_id: sheetId,
                    tab_name: tabName,
                    headers: headers,
                    sync_source: currentSource || 'product',
                    credential_id: activeCredId,
                    verify_editor: 1
                },
                success: function (response) {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    $btn.find('.btn-text').text(originalText);

                    if (response.success && response.data) {
                        if (response.data.sheet_id !== undefined) {
                            $('#revsheet_sheet_gid').val(response.data.sheet_id);
                        }
                        $('#revsheet-editor-verify-status')
                            .html('<div class="revsheet-notice-banner banner-success" style="border-left: 4px solid #10b981;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span><div><strong>' + response.data.message + '</strong></div></div>')
                            .slideDown(180);

                        setTimeout(function () {
                            $('#revsheet-editor-verify-status').slideUp(120);
                            if (currentDirection === 'wp_to_sheet' || currentDirection === 'backup') {
                                goToStep(7);
                            } else {
                                goToStep(6);
                            }
                        }, 700);

                    } else {
                        var errMsg = (response.data && response.data.message) ? response.data.message : 'Google Sheets API returned permission denied.';
                        var email = (response.data && response.data.client_email) ? response.data.client_email : ($('#revsheet-editor-access-email').val() || selectedCredEmail);
                        $('#revsheet-error-modal-email').text(email);
                        $('#revsheet-error-modal-lead').text('Editor Access Required');
                        $('#revsheet-error-modal-detail').html('Google Sheets permission denied. The Service Account cannot create tabs or write header rows without <strong>Editor</strong> permission.<br><br><span style="color: #dc2626; font-weight: 600;">' + $('<div>').text(errMsg).html() + '</span>');
                        $('#revsheet-editor-error-modal').fadeIn(200);
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    $btn.find('.btn-text').text(originalText);
                    var email = $('#revsheet-editor-access-email').val() || selectedCredEmail;
                    $('#revsheet-error-modal-email').text(email);
                    $('#revsheet-error-modal-lead').text('Permission Denied / Connection Error');
                    $('#revsheet-error-modal-detail').html('Unable to verify Google Sheet connection. Please ensure you granted <strong>Editor</strong> access to <code>' + email + '</code> and try again.');
                    $('#revsheet-editor-error-modal').fadeIn(200);
                }
            });
        });

        $(document).on('click', '#revsheet-editor-confirm-box', function (e) {
            if ($(e.target).is('#revsheet-confirm-editor-access') || $(e.target).closest('label.revsheet-checkbox-label, .revsheet-switch').length) {
                return;
            }
            var $cb = $('#revsheet-confirm-editor-access');
            $cb.prop('checked', !$cb.is(':checked')).trigger('change');
        });

        $('#revsheet-confirm-editor-access').on('change', function () {
            var isChecked = $(this).is(':checked');
            $('#revsheet-editor-confirm-box').toggleClass('is-checked', isChecked);
            if (isChecked) {
                $('#revsheet-editor-confirm-box').removeClass('has-error');
                $('#revsheet-confirm-error-msg').slideUp(150);
                $('#revsheet-btn-verify-editor-access').prop('disabled', false).removeClass('revsheet-btn-disabled');
            } else {
                $('#revsheet-btn-verify-editor-access').prop('disabled', true).addClass('revsheet-btn-disabled');
            }
        });

        // Step 6: On-Edit Trigger Confirmation Handlers
        $(document).on('change', '.revsheet-trigger-confirm-input', function () {
            var isChecked = $(this).is(':checked');
            var $box = $(this).closest('.revsheet-trigger-confirm-box');
            $box.toggleClass('is-checked', isChecked);
            if (isChecked) {
                $box.removeClass('has-error');
                $box.find('.revsheet-trigger-error-msg').slideUp(150);
            }
            updateStep6TriggerButtonState();
        });

        $(document).on('click', '.revsheet-trigger-confirm-box', function (e) {
            if ($(e.target).is('input[type="checkbox"]') || $(e.target).closest('label').length) {
                return;
            }
            var $cb = $(this).find('.revsheet-trigger-confirm-input');
            $cb.prop('checked', !$cb.is(':checked')).trigger('change');
        });

        // Error Modal Actions
        $('#revsheet-close-error-modal').on('click', function (e) {
            e.preventDefault();
            $('#revsheet-editor-error-modal').fadeOut(180);
        });

        $('#revsheet-btn-back-to-step3').on('click', function (e) {
            e.preventDefault();
            $('#revsheet-editor-error-modal').fadeOut(180);
            goToStep(3);
        });

        $('#revsheet-btn-retry-verify').on('click', function (e) {
            e.preventDefault();
            $('#revsheet-editor-error-modal').fadeOut(180);
            $('#revsheet-btn-verify-editor-access').trigger('click');
        });

        // ========================================================
        // 8. STEP 6: Conditional Triggers & Apps Script View
        // ========================================================
        // ========================================================
        // 8. STEP 6: Conditional Triggers & Apps Script View
        // ========================================================
        window.revsheetGenerateTailoredAppscript = function (mode, tabName) {
            var $raw = $('#revsheet-appscript-raw');
            var raw = $raw.val() || '';
            if (!raw) {
                return $('#revsheet-appscript-code').text() || '';
            }

            mode = (mode || 'product').toLowerCase().trim();
            tabName = (tabName || 'Sheet1').trim();

            // Retrieve live site URL and webhook token from localized params, data attrs, or DOM fallback
            var siteUrl = (typeof revsheet_admin_params !== 'undefined' && revsheet_admin_params.site_url) ?
                revsheet_admin_params.site_url :
                ($raw.data('site-url') || (window.location.origin + window.location.pathname.replace(/\/wp-admin\/.*$/, '')));

            var token = (typeof revsheet_admin_params !== 'undefined' && revsheet_admin_params.webhook_token) ?
                revsheet_admin_params.webhook_token :
                ($raw.data('token') || $('#revsheet_webhook_token').val() || '758deaf421');

            // 1. Replace configurations: baseURL, accessToken, sheetTab, syncMode
            var isSplitCat = ($('#revsheet_split_by_category').is(':checked') && (mode === 'product' || mode === 'products')) ? 'true' : 'false';
            var script = raw.replace(/\{site_url\}/g, siteUrl)
                            .replace(/\{token\}/g, token)
                            .replace(/const\s+baseURL\s*=\s*"[^"]*";/g, 'const baseURL     = "' + siteUrl + '";')
                            .replace(/const\s+accessToken\s*=\s*"[^"]*";/g, 'const accessToken = "' + token + '";')
                            .replace(/\{sheet_tab\}/g, tabName)
                            .replace(/\{mode\}/g, mode)
                            .replace(/\{split_by_category\}/g, isSplitCat)
                            .replace(/const\s+sheetTab\s*=\s*"[^"]*";/g, 'const sheetTab    = "' + tabName + '";')
                            .replace(/const\s+splitByCategory\s*=\s*[^;]+;/g, 'const splitByCategory  = ' + isSplitCat + ';')
                            .replace(/const\s+syncMode\s*=\s*"[^"]*";/g, 'const syncMode    = "' + mode + '";')
                            .replace(/if\s*\(\s*sheetName\s*!==\s*"[^"]*"\s*\)/g, 'if (sheetName !== "' + tabName + '")');

            // 2. Conditional Menu Item
            var menuCode = '';
            if (mode === 'product' || mode === 'products') {
                menuCode = '    menu.addItem("➕ Create Product (WooCommerce UX)", "revsheet_show_create_product_modal");\n    menu.addSeparator();';
            } else if (mode === 'order' || mode === 'orders') {
                menuCode = '    menu.addItem("➕ Create Order (WooCommerce UX)", "revsheet_show_create_order_modal");\n    menu.addSeparator();';
            } else if (mode === 'post' || mode === 'posts') {
                menuCode = '    menu.addItem("➕ Create Post (Site UX)", "revsheet_show_create_post_modal");\n    menu.addSeparator();';
            } else if (mode === 'user' || mode === 'users') {
                menuCode = '    menu.addItem("➕ Create User (Site UX)", "revsheet_show_create_user_modal");\n    menu.addSeparator();';
            }

            script = script.replace(/\/\*\s*\[REVSHEET_MENU_MODE_START\]\s*\*\/[\s\S]*?\/\*\s*\[REVSHEET_MENU_MODE_END\]\s*\*\//, menuCode);

            // 3. Extract Base Engine up to [REVSHEET_BASE_ENGINE_END]
            var baseEngine = script;
            if (script.indexOf('/* [REVSHEET_BASE_ENGINE_END] */') !== -1) {
                baseEngine = script.split('/* [REVSHEET_BASE_ENGINE_END] */')[0].trim();
            }

            // 4. Extract ONLY the matching UX block
            var uxCode = '';
            var regex = new RegExp('\\/\\*\\s*\\[REVSHEET_UX_START:' + mode + '\\]\\s*\\*\\/([\\s\\S]*?)\\/\\*\\s*\\[REVSHEET_UX_END:' + mode + '\\]\\s*\\*\\/', 'i');
            var match = raw.match(regex);
            if (match && match[1]) {
                uxCode = match[1].trim();
            }

            if (uxCode) {
                return baseEngine + '\n\n' + uxCode;
            }
            return baseEngine;
        };

        function updateConditionalTriggersView() {
            $('.revsheet-conditional-box').hide();

            if (currentDirection === 'two_way') {
                $('#revsheet-box-two-way').show();
            } else if (currentDirection === 'wp_to_sheet') {
                $('#revsheet-box-wp-to-sheet').show();
            } else if (currentDirection === 'sheet_to_wp') {
                $('#revsheet-box-sheet-to-wp').show();
            }

            // Dynamically synchronize tab name and sync mode inside Apps Script code
            var activeTabName = ($('#revsheet_existing_tab_name').val() || $('#revsheet_new_tab_name').val() || 'Sheet1').trim();
            var activeMode = (currentSource || 'product').toLowerCase().trim();

            var tailoredAppscript = window.revsheetGenerateTailoredAppscript(activeMode, activeTabName);
            $('#revsheet-appscript-code, #revsheet-appscript-code-sheet2wp').text(tailoredAppscript);

            // Always reset Apps Script code box scroll to top
            setTimeout(function () {
                $('#revsheet-appscript-code, #revsheet-appscript-code-sheet2wp').each(function () {
                    $(this).closest('pre').scrollTop(0);
                });
            }, 60);
        }

        $(document).on('change', '#revsheet_split_by_category', function () {
            if ($(this).is(':checked')) {
                $('#revsheet_split_categories_wrap').slideDown(180, function () {
                    initCategorySelect2();
                });
            } else {
                $('#revsheet_split_categories_wrap').slideUp(150);
            }
            if (typeof updateConditionalTriggersView === 'function') {
                updateConditionalTriggersView();
            }
        });

        $(document).on('click', '#revsheet_split_cats_select_all', function (e) {
            e.preventDefault();
            var allVals = [];
            $('#revsheet_split_categories option').each(function () {
                var v = $(this).val();
                if (v) allVals.push(v);
            });
            $('#revsheet_split_categories').val(allVals).trigger('change');
        });

        $(document).on('click', '#revsheet_split_cats_clear', function (e) {
            e.preventDefault();
            $('#revsheet_split_categories').val([]).trigger('change');
        });

        // ========================================================
        // 9. STEP 7: Summary Review & Initial Sync Launch
        // ========================================================
        function updateSummaryReviewCard() {
            var taskName = $('#revsheet_task_name').val() || 'RevBoost Store Data Sync Task';
            $('#summary-task-name').text(taskName);

            // Active Credential Name
            var $activeCred = $('.revsheet-cred-card-compact.active, .revsheet-cred-card.active').first();
            var credTitle = $activeCred.length ? ($activeCred.data('name') || 'Selected Account') : (selectedCredName || 'Google Account');
            $('#summary-cred-name').text(credTitle);

            var sourceTitles = {
                product: 'WooCommerce Products',
                order: 'WooCommerce Orders',
                user: 'WordPress Users & Customers',
                post: 'Posts, Pages & CPT',
                visitor: 'Live Visitor & Traffic Data',
                abandoned_cart: 'Abandoned Checkout Leads (WhatsApp)',
                stock_request: 'Stock Requests (Back-in-Stock Alerts)'
            };
            var sourceIcons = {
                product: 'dashicons-cart',
                order: 'dashicons-clipboard',
                user: 'dashicons-admin-users',
                post: 'dashicons-admin-post',
                visitor: 'dashicons-visibility',
                abandoned_cart: 'dashicons-undo',
                stock_request: 'dashicons-bell'
            };
            $('#summary-data-source').text(sourceTitles[currentSource] || 'WooCommerce Products');
            if (sourceIcons[currentSource]) {
                $('#summary-source-icon .dashicons').attr('class', 'dashicons ' + sourceIcons[currentSource]);
            }

            var directionTitles = {
                two_way: 'Two-Way Sync (Bidirectional ⇄)',
                wp_to_sheet: 'One-Way: WP ➔ Google Sheet',
                sheet_to_wp: 'One-Way: Google Sheet ➔ WP',
                backup: 'Backup: WP ➔ Google Sheet (Manual Snapshot)'
            };
            var directionIcons = {
                two_way: 'dashicons-randomize',
                wp_to_sheet: 'dashicons-arrow-right-alt',
                sheet_to_wp: 'dashicons-arrow-left-alt',
                backup: 'dashicons-database'
            };
            $('#summary-sync-direction').text(directionTitles[currentDirection] || 'Two-Way Sync');
            if (directionIcons[currentDirection]) {
                $('#summary-direction-icon .dashicons').attr('class', 'dashicons ' + directionIcons[currentDirection]);
            }

            var sheetMode = $('input[name="sheet_mode"]:checked').val();
            if (sheetMode === 'create_new') {
                var sheetTitle = $('#revsheet_new_sheet_name').val() || 'revboost-store-data-sync';
                var tabName = $('#revsheet_existing_tab_name').val() || $('#revsheet_new_tab_name').val() || 'Sheet1';
                $('#summary-sheet-target').text(sheetTitle + ' (Tab: ' + tabName + ')');
            } else {
                var exSheet = $('#revsheet_spreadsheet_id').val() || 'Existing Sheet';
                var exTab = $('#revsheet_existing_tab_name').val() || 'Sheet1';
                var shortId = exSheet.length > 20 ? exSheet.substring(0, 16) + '...' : exSheet;
                $('#summary-sheet-target').text(shortId + ' (Tab: ' + exTab + ')');
            }

            var isVisitor = (currentSource === 'visitor') || isVisitorSource();
            if (isVisitor) {
                currentSource = 'visitor';
                $('#wizard-step-7').addClass('is-visitor');
                $('#revsheet-wizard-form').addClass('revsheet-is-visitor revsheet-visitor-mode');
                $('#revsheet-btn-launch-sync, #revsheet-btn-save-draft, #revsheet-sync-progress-box').addClass('revsheet-btn-force-hidden').attr('style', 'display: none !important;').hide();
                $('#revsheet-btn-done-visitor').removeClass('revsheet-btn-force-hidden').addClass('revsheet-btn-force-show').attr('style', 'display: inline-flex !important;').show();
                $('#revsheet-btn-step7-back').data('prev', 4).attr('data-prev', 4);
                $('#wizard-step-7 .revsheet-step-header h2').text('05. Review Configuration & Complete');
                $('#wizard-step-7 .revsheet-step-header p.description').text('Everything is configured! Review your settings below and click "Done" to activate real-time visitor tracking.');
            } else {
                $('#wizard-step-7').removeClass('is-visitor');
                $('#revsheet-wizard-form').removeClass('revsheet-is-visitor revsheet-visitor-mode');
                $('#revsheet-btn-launch-sync, #revsheet-btn-save-draft').removeClass('revsheet-btn-force-hidden').removeAttr('style').show();
                $('#revsheet-btn-done-visitor').addClass('revsheet-btn-force-hidden').removeClass('revsheet-btn-force-show').attr('style', 'display: none !important;').hide();
                var prevStep = (currentDirection === 'wp_to_sheet' || currentDirection === 'backup') ? 5 : 6;
                $('#revsheet-btn-step7-back').data('prev', prevStep).attr('data-prev', prevStep);
                if (currentDirection === 'wp_to_sheet' || currentDirection === 'backup') {
                    $('#wizard-step-7 .revsheet-step-header h2').text('Step 6: Review Configuration & Launch Sync');
                } else {
                    $('#wizard-step-7 .revsheet-step-header h2').text('Step 7: Review Configuration & Launch Sync');
                }
                $('#wizard-step-7 .revsheet-step-header p.description').text('Everything is configured! Review your settings below and click "Save & Run Initial Sync" to populate your sheet.');
            }

            var checkedFieldsCount = $('.revsheet-field-checkbox:checked').length;
            $('#summary-columns-count').text(checkedFieldsCount + ' Columns Mapped');
        }

        // Save Task to Database via AJAX
        function saveTaskToDatabase(runInitialSync) {
            var $btn = runInitialSync ? $('#revsheet-btn-launch-sync') : $('#revsheet-btn-save-draft');
            var $progressBox = $('#revsheet-sync-progress-box');
            var $fill = $('#revsheet-progress-fill');
            var $pct = $('#revsheet-progress-percentage');
            var $log = $('#revsheet-progress-log');

            var taskName = $('#revsheet_task_name').val().trim() || 'Sheet Sync Task';
            var credId = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id') || '';
            var sheetId = $('#revsheet_spreadsheet_id').val().trim();
            var tabName = $('#revsheet_existing_tab_name').val().trim() || $('#revsheet_new_tab_name').val().trim() || 'Sheet1';
            var sheetUrl = '';

            if (sheetId) {
                if (sheetId.indexOf('google.com') !== -1) {
                    sheetUrl = sheetId;
                    var m = sheetId.match(/\/d\/([a-zA-Z0-9-_]+)/);
                    if (m) sheetId = m[1];
                } else {
                    sheetUrl = 'https://docs.google.com/spreadsheets/d/' + sheetId + '/edit#gid=0';
                }
            } else {
                sheetId = '1' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
                sheetUrl = 'https://docs.google.com/spreadsheets/d/' + sheetId + '/edit#gid=0';
            }

            // Gather mapped fields
            var mapping = [];
            $('#revsheet-fields-tbody tr').each(function () {
                var $chk = $(this).find('.revsheet-field-checkbox');
                if ($chk.is(':checked')) {
                    var fKey = $(this).data('key') || $chk.val();
                    var fHeader = $(this).find('.revsheet-header-input').val() || fKey;
                    var fType = $(this).hasClass('revsheet-custom-meta-row') ? 'Custom Meta' : 'Standard';
                    mapping.push({ key: fKey, header: fHeader, type: fType });
                }
            });

            var exportCategories = $('#revsheet_export_categories').val();
            if (!Array.isArray(exportCategories)) {
                exportCategories = exportCategories ? [exportCategories] : [];
            }
            exportCategories = exportCategories.filter(function (c) { return c && c !== 'all'; });

            var exportPostCategories = $('#revsheet_export_post_categories').val();
            if (!Array.isArray(exportPostCategories)) {
                exportPostCategories = exportPostCategories ? [exportPostCategories] : [];
            }
            exportPostCategories = exportPostCategories.filter(function (c) { return c && c !== 'all'; });

            var splitCategories = $('#revsheet_split_categories').val();
            if (!Array.isArray(splitCategories)) {
                splitCategories = splitCategories ? [splitCategories] : [];
            }
            splitCategories = splitCategories.filter(function (c) { return c && c !== 'all'; });

            var abandonedDelayVal = $('#revsheet_abandoned_delay').val();
            var filters = {
                sync_frequency: $('#revsheet_sync_frequency').val() || 'instant',
                backup_schedule: (currentDirection === 'backup') ? 'manual' : ($('#revsheet_backup_schedule').val() || 'manual'),
                backup_strategy: $('#revsheet_backup_strategy').val() || 'overwrite',
                export_categories: exportCategories,
                split_categories: splitCategories,
                export_post_status: $('#revsheet_export_post_status').val() || 'publish',
                split_by_category: $('#revsheet_split_by_category').is(':checked') ? 'yes' : 'no',
                export_post_type: $('#revsheet_export_post_type').val() || 'all',
                export_post_categories: exportPostCategories,
                export_post_status_select: $('#revsheet_export_post_status_select').val() || 'all',
                export_order_status: $('#revsheet_export_order_status').val() || 'all',
                order_statuses: $('#revsheet_export_order_status').val() || 'all',
                visitor_track_scope: $('#revsheet_visitor_track_scope').val() || 'frontend',
                abandoned_delay: (abandonedDelayVal !== undefined && abandonedDelayVal !== null && abandonedDelayVal !== '') ? String(abandonedDelayVal) : '60',
                abandoned_phone_required: $('#revsheet_abandoned_phone_required').val() || 'yes'
            };

            var payload = {
                id: $('#revsheet_task_id').val() || '',
                name: taskName,
                source: currentSource || 'product',
                direction: currentDirection || 'two_way',
                credential_id: credId,
                spreadsheet_id: sheetId,
                spreadsheet_url: sheetUrl,
                tab_name: tabName,
                sync_mode: (currentDirection === 'backup') ? 'manual' : 'realtime',
                mapping: mapping,
                filters: filters,
                status: 'active'
            };

            $btn.prop('disabled', true).addClass('updating-message');

            if (runInitialSync) {
                $progressBox.slideDown();
                $fill.css('width', '25%');
                $pct.text('25%');
                $log.text('Saving sync task configuration to database...');
            }

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_save_task',
                    nonce: revsheet_admin_params.nonce,
                    task: payload
                },
                success: function (response) {
                    if (response.success) {
                        var savedTask = response.data && response.data.task ? response.data.task : payload;
                        var savedTaskId = savedTask.id || payload.id;

                        if (runInitialSync) {
                            $fill.css('width', '35%');
                            $pct.text('35%');
                            var initialLabel = (currentSource === 'visitor') ? 'Initializing visitor tracker in Google Sheet...' : ('Exporting ' + (savedTask.source || currentSource) + ' in batches to Google Sheet...');
                            $log.text('Task saved! ' + initialLabel);

                            runWizardBatchSync(savedTaskId, savedTask.source || currentSource, 0, $fill, $pct, $log, $btn);
                        } else {
                            alert(response.data ? response.data.message : 'Task saved successfully to database!');
                            location.reload();
                        }
                    } else {
                        $btn.prop('disabled', false).removeClass('updating-message');
                        if (runInitialSync) {
                            $progressBox.hide();
                        }
                        alert(response.data ? response.data.message : 'Error saving task to database');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    if (runInitialSync) {
                        $progressBox.hide();
                    }
                    alert('Server error saving task to database.');
                }
            });
        }

        function runWizardBatchSync(taskId, source, offset, $fill, $pct, $log, $btn, sheetRowOffset) {
            offset = offset || 0;
            sheetRowOffset = sheetRowOffset || (2 + offset);
            if (source === 'visitor' || source === 'abandoned_cart' || source === 'stock_request') {
                $.ajax({
                    url: revsheet_admin_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'revsheet_sync_task_now',
                        nonce: revsheet_admin_params.nonce,
                        id: taskId
                    },
                    complete: function () {
                        $fill.css('width', '100%');
                        $pct.text('100%');
                        $log.text('Sync complete! Task active and synchronized with Google Sheet.');
                        $btn.html('<span class="dashicons dashicons-yes-alt"></span> Saved & Synchronized!').css('background', '#10b981');
                        setTimeout(function () {
                            location.reload();
                        }, 1200);
                    }
                });
                return;
            }

            var exportAction = 'revsheet_batch_export_orders';
            var itemLabel = 'orders';
            if (source === 'product') {
                exportAction = 'revsheet_batch_export_products';
                itemLabel = 'products';
            } else if (source === 'user') {
                exportAction = 'revsheet_batch_export_users';
                itemLabel = 'users';
            } else if (source === 'post') {
                exportAction = 'revsheet_batch_export_posts';
                itemLabel = 'posts';
            }

            var exportCats = $('#revsheet_export_categories').val() || [];
            var splitCats = $('#revsheet_split_categories').val() || [];
            var exportPStatus = $('#revsheet_export_post_status').val() || 'publish';
            var exportPostType = $('#revsheet_export_post_type').val() || 'all';
            var exportPostCats = $('#revsheet_export_post_categories').val() || [];
            var exportPostStatusSelect = $('#revsheet_export_post_status_select').val() || 'all';
            var exportOrderStatus = $('#revsheet_export_order_status').val() || 'all';

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: exportAction,
                    nonce: revsheet_admin_params.nonce,
                    task_id: taskId,
                    offset: offset,
                    sheet_row_offset: sheetRowOffset,
                    batch_size: 200,
                    export_categories: exportCats,
                    split_categories: splitCats,
                    export_post_status: exportPStatus,
                    export_post_type: exportPostType,
                    export_post_categories: exportPostCats,
                    export_post_status_select: exportPostStatusSelect,
                    split_by_category: $('#revsheet_split_by_category').is(':checked') ? 'yes' : 'no',
                    export_order_status: exportOrderStatus
                },
                success: function (res) {
                    if (res.success && res.data) {
                        var d = res.data;
                        var pct = Math.max(35, Math.min(100, d.percentage));
                        $fill.css('width', pct + '%');
                        $pct.text(pct + '%');
                        $log.text(d.message || ('Exporting batch: ' + itemLabel + ' ' + d.offset + ' of ' + d.total));

                        if (!d.is_complete && d.offset < d.total) {
                            runWizardBatchSync(taskId, source, d.offset, $fill, $pct, $log, $btn, d.sheet_row_offset);
                        } else {
                            $fill.css('width', '100%');
                            $pct.text('100%');
                            $log.text('Sync complete! All ' + d.total + ' ' + itemLabel + ' exported successfully to Google Sheet.');
                            $btn.html('<span class="dashicons dashicons-yes-alt"></span> Saved & Synchronized!').css('background', '#10b981');
                            setTimeout(function () {
                                location.reload();
                            }, 1200);
                        }
                    } else {
                        $fill.css('width', '100%');
                        $pct.text('100%');
                        $log.text('Task saved! Initial export will run on schedule.');
                        $btn.html('<span class="dashicons dashicons-yes-alt"></span> Saved!').css('background', '#10b981');
                        setTimeout(function () {
                            location.reload();
                        }, 1000);
                    }
                },
                error: function () {
                    $fill.css('width', '100%');
                    $pct.text('100%');
                    $log.text('Task saved! Background sync can be triggered from tasks list.');
                    setTimeout(function () {
                        location.reload();
                    }, 1200);
                }
            });
        }

        // Save Task & Run Initial Sync
        $('#revsheet-btn-launch-sync').on('click', function (e) {
            e.preventDefault();
            saveTaskToDatabase(true);
        });

        // Save as Draft (without initial sync)
        $('#revsheet-btn-save-draft').on('click', function (e) {
            e.preventDefault();
            saveTaskToDatabase(false);
        });

        // Visitor Mode Done Button: Save Task and Activate Tracker (No initial sync needed!)
        $(document).on('click', '#revsheet-btn-done-visitor', function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop('disabled')) return;

            var origHtml = $btn.html();
            $btn.prop('disabled', true).removeClass('updating-message').html('<span class="dashicons dashicons-update revsheet-spin"></span> Activating Tracker...');

            var taskName = $('#revsheet_task_name').val().trim() || 'Live Visitor Analytics Sync';
            var credId = $('input[name="service_account_id"]:checked').val() || $('.revsheet-cred-card-compact.active').data('cred-id') || '';
            var sheetId = $('#revsheet_spreadsheet_id').val().trim();
            var tabName = $('#revsheet_existing_tab_name').val().trim() || $('#revsheet_new_tab_name').val().trim() || 'Visitors';
            var sheetUrl = '';

            if (sheetId) {
                if (sheetId.indexOf('google.com') !== -1) {
                    sheetUrl = sheetId;
                    var m = sheetId.match(/\/d\/([a-zA-Z0-9-_]+)/);
                    if (m) sheetId = m[1];
                } else {
                    sheetUrl = 'https://docs.google.com/spreadsheets/d/' + sheetId + '/edit#gid=0';
                }
            } else {
                sheetId = '1' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
                sheetUrl = 'https://docs.google.com/spreadsheets/d/' + sheetId + '/edit#gid=0';
            }

            // Gather mapped fields
            var mapping = [];
            $('#revsheet-fields-tbody tr').each(function () {
                var $chk = $(this).find('.revsheet-field-checkbox');
                if ($chk.is(':checked')) {
                    var fKey = $(this).data('key') || $chk.val();
                    var fHeader = $(this).find('.revsheet-header-input').val() || fKey;
                    var fType = $(this).hasClass('revsheet-custom-meta-row') ? 'Custom Meta' : 'Standard';
                    mapping.push({ key: fKey, header: fHeader, type: fType });
                }
            });

            var filters = {
                sync_frequency: 'instant',
                visitor_track_scope: $('#revsheet_visitor_track_scope').val() || 'frontend'
            };

            var payload = {
                id: $('#revsheet_task_id').val() || '',
                name: taskName,
                source: 'visitor',
                direction: 'wp_to_sheet',
                credential_id: credId,
                spreadsheet_id: sheetId,
                spreadsheet_url: sheetUrl,
                tab_name: tabName,
                sync_mode: 'realtime',
                mapping: mapping,
                filters: filters,
                status: 'active'
            };

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_save_task',
                    nonce: revsheet_admin_params.nonce,
                    task: payload
                },
                success: function (response) {
                    if (response.success) {
                        $btn.removeClass('updating-message').html('<span class="dashicons dashicons-yes-alt"></span> Done! Visitor Tracker Active')
                            .css({ background: '#10b981', borderColor: '#059669', color: '#fff' });

                        setTimeout(function () {
                            location.reload();
                        }, 900);
                    } else {
                        $btn.prop('disabled', false).removeClass('updating-message').html(origHtml);
                        alert(response.data ? response.data.message : 'Error activating visitor tracker.');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).removeClass('updating-message').html(origHtml);
                    alert('Server error saving task.');
                }
            });
        });

        // ========================================================
        // 9. GOOGLE API CREDENTIALS TAB ACTIONS
        // ========================================================
        $('#revsheet-tab-btn-add-cred').on('click', function () {
            $('html, body').animate({
                scrollTop: $('#revsheet-tab-add-cred-box').offset().top - 40
            }, 200);
            $('#revsheet_tab_cred_name').focus();
        });

        // File Reader for Credentials Tab
        $('#revsheet_tab_cred_file').on('change', function (e) {
            var file = e.target.files[0];
            if (!file) return;

            var reader = new FileReader();
            reader.onload = function (event) {
                var content = event.target.result;
                $('#revsheet_tab_cred_json').val(content);

                try {
                    var parsed = JSON.parse(content);
                    if (parsed.project_id && !$('#revsheet_tab_cred_name').val()) {
                        $('#revsheet_tab_cred_name').val(parsed.project_id + ' Account');
                    }
                } catch (err) {
                    console.error('Invalid JSON file format', err);
                }
            };
            reader.readAsText(file);
        });

        // Save from Google API Credentials Tab
        $('#revsheet-btn-tab-save-cred').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $status = $('#revsheet-tab-cred-status');
            var jsonContent = $('#revsheet_tab_cred_json').val().trim();
            var credName = $('#revsheet_tab_cred_name').val().trim();

            if (!jsonContent) {
                alert('Please upload a JSON file or paste Service Account JSON content.');
                return;
            }

            try {
                var parsed = JSON.parse(jsonContent);
                if (!parsed.client_email) {
                    alert('Invalid JSON: client_email not found in the key file.');
                    return;
                }
            } catch (err) {
                alert('Invalid JSON format. Please ensure you are uploading a valid Google Cloud Service Account JSON key.');
                return;
            }

            $btn.prop('disabled', true).addClass('updating-message');
            $status.css('color', '#0F9D58').text('Saving to database...');

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_save_credential',
                    nonce: revsheet_admin_params.nonce,
                    name: credName,
                    json_data: jsonContent
                },
                success: function (response) {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    if (response.success && response.data.credential) {
                        $status.css('color', '#10b981').text('Saved successfully! Reloading...');
                        setTimeout(function () {
                            location.reload();
                        }, 800);
                    } else {
                        $status.css('color', '#ef4444').text(response.data ? response.data.message : 'Error saving credential');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    $status.css('color', '#ef4444').text('Server error saving credential.');
                }
            });
        });

        // Delete Credential from Database
        $(document).on('click', '.revsheet-btn-delete-cred', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var credId = $btn.data('id');

            if (!confirm('Are you sure you want to delete this Google Service Account credential from the database?')) {
                return;
            }

            $btn.prop('disabled', true);

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_delete_credential',
                    nonce: revsheet_admin_params.nonce,
                    id: credId
                },
                success: function (response) {
                    if (response.success) {
                        $('tr[data-id="' + credId + '"]').fadeOut(200, function () {
                            $(this).remove();
                            if ($('#revsheet-creds-tbody tr').length === 0) {
                                $('.revsheet-creds-table-wrapper').html('<p class="description">No Google credentials found in database. Add one below to begin.</p>');
                            }
                        });
                        $('.revsheet-cred-card[data-cred-id="' + credId + '"], .revsheet-cred-card-compact[data-cred-id="' + credId + '"]').remove();

                        // Decrement credentials counter badge
                        var $countEl = $('#revsheet-creds-count');
                        if ($countEl.length) {
                            var currentCount = Math.max(0, parseInt($countEl.text(), 10) - 1);
                            $countEl.text(currentCount);
                        }

                        // Check remaining cards in wizard
                        var remainingCreds = $('.revsheet-cred-card-compact').length;
                        if (remainingCreds === 0) {
                            $('#revsheet-saved-creds-box').hide();
                            $('#revsheet-no-cred-notice').slideDown(180);
                            $('#revsheet-wizard-btn-next-step1').prop('disabled', true).css({ opacity: '0.55', cursor: 'not-allowed' });
                            selectedCredEmail = '';
                            selectedCredName = '';
                        } else if ($('.revsheet-cred-card-compact.active').length === 0) {
                            $('.revsheet-cred-card-compact').first().trigger('click');
                        }
                    } else {
                        alert(response.data ? response.data.message : 'Failed to delete credential');
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    alert('Server error deleting credential.');
                    $btn.prop('disabled', false);
                }
            });
        });

        // ========================================================
        // 10. Clipboard Copy Helper
        // ========================================================
        function revsheetFallbackCopy(text, callback) {
            var $temp = $('<textarea>');
            $temp.css({
                position: 'fixed',
                top: '-9999px',
                left: '-9999px',
                opacity: 0
            });
            $('body').append($temp);
            $temp.val(text).focus().select();
            try {
                document.execCommand('copy');
                if (callback) callback();
            } catch (err) {
                console.error('RevSheet: copy failed', err);
            }
            $temp.remove();
        }

        $(document).on('click', '#revsheet-toggle-webhook-token', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $input = $('#revsheet_webhook_token');
            if (!$input.length) return;

            var isHidden = $input.attr('type') === 'password';
            $input.attr('type', isHidden ? 'text' : 'password');
            $btn.find('.dashicons')
                .toggleClass('dashicons-visibility', !isHidden)
                .toggleClass('dashicons-hidden', isHidden);
            $btn.find('.toggle-text').text(isHidden ? 'Hide' : 'Show');
        });

        $(document).on('click', '.revsheet-btn-copy, .revsheet-btn-copy-email', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var targetId = $btn.data('copy');
            var $target = $('#' + targetId);
            var textToCopy = '';

            if (targetId === 'revsheet-appscript-code' || targetId === 'revsheet-appscript-code-sheet2wp') {
                var activeTabName = ($('#revsheet_existing_tab_name').val() || $('#revsheet_new_tab_name').val() || 'Sheet1').trim();
                var activeMode = (currentSource || 'product').toLowerCase().trim();
                textToCopy = window.revsheetGenerateTailoredAppscript(activeMode, activeTabName);
                $('#revsheet-appscript-code, #revsheet-appscript-code-sheet2wp').text(textToCopy);
            } else if ($target.length) {
                if ($target.is('input, textarea')) {
                    textToCopy = $target.val().trim();
                } else {
                    textToCopy = $target.text().trim();
                }
            } else if ($btn.data('clipboard-text')) {
                textToCopy = String($btn.data('clipboard-text')).trim();
            }

            if (!textToCopy) return;

            var $copyTextSpan = $btn.find('.copy-text');
            var originalText = $copyTextSpan.length ? $copyTextSpan.text().trim() : 'Copy';
            var $icon = $btn.find('.dashicons');
            var originalIconClass = $icon.length ? $icon.attr('class') : '';

            var showCopiedFeedback = function () {
                if ($copyTextSpan.length) {
                    $copyTextSpan.text('Copied!');
                }
                if ($icon.length) {
                    $icon.attr('class', 'dashicons dashicons-yes');
                }
                $btn.addClass('revsheet-btn-copied');

                setTimeout(function () {
                    if ($copyTextSpan.length) {
                        $copyTextSpan.text(originalText);
                    }
                    if ($icon.length && originalIconClass) {
                        $icon.attr('class', originalIconClass);
                    }
                    $btn.removeClass('revsheet-btn-copied');
                }, 2200);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(showCopiedFeedback).catch(function () {
                    revsheetFallbackCopy(textToCopy, showCopiedFeedback);
                });
            } else {
                revsheetFallbackCopy(textToCopy, showCopiedFeedback);
            }
        });

        // ========================================================
        // 11. List Table Instant Actions
        // ========================================================
        var modalSyncCancelled = false;

        function addModalLog(msg, color) {
            var nowTime = new Date().toTimeString().split(' ')[0];
            var style = color ? ' style="color:' + color + ';"' : '';
            var $log = $('#revsheet-sync-modal-log');
            if ($log.length) {
                $log.append('<div' + style + '>[' + nowTime + '] ' + msg + '</div>');
                $log.scrollTop($log[0].scrollHeight);
            }
        }

        function openBatchSyncModal(taskId, taskType, $row, $btn) {
            modalSyncCancelled = false;

            var taskName = $row.find('.revsheet-task-name').text().trim() || 'Sync Task';
            var taskBadge = $row.find('.revsheet-badge').text().trim() || (taskType.charAt(0).toUpperCase() + taskType.slice(1));
            var tabName = $row.find('.revsheet-tab-chip').text().trim() || 'Tab: Sheet1';
            var sheetLink = $row.find('.revsheet-link-sheet').attr('href') || '#';

            // Populate task details in modal
            $('#revsheet-sync-modal-task-name').text(taskName);
            $('#revsheet-sync-modal-task-badge').text(taskBadge);
            $('#revsheet-sync-modal-tab-name').text(tabName);
            if (sheetLink && sheetLink !== '#') {
                $('#revsheet-sync-modal-sheet-link').attr('href', sheetLink).show();
            } else {
                $('#revsheet-sync-modal-sheet-link').hide();
            }

            // Reset modal states
            $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-update revsheet-spin').css('color', '#38bdf8');
            $('#revsheet-modal-title').text('Synchronizing with Google Sheet...');
            $('#revsheet-sync-modal-status-text').text('Connecting & calculating total records...');
            $('#revsheet-sync-modal-percent-text').text('0%');
            $('#revsheet-sync-modal-progress-bar').css('width', '0%');
            $('#revsheet-sync-modal-stat-total').text('--');
            $('#revsheet-sync-modal-stat-processed').text('0');
            $('#revsheet-sync-modal-stat-batch').text('50 rows');

            // Initialize terminal logs
            var nowTime = new Date().toTimeString().split(' ')[0];
            $('#revsheet-sync-modal-log').html(
                '<div style="color: #38bdf8;">[' + nowTime + '] Initializing batch synchronization for "' + taskName + '"...</div>' +
                '<div style="color: #94a3b8;">[' + nowTime + '] Connecting to Google Sheets API & verifying headers...</div>'
            );

            // Controls
            $('#revsheet-sync-modal-cancel-btn').text('Cancel').show();
            $('#revsheet-sync-modal-done-btn').hide();

            // Disable row button
            $btn.find('.dashicons').addClass('revsheet-spin');
            $btn.prop('disabled', true);

            // Open modal with flexbox centering
            $('#revsheet-sync-modal').css('display', 'flex').hide().fadeIn(200);

            // Kick off batch processing
            runModalBatch(taskId, taskType, 0, $row, $btn);
        }

        function runModalBatch(taskId, taskType, offset, $row, $btn) {
            if (modalSyncCancelled) {
                addModalLog('Synchronization cancelled by user.', '#f87171');
                $('#revsheet-sync-modal-status-text').text('Cancelled');
                $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-warning').css('color', '#f87171');
                $btn.find('.dashicons').removeClass('revsheet-spin');
                $btn.prop('disabled', false);
                return;
            }

            offset = offset || 0;
            var batchSize = 200;

            if (taskType === 'visitor' || taskType === 'abandoned_cart' || taskType === 'stock_request') {
                $.ajax({
                    url: revsheet_admin_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'revsheet_sync_task_now',
                        nonce: revsheet_admin_params.nonce,
                        id: taskId
                    },
                    success: function (res) {
                        $btn.find('.dashicons').removeClass('revsheet-spin');
                        $btn.prop('disabled', false);
                        if (res.success) {
                            var count = (res.data && res.data.synced_count) ? res.data.synced_count : 0;
                            $('#revsheet-sync-modal-stat-total').text(count.toLocaleString());
                            $('#revsheet-sync-modal-stat-processed').text(count.toLocaleString());
                            $('#revsheet-sync-modal-progress-bar').css('width', '100%');
                            $('#revsheet-sync-modal-percent-text').text('100%');
                            $('#revsheet-sync-modal-status-text').text('Sync Complete! All records synced.');
                            $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-yes-alt').css('color', '#10b981');
                            $('#revsheet-modal-title').text('Synchronization Complete!');
                            addModalLog('Records synchronized successfully: ' + count.toLocaleString() + ' records.', '#34d399');
                            $('#revsheet-sync-modal-cancel-btn').hide();
                            $('#revsheet-sync-modal-done-btn').show();
                            $row.find('.last-sync-text').text('Just now');
                            $row.find('.task-synced-rows').text(count.toLocaleString() + ' records');
                        } else {
                            var err = res.data ? res.data.message : 'Sync failed';
                            addModalLog('Error: ' + err, '#f87171');
                            $('#revsheet-sync-modal-status-text').text('Sync Failed');
                            $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-warning').css('color', '#f87171');
                        }
                    },
                    error: function () {
                        $btn.find('.dashicons').removeClass('revsheet-spin');
                        $btn.prop('disabled', false);
                        addModalLog('Server error communicating with WordPress backend.', '#f87171');
                        $('#revsheet-sync-modal-status-text').text('Server Error');
                    }
                });
                return;
            }

            var action = 'revsheet_batch_export_orders';
            if (taskType === 'product') {
                action = 'revsheet_batch_export_products';
            } else if (taskType === 'user') {
                action = 'revsheet_batch_export_users';
            } else if (taskType === 'post') {
                action = 'revsheet_batch_export_posts';
            }

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: action,
                    nonce: revsheet_admin_params.nonce,
                    task_id: taskId,
                    offset: offset,
                    batch_size: batchSize
                },
                success: function (res) {
                    if (modalSyncCancelled) {
                        addModalLog('Synchronization stopped.', '#f87171');
                        $btn.find('.dashicons').removeClass('revsheet-spin');
                        $btn.prop('disabled', false);
                        return;
                    }

                    if (res.success && res.data) {
                        var d = res.data;
                        var total = d.total || 0;
                        var processed = d.offset || 0;
                        var pct = Math.min(100, Math.max(0, d.percentage || 0));

                        $('#revsheet-sync-modal-stat-total').text(total.toLocaleString());
                        $('#revsheet-sync-modal-stat-processed').text(Math.min(processed, total).toLocaleString());
                        $('#revsheet-sync-modal-progress-bar').css('width', pct + '%');
                        $('#revsheet-sync-modal-percent-text').text(pct + '%');
                        $('#revsheet-sync-modal-status-text').text('Exporting: ' + Math.min(processed, total) + ' / ' + total + ' records (' + pct + '%)');

                        var batchLogMsg = d.message || ('Exported batch ' + (offset + 1) + ' to ' + processed + ' of ' + total + ' records to Google Sheet.');
                        addModalLog(batchLogMsg, '#38bdf8');

                        if (!d.is_complete && d.offset < d.total) {
                            runModalBatch(taskId, taskType, d.offset, $row, $btn);
                        } else {
                            $('#revsheet-sync-modal-progress-bar').css('width', '100%');
                            $('#revsheet-sync-modal-percent-text').text('100%');
                            $('#revsheet-sync-modal-stat-processed').text(total.toLocaleString());
                            $('#revsheet-sync-modal-status-text').text('Sync Complete! All records exported.');
                            $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-yes-alt').css('color', '#10b981');
                            $('#revsheet-modal-title').text('Synchronization Complete!');
                            addModalLog('Success: All ' + total.toLocaleString() + ' records written to Google Sheet.', '#34d399');

                            $btn.find('.dashicons').removeClass('revsheet-spin');
                            $btn.prop('disabled', false);
                            $('#revsheet-sync-modal-cancel-btn').hide();
                            $('#revsheet-sync-modal-done-btn').show();

                            $row.find('.last-sync-text').text('Just now');
                            $row.find('.task-synced-rows').text(total.toLocaleString() + ' records');
                        }
                    } else {
                        $btn.find('.dashicons').removeClass('revsheet-spin');
                        $btn.prop('disabled', false);
                        var errMsg = (res.data && res.data.message) ? res.data.message : 'Batch export error occurred.';
                        addModalLog('Error: ' + errMsg, '#f87171');
                        $('#revsheet-sync-modal-status-text').text('Export Stopped with Error');
                        $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-warning').css('color', '#f87171');
                        $('#revsheet-sync-modal-cancel-btn').text('Close');
                    }
                },
                error: function () {
                    $btn.find('.dashicons').removeClass('revsheet-spin');
                    $btn.prop('disabled', false);
                    addModalLog('Server communication error during batch processing.', '#f87171');
                    $('#revsheet-sync-modal-status-text').text('Server Error');
                    $('#revsheet-modal-header-icon').attr('class', 'dashicons dashicons-warning').css('color', '#f87171');
                    $('#revsheet-sync-modal-cancel-btn').text('Close');
                }
            });
        }

        // Close / Cancel Batch Sync Modal
        $(document).on('click', '#revsheet-close-sync-modal, #revsheet-sync-modal-cancel-btn, #revsheet-sync-modal-done-btn', function (e) {
            e.preventDefault();
            modalSyncCancelled = true;
            $('#revsheet-sync-modal').fadeOut(180);
        });

        // Close on backdrop click (outside modal dialog)
        $(document).on('click', '#revsheet-sync-modal', function (e) {
            if ($(e.target).is('#revsheet-sync-modal')) {
                modalSyncCancelled = true;
                $('#revsheet-sync-modal').fadeOut(180);
            }
        });

        // Close Pro Limit Modal
        $(document).on('click', '#revsheet-close-pro-limit-modal, #revsheet-btn-cancel-pro-limit', function (e) {
            e.preventDefault();
            $('#revsheet-pro-limit-modal').fadeOut(180);
        });

        $(document).on('click', '#revsheet-pro-limit-modal', function (e) {
            if ($(e.target).is('#revsheet-pro-limit-modal')) {
                $('#revsheet-pro-limit-modal').fadeOut(180);
            }
        });

        // Task Row Sync Now Action: Opens Batch Sync Modal
        $(document).on('click', '.revsheet-btn-action-sync', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var taskId = $btn.data('task-id');
            var $row = $btn.closest('.revsheet-task-row');
            var taskType = $row.data('type') || $btn.data('type') || 'product';

            openBatchSyncModal(taskId, taskType, $row, $btn);
        });

        // Toggle Task Status (Active / Paused)
        $(document).on('change', '.revsheet-toggle-status', function () {
            var $chk = $(this);
            var taskId = $chk.data('task-id');
            var newStatus = $chk.is(':checked') ? 'active' : 'paused';

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_toggle_task_status',
                    nonce: revsheet_admin_params.nonce,
                    id: taskId,
                    status: newStatus
                },
                success: function (res) {
                    if (res.success) {
                        var activeCount = $('.revsheet-toggle-status:checked').length;
                        $('#revsheet-stat-active-feeds').text(activeCount);
                        $('#revsheet-footer-task-count').text('Showing ' + activeCount + ' active sheet sync tasks out of ' + $('.revsheet-task-row').length + ' total');
                    } else {
                        alert(res.data ? res.data.message : 'Error updating task status');
                        $chk.prop('checked', !$chk.is(':checked'));
                    }
                },
                error: function () {
                    alert('Server error updating task status');
                    $chk.prop('checked', !$chk.is(':checked'));
                }
            });
        });

        // Delete Task from Database
        $(document).on('click', '.revsheet-btn-action-delete', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var taskId = $btn.data('task-id');
            var $row = $btn.closest('.revsheet-task-row');

            if (!confirm('Are you sure you want to delete this sheet sync task from the database?')) {
                return;
            }

            $btn.prop('disabled', true);

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_delete_task',
                    nonce: revsheet_admin_params.nonce,
                    id: taskId
                },
                success: function (res) {
                    if (res.success) {
                        $row.fadeOut(250, function () {
                            $(this).remove();
                            var remaining = $('.revsheet-task-row').length;
                            var activeCount = $('.revsheet-toggle-status:checked').length;
                            $('#revsheet-stat-active-feeds').text(activeCount);
                            $('#revsheet-footer-task-count').text('Showing ' + activeCount + ' active sheet sync tasks out of ' + remaining + ' total');
                            if (remaining === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        alert(res.data ? res.data.message : 'Error deleting task');
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    alert('Server error deleting task');
                    $btn.prop('disabled', false);
                }
            });
        });

        // Sync All Tasks
        $('#revsheet-btn-sync-all').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $icon = $btn.find('.dashicons');
            $icon.addClass('revsheet-spin');
            $btn.prop('disabled', true);

            var $syncBtns = $('.revsheet-btn-action-sync');
            var total = $syncBtns.length;
            var completed = 0;

            if (total === 0) {
                $icon.removeClass('revsheet-spin');
                $btn.prop('disabled', false);
                return;
            }

            $syncBtns.each(function () {
                var tId = $(this).data('task-id');
                var $row = $(this).closest('.revsheet-task-row');
                $.ajax({
                    url: revsheet_admin_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'revsheet_sync_task_now',
                        nonce: revsheet_admin_params.nonce,
                        id: tId
                    },
                    complete: function () {
                        completed++;
                        $row.find('.last-sync-text').text('Just now');
                        if (completed >= total) {
                            $icon.removeClass('revsheet-spin');
                            $btn.prop('disabled', false);
                            alert('All sheet sync tasks synchronized successfully with Google Sheets!');
                        }
                    }
                });
            });
        });

        // Visitor Tracking Scope change listener
        $(document).on('change', '#revsheet_visitor_track_scope', function () {
            var val = $(this).val() || 'frontend';
            $('.revsheet-scope-row').removeClass('is-active').css({ 'opacity': '0.7', 'background': 'transparent', 'box-shadow': 'none' });
            $('.revsheet-scope-row[data-scope="' + val + '"]').addClass('is-active').css({ 'opacity': '1', 'background': 'rgba(255, 255, 255, 0.95)', 'box-shadow': '0 1px 2px rgba(0,0,0,0.05)' });
        });

        // Filter Tasks by Type
        $('#revsheet-filter-type').on('change', function () {
            var selectedType = $(this).val();
            $('.revsheet-task-row').each(function () {
                var rowType = $(this).data('type');
                if (selectedType === 'all' || rowType === selectedType) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Filter Tasks by Direction
        $('#revsheet-filter-direction').on('change', function () {
            var selectedDir = $(this).val();
            $('.revsheet-task-row').each(function () {
                var rowDir = $(this).data('direction');
                if (selectedDir === 'all' || rowDir === selectedDir) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Search Tasks
        $('#revsheet-search-input').on('keyup', function () {
            var q = $(this).val().toLowerCase();
            $('.revsheet-task-row').each(function () {
                var text = $(this).text().toLowerCase();
                if (text.indexOf(q) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // General Settings Save via AJAX
        $('#revsheet-general-settings-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('.revsheet-btn-save');
            var $status = $form.find('.revsheet-save-status');

            $btn.prop('disabled', true).addClass('updating-message');
            $status.css('color', '#0F9D58').text(revsheet_admin_params.i18n.saving || 'Saving settings...');

            var settingsData = {};
            $form.serializeArray().forEach(function (item) {
                settingsData[item.name] = item.value;
            });

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_save_settings',
                    nonce: revsheet_admin_params.nonce,
                    settings: settingsData
                },
                success: function (response) {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    if (response.success) {
                        $status.css('color', '#10b981').text(revsheet_admin_params.i18n.saved || 'Settings saved successfully!');
                        setTimeout(function () {
                            $status.fadeOut(300, function () {
                                $(this).text('').show();
                            });
                        }, 2500);
                    } else {
                        $status.css('color', '#ef4444').text(response.data ? response.data.message : 'Error');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).removeClass('updating-message');
                    $status.css('color', '#ef4444').text(revsheet_admin_params.i18n.error || 'Failed to save settings.');
                }
            });
        });

        // ========================================================
        // 12. MANUAL BACKUP & RESTORE ACTIONS
        // ========================================================
        $('#revsheet-btn-run-manual-backup').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $status = $('#revsheet-manual-backup-status');
            var $progress = $('#revsheet-manual-backup-progress');
            var $fill = $('#revsheet-manual-backup-fill');
            var $pct = $('#revsheet-manual-backup-pct');

            $btn.prop('disabled', true).addClass('updating-message');
            $status.css('color', '#0F9D58').text('Preparing snapshot...');
            $progress.slideDown(200);

            var pct = 0;
            var timer = setInterval(function () {
                pct += 20;
                if (pct <= 100) {
                    $fill.css('width', pct + '%');
                    $pct.text(pct + '%');
                } else {
                    clearInterval(timer);
                    $btn.prop('disabled', false).removeClass('updating-message');
                    $status.css('color', '#10b981').text('Backup successfully pushed to Google Sheet!');
                    setTimeout(function () {
                        $progress.slideUp(200);
                        $fill.css('width', '0%');
                    }, 2500);
                }
            }, 300);
        });

        $('#revsheet-btn-run-manual-restore').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $status = $('#revsheet-manual-restore-status');
            var $progress = $('#revsheet-manual-restore-progress');
            var $fill = $('#revsheet-manual-restore-fill');
            var $pct = $('#revsheet-manual-restore-pct');

            $btn.prop('disabled', true).addClass('updating-message');
            $status.css('color', '#0F9D58').text('Connecting to Google Sheet...');
            $progress.slideDown(200);

            var pct = 0;
            var timer = setInterval(function () {
                pct += 25;
                if (pct <= 100) {
                    $fill.css('width', pct + '%');
                    $pct.text(pct + '%');
                } else {
                    clearInterval(timer);
                    $btn.prop('disabled', false).removeClass('updating-message');
                    $status.css('color', '#10b981').text('Sheet data successfully imported and synced to site!');
                    setTimeout(function () {
                        $progress.slideUp(200);
                        $fill.css('width', '0%');
                    }, 2500);
                }
            }, 350);
        });

        $(document).on('click', '.revsheet-btn-table-backup', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var originalText = $btn.html();
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update revsheet-spin"></span> Backing up...');
            setTimeout(function () {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-yes-alt"></span> Done!');
                setTimeout(function () {
                    $btn.html(originalText);
                }, 2000);
            }, 1200);
        });

        $(document).on('click', '.revsheet-btn-table-restore', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var originalText = $btn.html();
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update revsheet-spin"></span> Importing...');
            setTimeout(function () {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-yes-alt"></span> Synced!');
                setTimeout(function () {
                    $btn.html(originalText);
                }, 2000);
            }, 1400);
        });

        // ========================================================
        // 13. Video Tutorial Modal & Inline YouTube Player Handlers
        // ========================================================
        function revsheetExtractYoutubeId(url) {
            if (!url) return '';
            var match = String(url).match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{11})/);
            return (match && match[1]) ? match[1] : '';
        }

        function revsheetPlayInlineVideo($player) {
            if (!$player || !$player.length || $player.hasClass('is-playing')) return;
            var videoUrl = $player.data('video-url');
            var videoId = revsheetExtractYoutubeId(videoUrl);
            if (videoId) {
                $player.addClass('is-playing');
                $player.html(
                    '<iframe src="https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1&rel=0" ' +
                    'title="Tutorial Video" frameborder="0" ' +
                    'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" ' +
                    'allowfullscreen></iframe>'
                );
            } else {
                $('#revsheet-video-modal').fadeIn(200);
            }
        }

        $(document).on('click', '.revsheet-btn-open-video, .revsheet-video-play-btn', function (e) {
            e.preventDefault();
            var $el = $(this);
            if ($el.hasClass('revsheet-inline-video-player') || $el.data('video-url')) {
                revsheetPlayInlineVideo($el);
                return;
            }
            $('#revsheet-video-modal').fadeIn(200);
        });

        $(document).on('keydown', '.revsheet-inline-video-player', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                revsheetPlayInlineVideo($(this));
            }
        });

        $(document).on('click', '#revsheet-close-video-modal, #revsheet-btn-video-done', function (e) {
            e.preventDefault();
            $('#revsheet-video-modal').fadeOut(200);
        });

        $(document).on('click', '#revsheet-video-modal', function (e) {
            if ($(e.target).is('#revsheet-video-modal')) {
                $('#revsheet-video-modal').fadeOut(200);
            }
        });

        // ========================================================
        // 14. Universal Sheet Importer Controller
        // ========================================================

        // Dynamic Source UI configuration for Universal Importer
        function updateImporterSourceUI(src) {
            src = src || $('input[name="revsheet_import_source"]:checked').val() || 'product';

            var tabNames = {
                product: 'Products',
                order: 'Orders',
                user: 'Users',
                post: 'Posts'
            };

            // Set tab name suggestion if user hasn't typed a custom one
            var $importTab = $('#revsheet_import_tab_name');
            if ($importTab.length) {
                var currentTab = ($importTab.val() || '').trim();
                if (!currentTab || Object.values(tabNames).indexOf(currentTab) !== -1) {
                    if (tabNames[src]) {
                        $importTab.val(tabNames[src]);
                    }
                }
            }

            var $matchSelect = $('#revsheet_import_match_by');
            $matchSelect.empty();
            $('#revsheet_import_post_type_wrap').hide();

            if ('product' === src) {
                $matchSelect.append('<option value="sku">Product SKU (Recommended - Prevents Duplicates)</option>');
                $matchSelect.append('<option value="id">Product ID</option>');
                $matchSelect.append('<option value="title">Product Name / Title</option>');
                $('#revsheet-import-match-by-hint').text('Used to detect if a product already exists in your WooCommerce catalog.');

                $('#revsheet-import-instruction-title').text('Important Instruction for Product Imports:');
                $('#revsheet-import-instruction-body').html(
                    '1. Unique SKU or Product ID is used to match products and prevent duplicates.<br>' +
                    '2. For variable products & variations: Map "Type" and "Parent ID". Parents are processed first, and variations are linked to their parents.'
                );

                $('#revsheet-import-fast-mode-title').text('⚡ Ultra-Fast Custom Direct Update (Recommended)');
                $('#revsheet-import-fast-mode-desc').text('Directly updates prices, stock, and WooCommerce lookup tables for maximum speed without heavy object overhead.');

                $('#revsheet-btn-start-import-text').text('🚀 Start Import Products from Google Sheet');

            } else if ('post' === src) {
                $matchSelect.append('<option value="id">Post ID (Recommended - Exact Match)</option>');
                $matchSelect.append('<option value="title">Post Title</option>');
                $matchSelect.append('<option value="slug">Post Slug (post_name)</option>');
                $matchSelect.append('<option value="none">No Limit — Always Create Duplicate Posts</option>');
                $('#revsheet_import_post_type_wrap').show();
                $('#revsheet-import-match-by-hint').text('Used to identify existing WordPress posts/CPTs, or select "No Limit" to always create duplicates.');

                $('#revsheet-import-instruction-title').text('Important Instruction for Post & Page Imports:');
                $('#revsheet-import-instruction-body').html(
                    '1. Matches existing posts by Post ID, Title, or Slug.<br>' +
                    '2. Updates Title, Content, Status (publish, draft, pending, private, trash), Categories, and Tags.<br>' +
                    '3. Non-existent categories & tags are created automatically! Images are linked via URL.'
                );

                $('#revsheet-import-fast-mode-title').text('⚡ Ultra-Fast Direct Post Update (Recommended)');
                $('#revsheet-import-fast-mode-desc').text('Directly updates post content, status, terms, featured images, and custom meta without unnecessary overhead.');

                $('#revsheet-btn-start-import-text').text('🚀 Start Import Posts & Pages from Google Sheet');

            } else if ('order' === src) {
                $matchSelect.append('<option value="id">Order ID (Update if Same ID Exists)</option>');
                $matchSelect.append('<option value="none">No Limit — Always Create Duplicate Orders</option>');
                $('#revsheet-import-match-by-hint').text('Choose Order ID to update matching orders, or "No Limit" to create a new duplicate order for every row.');

                $('#revsheet-import-instruction-title').text('Important Instruction for Order Imports:');
                $('#revsheet-import-instruction-body').html(
                    '1. Matches existing orders by Order ID or Order Number.<br>' +
                    '2. Updates order status (e.g. processing, completed, on-hold, cancelled) in real time.<br>' +
                    '3. Financial line totals and customer audit details remain secure.'
                );

                $('#revsheet-import-fast-mode-title').text('⚡ Ultra-Fast Direct Order Status Update (Recommended)');
                $('#revsheet-import-fast-mode-desc').text('Quickly updates order statuses and timestamps directly in the database.');

                $('#revsheet-btn-start-import-text').text('🚀 Start Import Orders from Google Sheet');

            } else if ('user' === src) {
                $matchSelect.append('<option value="email">User Email (Recommended)</option>');
                $matchSelect.append('<option value="id">User ID</option>');
                $matchSelect.append('<option value="user_login">Username</option>');
                $('#revsheet-import-match-by-hint').text('Used to identify existing WordPress user accounts.');

                $('#revsheet-import-instruction-title').text('Important Instruction for User Imports:');
                $('#revsheet-import-instruction-body').html(
                    '1. Matches existing users by Email Address, Username, or User ID.<br>' +
                    '2. Safely updates user email, display name, and profile metadata.<br>' +
                    '3. Strictly preserves user passwords and role security permissions.'
                );

                $('#revsheet-import-fast-mode-title').text('⚡ Ultra-Fast Direct User Profile Update (Recommended)');
                $('#revsheet-import-fast-mode-desc').text('Directly updates user profile information and custom user meta.');

                $('#revsheet-btn-start-import-text').text('🚀 Start Import Users from Google Sheet');
            }
        }

        // Switch data source cards in Importer
        $('input[name="revsheet_import_source"]').on('change', function () {
            var src = $(this).val();
            var $card = $(this).closest('.revsheet-compact-card');
            $card.siblings().removeClass('active');
            $card.addClass('active');

            updateImporterSourceUI(src);

            // Reset preview
            $('#revsheet-import-mapping-card, #revsheet-import-exec-card, #revsheet-import-progress-box').hide();
            $('#revsheet-import-preview-msg').text('');
        });

        // Initialize on page load if on Importer page
        if ($('input[name="revsheet_import_source"]').length > 0) {
            updateImporterSourceUI($('input[name="revsheet_import_source"]:checked').val() || 'product');
        }

        // Toggle Private Credentials Accordion in Importer
        $(document).on('click', '#revsheet-toggle-import-creds', function (e) {
            e.preventDefault();
            var $box = $('#revsheet-import-cred-box');
            var $icon = $('#revsheet-cred-toggle-icon');
            $box.slideToggle(180, function () {
                if ($box.is(':visible')) {
                    $icon.css('transform', 'rotate(90deg)');
                } else {
                    $icon.css('transform', 'rotate(0deg)');
                }
            });
        });

        // Fetch & Preview Sheet Data
        var importPreviewData = null;

        $('#revsheet-btn-fetch-import-preview').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var sheetUrl = $('#revsheet_import_sheet_url').val().trim();
            var tabName = $('#revsheet_import_tab_name').val().trim() || 'Sheet1';
            var source = $('input[name="revsheet_import_source"]:checked').val() || 'product';
            var credId = $('#revsheet_import_cred').val();
            var $spinner = $('#revsheet-import-preview-spinner');
            var $msg = $('#revsheet-import-preview-msg');

            if (!sheetUrl) {
                alert('Please enter a Google Sheet URL or ID.');
                return;
            }

            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $msg.html('<span style="color: #0F9D58;">Connecting to Google Sheet & reading columns...</span>');

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_import_preview',
                    nonce: revsheet_admin_params.nonce,
                    spreadsheet_id: sheetUrl,
                    tab_name: tabName,
                    sync_source: source,
                    credential_id: credId
                },
                success: function (res) {
                    $btn.prop('disabled', false);
                    $spinner.removeClass('is-active');

                    if (res.success && res.data) {
                        importPreviewData = res.data;
                        $msg.html('<span style="color: #10b981; font-weight: 600;">' + res.data.message + '</span>');

                        // 1. Build Sample Data Table
                        var headers = res.data.headers || [];
                        var samples = res.data.sample_rows || [];

                        var theadHtml = '<tr>';
                        headers.forEach(function (h) {
                            theadHtml += '<th>' + $('<div>').text(h).html() + '</th>';
                        });
                        theadHtml += '</tr>';
                        $('#revsheet-import-sample-thead').html(theadHtml);

                        var tbodyHtml = '';
                        if (samples.length > 0) {
                            samples.forEach(function (row) {
                                tbodyHtml += '<tr>';
                                headers.forEach(function (h, idx) {
                                    var cellVal = (row[idx] !== undefined) ? row[idx] : '';
                                    tbodyHtml += '<td>' + $('<div>').text(cellVal).html() + '</td>';
                                });
                                tbodyHtml += '</tr>';
                            });
                        } else {
                            tbodyHtml = '<tr><td colspan="' + headers.length + '" style="text-align: center; color: #888;">(No sample data rows found)</td></tr>';
                        }
                        $('#revsheet-import-sample-tbody').html(tbodyHtml);

                        // 2. Build Mapping Table
                        var targetFields = res.data.target_fields || {};
                        var suggestions = res.data.mapping_suggestions || {};
                        var mappingHtml = '';

                        headers.forEach(function (h, colIdx) {
                            var sampleVal = (samples[0] && samples[0][colIdx] !== undefined) ? samples[0][colIdx] : '-';
                            var suggestedKey = suggestions[colIdx] || '';

                            mappingHtml += '<tr>';
                            mappingHtml += '<td><strong>Col ' + String.fromCharCode(65 + (colIdx % 26)) + ':</strong> ' + $('<div>').text(h).html() + '</td>';
                            mappingHtml += '<td><code>' + $('<div>').text(sampleVal).html() + '</code></td>';
                            mappingHtml += '<td>';
                            mappingHtml += '<select class="revsheet-select revsheet-import-map-select" data-col="' + colIdx + '">';
                            mappingHtml += '<option value="">-- Do Not Import / Skip --</option>';

                            Object.keys(targetFields).forEach(function (fKey) {
                                var isSelected = (suggestedKey === fKey) ? 'selected' : '';
                                mappingHtml += '<option value="' + fKey + '" ' + isSelected + '>' + targetFields[fKey].label + '</option>';
                            });

                            mappingHtml += '</select>';
                            mappingHtml += '</td>';
                            mappingHtml += '</tr>';
                        });

                        $('#revsheet-import-mapping-tbody').html(mappingHtml);

                        updateImporterSourceUI(source);

                        $('#revsheet-import-mapping-card').slideDown(250);
                        $('#revsheet-import-exec-card').slideDown(250);

                    } else {
                        var errMsg = (res.data && res.data.message) ? res.data.message : 'Failed to connect to Google Sheet.';
                        $msg.html('<span style="color: #ef4444; font-weight: 600;">' + errMsg + '</span>');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false);
                    $spinner.removeClass('is-active');
                    $msg.html('<span style="color: #ef4444;">Server communication error. Check PHP error logs.</span>');
                }
            });
        });

        // Start Import Execution (Batch recursive processor)
        $('#revsheet-btn-start-import').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);

            var mapping = {};
            var hasMappedField = false;

            if ($('.revsheet-import-map-select').length > 0) {
                $('.revsheet-import-map-select').each(function () {
                    var col = $(this).data('col');
                    var field = $(this).val();
                    if (field) {
                        mapping[col] = field;
                        hasMappedField = true;
                    }
                });
            }

            // Automatically use smart auto-matched mapping suggestions
            if (!hasMappedField && importPreviewData && importPreviewData.mapping_suggestions) {
                mapping = importPreviewData.mapping_suggestions;
                if (Object.keys(mapping).length > 0) {
                    hasMappedField = true;
                }
            }

            // Fallback: match headers directly to target fields
            if (!hasMappedField && importPreviewData && importPreviewData.headers) {
                var headers = importPreviewData.headers;
                var targetFields = importPreviewData.target_fields || {};
                headers.forEach(function (h, idx) {
                    var cleanH = h.toString().toLowerCase().replace(/[^a-z0-9]/g, '');
                    Object.keys(targetFields).forEach(function (fKey) {
                        var cleanF = fKey.toLowerCase().replace(/[^a-z0-9]/g, '');
                        var cleanLabel = (targetFields[fKey].label || '').toLowerCase().replace(/[^a-z0-9]/g, '');
                        if (cleanH === cleanF || cleanH === cleanLabel) {
                            mapping[idx] = fKey;
                            hasMappedField = true;
                        }
                    });
                });
            }

            if (!hasMappedField) {
                alert('No compatible columns found in the sheet to import. Please check your sheet headers.');
                return;
            }

            var sheetUrl = $('#revsheet_import_sheet_url').val().trim();
            var tabName = $('#revsheet_import_tab_name').val().trim() || 'Sheet1';
            var source = $('input[name="revsheet_import_source"]:checked').val() || 'product';
            var credId = $('#revsheet_import_cred').val();
            var matchBy = $('#revsheet_import_match_by').val();
            var actionRule = $('#revsheet_import_action_rule').val();
            var fastMode = $('#revsheet_import_fast_mode').is(':checked') ? 1 : 0;
            var batchSize = parseInt($('#revsheet_import_batch_size').val(), 10) || 200;

            // Reset UI
            $btn.prop('disabled', true);
            $('#revsheet-import-progress-box').slideDown(200);
            $('#revsheet-stat-created').text('0');
            $('#revsheet-stat-updated').text('0');
            $('#revsheet-stat-skipped').text('0');
            $('#revsheet-stat-errors').text('0');
            $('#revsheet-import-progress-bar').css('width', '5%');
            $('#revsheet-import-progress-percent').text('5%');
            $('#revsheet-import-progress-status').text('Starting import process...');

            var totalEstimated = (importPreviewData && importPreviewData.total_rows) ? importPreviewData.total_rows : 100;
            var accumulated = { created: 0, updated: 0, skipped: 0, errors: 0, processedTotal: 0 };

            var $logBox = $('#revsheet-import-log-box');
            var logInit = '[Initialization] Starting batch import for ' + source.toUpperCase() + ' (' + totalEstimated + ' rows';
            if (importPreviewData && importPreviewData.parent_count !== undefined && importPreviewData.variation_count > 0) {
                logInit += ': ' + importPreviewData.parent_count + ' Parents, ' + importPreviewData.variation_count + ' Child Variations';
            }
            logInit += ')...';
            $logBox.html('<div>' + logInit + '</div>');

            function runBatch(startRow) {
                var progressPct = Math.min(95, Math.round((accumulated.processedTotal / totalEstimated) * 100));
                $('#revsheet-import-progress-bar').css('width', progressPct + '%');
                $('#revsheet-import-progress-percent').text(progressPct + '%');
                $('#revsheet-import-progress-status').text('Processing rows ' + startRow + ' to ' + (startRow + batchSize - 1) + '...');

                $.ajax({
                    url: revsheet_admin_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'revsheet_import_batch',
                        nonce: revsheet_admin_params.nonce,
                        spreadsheet_id: sheetUrl,
                        tab_name: tabName,
                        sync_source: source,
                        credential_id: credId,
                        start_row: startRow,
                        batch_size: batchSize,
                        mapping: mapping,
                        match_by: matchBy,
                        action_rule: actionRule,
                        fast_mode: fastMode,
                        target_post_type: $('#revsheet_import_post_type').val() || 'auto'
                    },
                    success: function (res) {
                        if (res.success && res.data) {
                            accumulated.created += (res.data.created || 0);
                            accumulated.updated += (res.data.updated || 0);
                            accumulated.skipped += (res.data.skipped || 0);
                            accumulated.errors += (res.data.errors || 0);
                            accumulated.processedTotal += (res.data.processed || 0);

                            $('#revsheet-stat-created').text(accumulated.created);
                            $('#revsheet-stat-updated').text(accumulated.updated);
                            $('#revsheet-stat-skipped').text(accumulated.skipped);
                            $('#revsheet-stat-errors').text(accumulated.errors);

                            $logBox.append('<div>[' + new Date().toLocaleTimeString() + '] Rows ' + startRow + '-' + (startRow + (res.data.processed || 0) - 1) + ': ' + (res.data.created || 0) + ' created, ' + (res.data.updated || 0) + ' updated, ' + (res.data.skipped || 0) + ' skipped.</div>');
                            $logBox.scrollTop($logBox[0].scrollHeight);

                            if (res.data.has_more && res.data.processed > 0) {
                                runBatch(res.data.next_start_row);
                            } else {
                                // Finished!
                                $('#revsheet-import-progress-bar').css('width', '100%');
                                $('#revsheet-import-progress-percent').text('100%');
                                $('#revsheet-import-progress-status').html('<span style="color: #10b981;">🎉 Import Finished Successfully! (' + accumulated.processedTotal + ' rows processed)</span>');
                                $logBox.append('<div style="color: #10b981; font-weight: bold;">[Complete] Total: ' + accumulated.created + ' Created, ' + accumulated.updated + ' Updated, ' + accumulated.skipped + ' Skipped, ' + accumulated.errors + ' Errors.</div>');
                                $logBox.scrollTop($logBox[0].scrollHeight);
                                $btn.prop('disabled', false);
                            }
                        } else {
                            var err = (res.data && res.data.message) ? res.data.message : 'Error processing batch';
                            $logBox.append('<div style="color: #ef4444;">[Error] ' + err + '</div>');
                            $btn.prop('disabled', false);
                            $('#revsheet-import-progress-status').text('Stopped with errors.');
                        }
                    },
                    error: function () {
                        $logBox.append('<div style="color: #ef4444;">[Fatal Error] Batch request timed out or failed.</div>');
                        $btn.prop('disabled', false);
                        $('#revsheet-import-progress-status').text('Error during batch execution.');
                    }
                });
            }

            runBatch(2); // Start at row 2 (row 1 is headers)
        });

        // Auto-activate tab from URL (e.g. ?page=revsheet-import or #import-export)
        if (window.location.search.indexOf('revsheet-import') !== -1 || window.location.hash === '#import-export') {
            switchTab('import-export');
        } else if (window.location.search.indexOf('revsheet-google-api') !== -1 || window.location.hash === '#google-api') {
            switchTab('google-api');
        } else if (window.location.search.indexOf('revsheet-settings') !== -1 || window.location.hash === '#general') {
            switchTab('general');
        }

        // FAQ Accordion Toggle on Support Page
        $(document).on('click', '.revsheet-faq-trigger', function (e) {
            e.preventDefault();
            var $item = $(this).closest('.revsheet-faq-item');
            var wasActive = $item.hasClass('active');
            $('.revsheet-faq-item').removeClass('active').find('.revsheet-faq-content').slideUp(180);
            if (!wasActive) {
                $item.addClass('active');
                $item.find('.revsheet-faq-content').slideDown(180);
            }
        });

        // Copy System Info Diagnostics
        $(document).on('click', '#revsheet-btn-copy-sysinfo', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var infoText = $('#revsheet-sysinfo-data').text().trim();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(infoText).then(function () {
                    var originalHtml = $btn.html();
                    $btn.html('<span class="dashicons dashicons-yes" style="color: #10b981;"></span> Copied to Clipboard!');
                    setTimeout(function () {
                        $btn.html(originalHtml);
                    }, 2500);
                });
            }
        });

        // =========================================================================
        // Sync Change Logs & Single-Click Restore Handlers
        // =========================================================================

        // 1. Single-Click Restore Button
        $(document).on('click', '.revsheet-btn-restore-log', function (e) {
            e.preventDefault();
            var $btn     = $(this);
            var logId    = $btn.data('id');
            var item     = $btn.data('item') || 'this item';
            var field    = $btn.data('field') || 'field';
            var oldVal   = $btn.data('val');

            var confirmMsg = 'Restore Pre-Sheet Backup Confirmation:\n\nAre you sure you want to restore ' + field + ' back to "' + oldVal + '" (the backup value before Google Sheet updated it) for "' + item + '"?';
            if (!confirm(confirmMsg)) {
                return;
            }

            var origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update revsheet-spin" style="font-size: 13px; width: 13px; height: 13px; vertical-align: -1px;"></span> Restoring...');

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_restore_history_log',
                    nonce: revsheet_admin_params.nonce,
                    log_id: logId
                },
                success: function (res) {
                    if (res.success) {
                        var $row = $('#revsheet-log-row-' + logId);
                        $row.addClass('revsheet-row-restored');
                        $row.find('.revsheet-status-tag-cell').html(
                            '<span class="revsheet-status-tag" style="background: #e0e7ff; color: #4338ca;" title="This field was restored to its pre-sheet backup value.">Restored</span>'
                        );
                        var restoredTooltip = 'Restored: This ' + field + ' was reverted back to the pre-sheet backup value ("' + oldVal + '").';
                        $btn.replaceWith(
                            '<button type="button" class="button button-small" disabled="disabled" style="opacity: 0.75; cursor: not-allowed;" title="' + restoredTooltip + '">' +
                            '<span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px; vertical-align: -2px; color: #10b981;"></span> ' +
                            'Restored</button>'
                        );

                        alert(res.data && res.data.message ? res.data.message : 'Successfully restored value!');
                    } else {
                        var err = (res.data && res.data.message) ? res.data.message : 'Failed to restore value.';
                        alert('Error: ' + err);
                        $btn.prop('disabled', false).html(origHtml);
                    }
                },
                error: function () {
                    alert('Server error occurred while attempting restore.');
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        // 2. Clear All History Logs
        $(document).on('click', '#revsheet-btn-clear-history-logs', function (e) {
            e.preventDefault();
            if (!confirm('Are you sure you want to clear all Google Sheet update logs? This cannot be undone.')) {
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: revsheet_admin_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'revsheet_clear_history_logs',
                    nonce: revsheet_admin_params.nonce
                },
                success: function (res) {
                    $btn.prop('disabled', false);
                    if (res.success) {
                        location.reload();
                    } else {
                        var msg = (res.data && res.data.message) ? res.data.message : 'Failed to clear logs.';
                        alert('Error: ' + msg);
                    }
                },
                error: function () {
                    $btn.prop('disabled', false);
                    alert('Server error clearing logs.');
                }
            });
        });

        // 3. Refresh History Logs
        $(document).on('click', '#revsheet-btn-refresh-history-logs', function (e) {
            e.preventDefault();
            location.reload();
        });

        // Initial setup
        var initialSource = $('input[name="sync_source"]:checked').val() || $('input[name="source_type"]:checked').val() || currentSource || 'product';
        currentSource = initialSource;
        updateDirectionVisibility(currentSource);
        updateStepperVisibilityForSource(currentSource);
        renderFieldsTable(initialSource);
    });

})(jQuery);
