# Graph Report - wordpress-plugin-zippio  (2026-12-01)

## Corpus Check
- 255 files · ~108,044 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 8 file(s) not represented in the graph (top: .scss 6, .example 2)

## Summary
- 2840 nodes · 8023 edges · 147 communities (87 shown, 60 thin omitted)
- Extraction: 72% EXTRACTED · 28% INFERRED · 0% AMBIGUOUS · INFERRED: 2262 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 8
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
- Community 17
- Community 18
- Community 19
- Community 20
- Community 21
- Community 22
- Community 23
- Community 24
- Community 25
- Community 26
- Community 27
- Community 28
- Community 29
- Community 30
- Community 31
- Community 32
- Community 33
- Community 34
- Community 35
- Community 36
- Community 37
- Community 38
- Community 39
- Community 40
- Community 41
- Community 42
- Community 43
- Community 44
- Community 45
- Community 46
- Community 47
- Community 48
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 58
- Community 59
- Community 60
- Community 61
- Community 62
- Community 63
- Community 64
- Community 65
- Community 66
- Community 67
- Community 68
- Community 69
- Community 70
- Community 71
- Community 72
- Community 73
- Community 74
- Community 75
- Community 76
- Community 77
- Community 78
- Community 79
- Community 80
- Community 81
- Community 82
- Community 83
- Community 84
- Community 86
- Community 87
- Community 88
- Community 89
- Community 90
- Community 91
- Community 92
- Community 93
- Community 94
- Community 95
- Community 96
- Community 98
- Community 99
- Community 100
- Community 101
- Community 102
- Community 103
- Community 104
- Community 105
- Community 106
- Community 107
- Community 108
- Community 109
- Community 110
- Community 111
- Community 112
- Community 113
- Community 114
- Community 115
- Community 116
- Community 117
- Community 119
- Community 120
- Community 122
- Community 124
- Community 126
- Community 127
- Community 128
- Community 129
- Community 130

## God Nodes (most connected - your core abstractions)
1. `zippio_test_set_option()` - 82 edges
2. `get_option()` - 79 edges
3. `Zippio_ServiceM8_OAuth_Tokens` - 77 edges
4. `TestCase` - 72 edges
5. `wp_json_encode()` - 64 edges
6. `zippio_test_reset_options()` - 61 edges
7. `LicenseTest` - 56 edges
8. `Zippio_Setup_Wizard` - 55 edges
9. `HelpersTest` - 54 edges
10. `zippio_test_reset_fs_stub()` - 51 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --calls--> `get_option()`  [INFERRED]
  plugin/wp/includes/class-license.php → plugin/wp/tests/stubs/wordpress.php
- `{closure#1}()` --calls--> `wp_json_encode()`  [INFERRED]
  plugin/wp/tests/ServiceM8SyncTest.php → plugin/wp/tests/stubs/wordpress.php
- `{closure#4}()` --calls--> `wp_json_encode()`  [INFERRED]
  plugin/wp/tests/ServiceM8SyncTest.php → plugin/wp/tests/stubs/wordpress.php
- `{closure#6}()` --calls--> `wp_json_encode()`  [INFERRED]
  plugin/wp/tests/ServiceM8SyncTest.php → plugin/wp/tests/stubs/wordpress.php
- `{closure#8}()` --calls--> `wp_json_encode()`  [INFERRED]
  plugin/wp/tests/ServiceM8SyncTest.php → plugin/wp/tests/stubs/wordpress.php

## Import Cycles
- None detected.

## Communities (147 total, 60 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.06
Nodes (13): zippio_generate_correlation_id(), zippio_log_error(), Zippio_ServiceM8_Api_Client, Zippio_ServiceM8_Sync, ServiceM8ApiClientTest, ServiceM8SyncTest, wp_generate_uuid4(), wp_remote_request() (+5 more)

### Community 1 - "Community 1"
Cohesion: 0.06
Nodes (57): AjaxErrorData, AjaxResponse, getAjaxErrorMessage(), getAjaxFieldErrors(), parseAjaxResponse(), bindClickOutside(), initCustomSelects(), DEFAULT_ENABLED_DAYS (+49 more)

### Community 2 - "Community 2"
Cohesion: 0.07
Nodes (14): Zippio_Asset_Loader, AssetLoaderAdminLocalizationTest, AssetLoaderGatingTest, AssetLoaderProductionModeTest, has_shortcode(), wp_enqueue_editor(), wp_enqueue_media(), wp_enqueue_script() (+6 more)

### Community 3 - "Community 3"
Cohesion: 0.08
Nodes (16): Zippio_ServiceM8_OAuth, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), ServiceM8OAuthFlowTest (+8 more)

### Community 4 - "Community 4"
Cohesion: 0.11
Nodes (3): zippio_servicem8_ajax_error_message(), Zippio_ServiceM8_OAuth_Tokens, ServiceM8OAuthTokensTest

### Community 5 - "Community 5"
Cohesion: 0.09
Nodes (4): Zippio_Submission_Dispatcher, Zippio_Submission_Job_Repository, SubmissionDispatcherTest, SubmissionJobRepositoryTest

### Community 6 - "Community 6"
Cohesion: 0.05
Nodes (16): Zippio_DB_Schema, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), zippio_migration_001_baseline_tables(), zippio_migration_002_submission_jobs_table() (+8 more)

### Community 7 - "Community 7"
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), Zippio_ServiceM8_Admin_Ajax, Zippio_ServiceM8_Cache_Sync (+9 more)

### Community 8 - "Community 8"
Cohesion: 0.10
Nodes (13): zippio_schedule_orphan_upload_cleanup(), zippio_schedule_servicem8_token_refresh_cron(), zippio_schedule_submission_retry_cron(), Zippio_ServiceM8_Token_Refresher, ServiceM8TokenRefresherTest, delete_transient(), flush_rewrite_rules(), wp_next_scheduled() (+5 more)

### Community 9 - "Community 9"
Cohesion: 0.14
Nodes (7): {closure#2}(), Zippio_Setup_Wizard, zippio_render_setup_wizard_resume_notice(), check_admin_referer(), is_admin(), wp_safe_redirect(), wp_unslash()

### Community 11 - "Community 11"
Cohesion: 0.11
Nodes (8): Zippio_Admin_Form_Controller, Zippio_Form_Service, zippio_form_repository(), AdminFormControllerTest, check_ajax_referer(), wp_die(), wp_redirect(), wp_verify_nonce()

### Community 12 - "Community 12"
Cohesion: 0.09
Nodes (8): plugin_dir_url(), zippio_test_reset_asset_manifests(), zippio_test_reset_dbdelta(), zippio_test_reset_enqueued_assets(), zippio_test_reset_pages(), zippio_test_reset_remote_request(), zippio_test_reset_wp_cli(), zippio_test_reset_wpdb()

### Community 13 - "Community 13"
Cohesion: 0.07
Nodes (17): get_edit_post_link(), get_permalink(), get_post(), get_post_status(), register_activation_hook(), register_deactivation_hook(), sanitize_title(), wp_insert_post() (+9 more)

### Community 14 - "Community 14"
Cohesion: 0.18
Nodes (3): zippio_submission_job_repository(), zippio_test_configure_active_license(), SubmissionQueueTest

### Community 16 - "Community 16"
Cohesion: 0.14
Nodes (5): zippio_test_reset_fs_stub(), zippio_test_reset_global_post(), zippio_test_reset_is_admin(), zippio_test_reset_options(), zippio_test_reset_user_capabilities()

### Community 17 - "Community 17"
Cohesion: 0.06
Nodes (35): dependencies, sortablejs, @types/sortablejs, devDependencies, eslint, eslint-config-prettier, jsdom, sass (+27 more)

### Community 18 - "Community 18"
Cohesion: 0.18
Nodes (11): zippio_test_reset_filters(), zippio_test_reset_json_responses(), zippio_test_reset_password_counter(), zippio_test_reset_remote_post(), zippio_test_reset_scheduled_events(), zippio_test_reset_spawn_cron_calls(), zippio_test_reset_submission_job_insert_fails(), zippio_test_reset_submission_jobs() (+3 more)

### Community 19 - "Community 19"
Cohesion: 0.15
Nodes (5): {closure#9}(), Zippio_ServiceM8_OAuth_Proxy_Config, ServiceM8OAuthProxyConfigTest, home_url(), is_wp_error()

### Community 20 - "Community 20"
Cohesion: 0.10
Nodes (7): Zippio_Plugin_Activator, PluginActivatorTest, SetupWizardTest, do_action(), get_transient(), set_transient(), zippio_test_set_is_admin()

### Community 21 - "Community 21"
Cohesion: 0.10
Nodes (5): Zippio_Settings_Sanitizer, LicenseGatingTest, SettingsSanitizerTest, absint(), map_deep()

### Community 22 - "Community 22"
Cohesion: 0.14
Nodes (29): APPEARANCE_CONTROL_SELECTOR, APPEARANCE_FIELD_ATTR, APPEARANCE_PRESETS, APPEARANCE_THEME_LABELS, applyPresetSettings(), getPresetSettings(), isPresetAppearanceTheme(), MINIMAL_PRESET (+21 more)

### Community 23 - "Community 23"
Cohesion: 0.12
Nodes (6): Zippio_Customer_Email_Handler, Zippio_Email_Handler, Zippio_Submission_Queue, zippio_process_submission_jobs(), Zippio_Delivery_Channel, EmailHandlerTest

### Community 24 - "Community 24"
Cohesion: 0.11
Nodes (8): Zippio_Plugin_Uninstaller, PluginUninstallerTest, zippio_test_define_zippio_fs(), Zippio_Test_Freemius_Action_Stub, zippio_test_get_uninstall_drop_tables(), zippio_test_get_uninstall_option_delete_patterns(), zippio_test_install_uninstall_wpdb(), Zippio_Test_Uninstall_WPDB

### Community 25 - "Community 25"
Cohesion: 0.12
Nodes (8): zippio_get_form_appearance_editor_payload(), zippio_get_form_appearance_settings(), zippio_get_global_form_appearance_defaults(), Zippio_Places_Migration, FormAppearanceEditorPayloadTest, PlacesMigrationTest, delete_option(), zippio_test_set_option()

### Community 26 - "Community 26"
Cohesion: 0.11
Nodes (24): docker-compose-env.test.sh script, env-example.test.sh script, gitignore-env.test.sh script, inject-freemius-product-config.test.sh script, inject-proxy-product-config.test.sh script, assert_dir_not_exists(), assert_equals(), assert_failure() (+16 more)

### Community 27 - "Community 27"
Cohesion: 0.06
Nodes (32): dependencies, flatpickr, devDependencies, eslint, eslint-config-prettier, jsdom, sass, typescript (+24 more)

### Community 28 - "Community 28"
Cohesion: 0.08
Nodes (25): {closure#6}(), {closure#2}(), zippio_admin_pages_with_inline_license_notice(), zippio_admin_pages_with_inline_servicem8_notice(), zippio_delete_submission_upload_dir_contents(), zippio_delete_submission_upload_path(), zippio_finish_ajax_request(), zippio_flush_http_response() (+17 more)

### Community 29 - "Community 29"
Cohesion: 0.10
Nodes (7): zippio_escape_odata_string(), zippio_normalize_file_entries(), zippio_setting_is_enabled(), zippio_submission_async_token(), zippio_submission_verify_async_token(), HelpersTest, wp_hash()

### Community 30 - "Community 30"
Cohesion: 0.08
Nodes (3): Zippio_Setup_Wizard_Constants, {closure#1}(), SetupWizardConstantsTest

### Community 31 - "Community 31"
Cohesion: 0.10
Nodes (3): Zippio_Form_Appearance_Renderer, wp_add_inline_style(), wp_register_style()

### Community 33 - "Community 33"
Cohesion: 0.13
Nodes (12): {closure#6}(), Zippio_DB_Upgrader, zippio_map_legacy_option_name(), zippio_migrate_legacy_crm_connect_database_artifacts(), zippio_migration_006_technical_slug_rename(), DBUpgraderTest, Migration006Test, did_action() (+4 more)

### Community 34 - "Community 34"
Cohesion: 0.11
Nodes (16): stylePath, styleScss, stylePath, styleScss, stylePath, styleScss, srcRoot, __dirname (+8 more)

### Community 35 - "Community 35"
Cohesion: 0.13
Nodes (6): {closure#1}(), zippio_class_map(), zippio_register_autoloader(), Zippio_Places_Proxy_Config, PlacesProxyConfigTest, zippio_test_load_places_proxy_config()

### Community 36 - "Community 36"
Cohesion: 0.14
Nodes (3): Zippio_Seeder, SeederEnvironmentGuardTest, WP_CLI

### Community 37 - "Community 37"
Cohesion: 0.12
Nodes (8): zippio_emit_ajax_success_response(), Zippio_Places_Proxy, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), wp_send_json_error()

### Community 38 - "Community 38"
Cohesion: 0.18
Nodes (23): marginForAlignment(), APPEARANCE_FIELD_TYPE_ATTR, applyControlChange(), bindAppearanceControls(), cloneAppearanceSettings(), ControlValue, getValueAtPath(), isBooleanControl() (+15 more)

### Community 39 - "Community 39"
Cohesion: 0.11
Nodes (5): Zippio_Shortcode, FormAppearanceRendererTest, shortcode_atts(), zippio_test_get_inline_styles(), zippio_test_seed_form()

### Community 41 - "Community 41"
Cohesion: 0.11
Nodes (18): zippio_collect_form_files(), zippio_get_allowed_upload_mimes(), zippio_get_blocked_upload_extensions(), zippio_get_max_submission_upload_size(), zippio_get_max_upload_size(), zippio_is_uploaded_file(), zippio_move_uploaded_file(), zippio_orphan_upload_dir_ttl() (+10 more)

### Community 42 - "Community 42"
Cohesion: 0.17
Nodes (18): BaseFormField, DEFAULT_MAX_FILES, EditorFormField, FIELD_TYPE_LABELS, FIELD_TYPES, fieldHasProperty(), FieldOption, FieldType (+10 more)

### Community 43 - "Community 43"
Cohesion: 0.11
Nodes (3): {closure#2}(), {closure#5}(), Zippio_License

### Community 44 - "Community 44"
Cohesion: 0.14
Nodes (16): zippio_appearance_hex_for_picker(), zippio_appearance_normalize_box_spacing(), zippio_appearance_render_border_sides(), zippio_appearance_render_box_spacing_row(), zippio_appearance_render_color_field(), zippio_appearance_render_frame_side_toggle(), zippio_settings_render_box_spacing_row(), zippio_field_validation_attributes() (+8 more)

### Community 46 - "Community 46"
Cohesion: 0.18
Nodes (4): Zippio_Form_Handler, zippio_test_get_scheduled_events(), zippio_test_get_spawn_cron_calls(), zippio_test_get_submission_jobs()

### Community 47 - "Community 47"
Cohesion: 0.24
Nodes (5): zippio_verify_recaptcha(), PlacesProxyTest, wp_remote_post(), zippio_test_get_last_remote_post(), zippio_test_set_remote_post_response()

### Community 48 - "Community 48"
Cohesion: 0.27
Nodes (4): FormHandlerGatingTest, zippio_test_get_last_json_response(), zippio_test_get_wp_mail_calls(), zippio_test_set_submission_job_insert_fails()

### Community 49 - "Community 49"
Cohesion: 0.14
Nodes (4): Zippio_Test_Freemius_License_Stub, Zippio_Test_Freemius_Stub, zippio_test_get_fs_stub(), zippio_test_set_fs_stub()

### Community 50 - "Community 50"
Cohesion: 0.15
Nodes (5): Zippio_Template_Sanitizer, is_email(), sanitize_email(), wp_kses_post(), TemplateSanitizerTest

### Community 51 - "Community 51"
Cohesion: 0.12
Nodes (3): Zippio_ServiceM8_Handler, Zippio_CRM_Factory, CrmFactoryTest

### Community 52 - "Community 52"
Cohesion: 0.12
Nodes (4): FreemiusBootstrapTest, zippio_test_get_fs_config(), zippio_test_was_fs_dynamic_init_called(), zippio_fs()

### Community 53 - "Community 53"
Cohesion: 0.17
Nodes (8): Zippio_ServiceM8_Admin_Notices, zippio_render_servicem8_notice(), zippio_servicem8_connect_settings_url(), zippio_servicem8_needs_legacy_api_key_notice(), zippio_servicem8_needs_reconnect_notice(), zippio_servicem8_settings_url(), ServiceM8AdminNoticesTest, esc_url()

### Community 55 - "Community 55"
Cohesion: 0.27
Nodes (7): SetupWizardCreatePageTest, update_option(), wp_create_nonce(), zippio_test_create_page(), zippio_test_get_last_wp_insert_post(), zippio_test_get_pages(), zippio_test_set_user_capability()

### Community 56 - "Community 56"
Cohesion: 0.20
Nodes (12): zippio_cleanup_orphan_upload_dirs(), zippio_cleanup_submission_uploads(), zippio_cleanup_temp_files(), zippio_create_submission_upload_dir(), zippio_delete_submission_upload_dir(), zippio_get_upload_temp_dir(), zippio_harden_upload_directory(), zippio_is_submission_upload_dir() (+4 more)

### Community 57 - "Community 57"
Cohesion: 0.17
Nodes (3): zippio_proxy_product_defaults(), PluginBootstrapEnvTest, zippio_test_load_main_plugin_file()

### Community 60 - "Community 60"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#10}(), {closure#19}(), {closure#4}(), {closure#6}(), {closure#8}(), {closure#9}()

### Community 61 - "Community 61"
Cohesion: 0.11
Nodes (18): compilerOptions, allowImportingTsExtensions, erasableSyntaxOnly, lib, module, moduleDetection, moduleResolution, noEmit (+10 more)

### Community 62 - "Community 62"
Cohesion: 0.16
Nodes (12): zippio_freemius_product_defaults(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), zippio_bootstrap_plugin(), zippio_fs() (+4 more)

### Community 63 - "Community 63"
Cohesion: 0.19
Nodes (7): {closure#1}(), Zippio_Mail_Sender, MailSenderTest, remove_action(), wp_mail(), zippio_test_get_last_phpmailer(), Zippio_Test_PHPMailer

### Community 64 - "Community 64"
Cohesion: 0.21
Nodes (3): zippio_render_integration_status_icon(), AdminLicenseNoticeTest, zippio_test_configure_expired_license()

### Community 66 - "Community 66"
Cohesion: 0.23
Nodes (14): BOX_SPACING_SIDES, boxSpacingToCss(), isBoxSpacingEmpty(), MARGIN_FOR_ALIGNMENT, marginToCssVars(), resolveGeneralMargin(), getButtonBorderVars(), getFieldBorderVars() (+6 more)

### Community 67 - "Community 67"
Cohesion: 0.24
Nodes (15): qs(), bindProgressDragScroll(), bindProgressSlider(), bindSkipConfirmation(), focusStepTitle(), getProgressScrollTarget(), initSetupWizard(), isProgressStepLink() (+7 more)

### Community 69 - "Community 69"
Cohesion: 0.12
Nodes (5): zippio_test_load_servicem8_oauth_proxy_config(), ServiceM8TokenRefresherTestProxyConfig, WP_Error, wp_update_post(), zippio_test_set_remote_post_error()

### Community 71 - "Community 71"
Cohesion: 0.24
Nodes (11): APPEARANCE_GENERATED_CSS_STYLE_ID, applyAppearanceGeneratedCss(), applyAppearanceStyles(), AppearanceControlBindings, FORM_APPEARANCE_DEFAULTS, debounce(), initAppearancePreview(), createPreviewMarkup() (+3 more)

### Community 72 - "Community 72"
Cohesion: 0.23
Nodes (13): escapeHtml(), AjaxListItem, AjaxResponse, getAjaxErrorMessage(), initSecretFields(), initSettingsPage(), isSecretFieldMasked(), loadAjaxList() (+5 more)

### Community 73 - "Community 73"
Cohesion: 0.23
Nodes (7): AdminMenuRestoreTest, add_action(), add_submenu_page(), get_plugin_page_hookname(), remove_all_actions(), zippio_fs_register_freemius_account_submenu(), zippio_fs_restore_plugin_admin_pages()

### Community 74 - "Community 74"
Cohesion: 0.21
Nodes (4): Zippio_Admin_Settings, AdminSettingsTest, register_setting(), zippio_test_get_registered_settings()

### Community 76 - "Community 76"
Cohesion: 0.22
Nodes (10): zippio_get_form_editor_data(), zippio_sanitize_email_integration(), zippio_sanitize_integration_enabled(), zippio_sanitize_servicem8_integration(), zippio_sanitize_servicem8_uuid(), zippio_sanitize_template_field(), FormIntegrationSanitizerTest, sanitize_text_field() (+2 more)

### Community 81 - "Community 81"
Cohesion: 0.29
Nodes (5): AdminFormSaveValidationTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 82 - "Community 82"
Cohesion: 0.16
Nodes (4): Zippio_CRM_Handler, {closure#3}(), {closure#6}(), Crm_Handler_Spy

### Community 83 - "Community 83"
Cohesion: 0.26
Nodes (9): createElementFromHTML(), initWordPressEditor(), FormBuilderCallbacks, FormBuilderContainer, initFormBuilder(), addFieldToForm(), restoreFormState(), updateFieldNumbers() (+1 more)

### Community 84 - "Community 84"
Cohesion: 0.23
Nodes (3): Zippio_Admin_Menu, zippio_render_servicem8_oauth_notice(), zippio_servicem8_oauth_proxy_is_configured()

### Community 86 - "Community 86"
Cohesion: 0.32
Nodes (7): copyText(), initCopyShortcode(), showCopiedFeedback(), qsa(), initSmtpSettings(), createShortcodeElement(), escapeAttr()

### Community 87 - "Community 87"
Cohesion: 0.24
Nodes (7): zippio_get_servicem8_oauth_connect_url(), zippio_get_servicem8_oauth_disconnect_url(), zippio_localize_script(), add_query_arg(), admin_url(), wp_nonce_url(), wp_script_is()

### Community 92 - "Community 92"
Cohesion: 0.36
Nodes (8): PREVIEW_FORM_SELECTOR, APPEARANCE_CUSTOM_CSS_STYLE_ID, applyAppearanceCustomCss(), findMatchingBrace(), scopeCssRules(), scopeCustomCss(), scopeSelectorList(), scopeSelectorPart()

### Community 94 - "Community 94"
Cohesion: 0.38
Nodes (3): Zippio_ServiceM8_OAuth_Config, ServiceM8OAuthConfigTest, zippio_test_load_oauth_config()

### Community 95 - "Community 95"
Cohesion: 0.29
Nodes (4): zippio_test_reset_actions(), zippio_test_reset_admin_menu_globals(), zippio_test_reset_home_url(), zippio_test_reset_registered_settings()

### Community 96 - "Community 96"
Cohesion: 0.20
Nodes (8): Grecaptcha, GrecaptchaExecuteOptions, Window, ZippioAjax, ZippioGoogleRecaptcha, ZippioPlaces, ZippioPlacesActions, ZippioSettings

### Community 98 - "Community 98"
Cohesion: 0.31
Nodes (5): zippio_test_configure_proxy_install_auth(), zippio_test_configure_proxy_install_auth_expired(), zippio_test_define_servicem8_proxy_base_url(), zippio_test_define_servicem8_proxy_for_tests(), zippio_test_proxy_install_auth_constants()

### Community 100 - "Community 100"
Cohesion: 0.22
Nodes (4): fs_dynamic_init(), Zippio_Test_Freemius_Bootstrap_Stub, zippio_test_reset_freemius_state(), zippio_test_stub_fs_dynamic_init()

### Community 101 - "Community 101"
Cohesion: 0.47
Nodes (7): bindCheckboxToggle(), bindStaticVariableTags(), bindVariableTag(), bindVariableTagFocusTracking(), initFormEditorToggles(), initVariableTags(), updateVariableTags()

### Community 102 - "Community 102"
Cohesion: 0.42
Nodes (5): createBuildConfig(), createPluginViteConfig(), createServerConfig(), createSrcAlias(), esbuildPureConfig

### Community 104 - "Community 104"
Cohesion: 0.43
Nodes (7): zippio_format_submission_time(), zippio_parse_submission_date_timestamp(), zippio_parse_submission_datetime(), zippio_submission_datetime_timestamp(), wp_date(), wp_timezone(), wp_timezone_string()

### Community 107 - "Community 107"
Cohesion: 0.29
Nodes (6): TinyMce, TinyMceEditor, TinyMceInitOptions, Wp, WpEditor, WpEditorSettings

### Community 112 - "Community 112"
Cohesion: 0.70
Nodes (4): extract_plugin_header(), extract_readme_field(), fail(), check-plugin-release-metadata.sh script

### Community 113 - "Community 113"
Cohesion: 0.70
Nodes (4): escape_php_single_quoted(), fail(), get_env_var(), inject-proxy-product-config.sh script

### Community 114 - "Community 114"
Cohesion: 0.83
Nodes (3): bindAppearanceColorPickers(), syncAppearanceColorPickers(), toColorPickerValue()

### Community 116 - "Community 116"
Cohesion: 0.50
Nodes (3): extends, include, ../tsconfig.base.json

### Community 117 - "Community 117"
Cohesion: 0.50
Nodes (3): extends, include, ../tsconfig.base.json

### Community 120 - "Community 120"
Cohesion: 0.83
Nodes (3): fail(), get_env_var(), inject-freemius-product-config.sh script

## Knowledge Gaps
- **21 isolated node(s):** `@typescript-eslint/eslint-plugin`, `@typescript-eslint/parser`, `eslint`, `eslint-config-prettier`, `jsdom` (+16 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 416 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **60 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `TestCase` connect `Community 122` to `Community 0`, `Community 2`, `Community 3`, `Community 4`, `Community 5`, `Community 6`, `Community 7`, `Community 8`, `Community 10`, `Community 11`, `Community 12`, `Community 14`, `Community 16`, `Community 19`, `Community 20`, `Community 21`, `Community 23`, `Community 24`, `Community 25`, `Community 29`, `Community 30`, `Community 32`, `Community 33`, `Community 35`, `Community 36`, `Community 39`, `Community 40`, `Community 45`, `Community 47`, `Community 48`, `Community 50`, `Community 51`, `Community 52`, `Community 53`, `Community 55`, `Community 57`, `Community 58`, `Community 59`, `Community 63`, `Community 64`, `Community 65`, `Community 70`, `Community 73`, `Community 74`, `Community 75`, `Community 76`, `Community 77`, `Community 78`, `Community 79`, `Community 81`, `Community 88`, `Community 89`, `Community 90`, `Community 93`, `Community 94`, `Community 99`, `Community 103`, `Community 105`, `Community 106`?**
  _High betweenness centrality (0.182) - this node is a cross-community bridge._
- **Are the 81 inferred relationships involving `zippio_test_set_option()` (e.g. with `.configure_post_deactivation_state()` and `.setUp()`) actually correct?**
  _`zippio_test_set_option()` has 81 INFERRED edges - model-reasoned connections that need verification._
- **What connects `@typescript-eslint/eslint-plugin`, `@typescript-eslint/parser`, `eslint` to the rest of the system?**
  _21 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.05504587155963303 - nodes in this community are weakly interconnected._
- **Why does `get_option()` connect `Community 33` to `Community 0`, `Community 2`, `Community 3`, `Community 4`, `Community 6`, `Community 8`, `Community 10`, `Community 11`, `Community 12`, `Community 13`, `Community 15`, `Community 20`, `Community 21`, `Community 23`, `Community 25`, `Community 28`, `Community 30`, `Community 36`, `Community 37`, `Community 43`, `Community 46`, `Community 63`, `Community 70`, `Community 74`, `Community 88`, `Community 90`, `Community 104`?**
  _High betweenness centrality (0.036) - this node is a cross-community bridge._
- **Are the 77 inferred relationships involving `get_option()` (e.g. with `.get_view_data()` and `.enqueue_public()`) actually correct?**
  _`get_option()` has 77 INFERRED edges - model-reasoned connections that need verification._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.05621621621621622 - nodes in this community are weakly interconnected._