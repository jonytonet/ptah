<?php

/**
 * ptah UI translations — English (default)
 *
 * Override per-project: php artisan vendor:publish --tag=ptah-lang
 * then edit lang/vendor/ptah/en/ui.php
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Toolbar
    |--------------------------------------------------------------------------
    */
    'btn_new' => 'New',
    'search_placeholder' => 'Search...',
    'btn_filters' => 'Filters',
    'btn_view_active' => 'View active',
    'btn_view_trash' => 'View deleted',
    'btn_back' => 'Back',
    'btn_trash' => 'Trash',
    'btn_export' => 'Export',
    'btn_import' => 'Import',
    'btn_history' => 'History',
    'btn_attachments' => 'Attachments',
    'settings_title' => 'Settings',
    'settings_subtitle' => 'Values the system reads — changed here, no deploy needed.',
    'settings_not_installed' => 'Settings are not installed. Run php artisan ptah:settings:install and php artisan migrate.',
    'settings_none' => 'No setting declared yet',
    'settings_none_hint' => 'Declare them in config/ptah-settings.php (definitions).',
    'settings_group_general' => 'General',
    'settings_scope' => 'Which values to edit',
    'settings_scope_company' => 'This company',
    'settings_scope_global' => 'All companies (global)',
    'settings_source_company' => 'Set for this company.',
    'settings_source_global' => 'Using the global value.',
    'settings_source_default' => 'Using the default.',
    'settings_use_global' => 'Use the global value',
    'settings_saved' => 'Settings saved.',
    'settings_scope_invalid' => 'The scope must be company or global.',
    'cfg_features' => 'Features',
    'cfg_feature_import' => 'Spreadsheet import',
    'cfg_feature_history' => 'Change history',
    'form_loading' => 'Loading…',
    'form_draft_restored' => 'Your unsaved draft was restored.',
    'form_draft_discarded' => 'This record changed since your draft, so the draft was discarded.',
    'btn_form_draft_clear' => 'Discard draft',
    'btn_form_draft_revert' => 'Revert to original',
    'cfg_feature_form_draft' => 'Keep a form draft in the browser',
    'cfg_feature_attachments' => 'Attachments',
    'cfg_feature_model_hint' => 'History and attachments also need the model to use RecordsHistory / HasAttachments and their table installed (ptah:history:install, ptah:attachments:install).',
    'cfg_feature_import_mode' => 'Import mode',
    'cfg_feature_import_create' => 'Create every row',
    'cfg_feature_import_upsert' => 'Update by key, create the rest',
    'cfg_feature_import_key' => 'Key field',
    'cfg_feature_kanban' => 'Board by field',
    'cfg_feature_calendar_start' => 'Calendar by date',
    'cfg_feature_calendar_end' => 'Calendar end date (optional)',
    'cfg_feature_off' => 'Off',
    'attachments_title' => 'Attachments',
    'attachments_pick' => 'Choose files',
    'attachments_send' => '{1} Upload 1 file|[2,*] Upload :count files',
    'attachments_uploaded' => 'Files attached.',
    'attachments_attribute' => 'attachment',
    'attachments_empty' => 'No file attached yet.',
    'attachments_missing' => 'This file is no longer in storage.',
    'attachments_delete_confirm' => 'Remove the attachment :name?',
    'history_title' => 'Change history',
    'history_empty' => 'No change recorded for this record yet.',
    'history_system' => 'system',
    'history_event_created' => 'Created',
    'history_event_updated' => 'Changed',
    'history_event_deleted' => 'Deleted',
    'history_event_restored' => 'Restored',
    'history_became' => 'became',
    'history_hidden_fields' => '{1} and 1 field not shown on this screen|[2,*] and :count fields not shown on this screen',
    'import_title' => 'Import spreadsheet',
    'import_step_upload' => 'File',
    'import_step_map' => 'Columns',
    'import_step_preview' => 'Review',
    'import_step_done' => 'Done',
    'import_upload_hint' => 'CSV or Excel (.xlsx). The first row must be the column headers. Up to :max rows.',
    'import_unreadable' => 'The file could not be read: :message',
    'import_unreadable_generic' => 'The file could not be read. Check that it is a valid CSV or Excel (.xlsx) file.',
    'import_empty' => 'The file has no data rows below the header.',
    'import_too_many' => 'The file has :rows rows; this screen imports up to :max at a time.',
    'import_map_hint' => 'Match each spreadsheet column to a field. Columns left as "Ignore" are not imported.',
    'import_ignore_column' => 'Ignore',
    'import_unmapped_required' => 'Required fields without a column: :fields',
    'import_preview_summary' => ':valid of :total rows are ready to import.',
    'import_errors_title' => 'Rows with problems',
    'import_more_errors' => '… and :count more.',
    'import_fix_and_retry' => 'Fix these rows in the spreadsheet and upload it again — nothing is imported while any row has a problem.',
    'import_line' => 'Line',
    'import_run' => 'Import :count rows',
    'import_done' => 'Import finished: :created created, :updated updated.',
    'import_failed' => 'Nothing was imported — line :line was refused: :message',
    'import_back' => 'Back',
    'import_next' => 'Next',
    'import_not_option' => '":value" is not an option of :label',
    'import_not_yes_no' => '":value" is not yes/no for :label',
    'import_relation_unresolved' => ':label: cannot resolve ":value" (relation not configured)',
    'import_not_found' => ':label ":value" not found',
    'import_ambiguous' => ':label ":value" matches more than one record — use its id',
    'btn_columns' => 'Columns',
    'col_show_all' => 'Show all',
    'col_hide_all' => 'Hide all',
    'col_reset_layout' => 'Reset layout',
    'col_reset_confirm' => 'Show every column again and forget the order and the widths you chose?',
    'col_move_up' => 'Move :label up',
    'col_move_down' => 'Move :label down',
    'col_drag_hint' => 'Drag to reorder, or use the arrows',
    'col_hidden_count' => ':count hidden',
    'col_none' => 'No columns to choose.',
    'btn_density' => 'Density',
    'btn_refresh' => 'Refresh',
    'btn_clear_filters' => 'Clear filters',
    'per_page_suffix' => '/ page',
    'url_filters_active' => 'Filters from link',
    'btn_clear_url_filters' => 'Clear link filters',
    'export_limit_badge' => 'Limit',

    /*
    |--------------------------------------------------------------------------
    | Density labels
    |--------------------------------------------------------------------------
    */
    'density_global' => 'Profile default',
    'density_compact' => 'Compact',
    'density_comfortable' => 'Comfortable',
    'density_spacious' => 'Spacious',

    /*
    |--------------------------------------------------------------------------
    | Filter panel
    |--------------------------------------------------------------------------
    */
    'filters_title' => 'Filters',
    'filters_close' => 'Close filters',
    'filters_clear_all' => 'Clear all',
    'filters_show_results' => 'Show results',
    'filters_date_shortcuts' => 'Date shortcuts',
    'filters_date_from' => 'From',
    'filters_date_to' => 'To',
    'filters_all' => '-- All --',
    'filters_no_results' => 'No results found.',
    'filters_change' => 'Change...',
    'filters_search_label' => 'Search :label...',
    'filters_op_contains' => 'contains',
    'filters_op_not_contains' => 'does not contain',
    'filters_block_clear' => 'clear',
    'filters_block_clear_aria' => 'Clear the filter :label',
    'filters_op_not_starts' => 'does not start with',
    'filters_op_not_ends' => 'does not end with',
    'filters_op_between' => 'between',
    'filters_op_is' => 'is',
    'filters_op_is_not' => 'is not',
    'filters_between_to' => 'to',
    'filters_fill' => 'Filled',
    'filters_fill_any' => 'any',
    'filters_op_equals' => 'equals',
    'filters_op_not_equals' => 'not equal',
    'filters_op_starts' => 'starts with',
    'filters_op_ends' => 'ends with',
    'filters_op_is_null' => 'is empty',
    'filters_op_is_not_null' => 'has value',
    'filters_saved' => 'Saved:',
    'filters_save_action' => 'Save current filter with name',
    'filters_save_placeholder' => 'E.g.: Active clients SP',
    'filters_btn_save' => 'Save',
    'filters_btn_cancel' => 'Cancel',

    /*
    |--------------------------------------------------------------------------
    | Date shortcut labels
    |--------------------------------------------------------------------------
    */
    'date_today' => 'Today',
    'date_yesterday' => 'Yesterday',
    'date_last7' => '7 days',
    'date_last30' => '30 days',
    'date_week' => 'This week',
    'date_month' => 'This month',
    'date_last_month' => 'Last month',
    'date_quarter' => 'Quarter',
    'date_year' => 'This year',
    'filter_period_label' => 'Period',
    'date_range_from_label' => 'from',
    'date_range_to_label' => 'to',

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */
    'col_drag_title' => 'Drag to reorder',
    'col_default_action' => 'Action',
    'row_action_unavailable' => 'Not available for this record.',
    'col_actions' => 'Actions',
    'btn_edit_title' => 'Edit',
    'btn_restore_title' => 'Restore',
    'btn_delete_title' => 'Delete',
    'empty_title' => 'No records found',
    'empty_subtitle' => 'Adjust filters or add a new item',
    'empty_filtered_title' => 'No results found',
    'empty_filtered_subtitle' => 'Try adjusting or clearing your active filters',
    'toast_saved' => 'Record saved successfully',
    'toast_deleted' => 'Record deleted',
    'toast_restored' => 'Record restored',
    'crud_delete_refused' => 'Not deleted: :message',
    'crud_delete_error_generic' => 'Not deleted: the record could not be removed. Try again; if it happens again, tell the administrator.',
    'export_error_generic' => 'The export could not be generated. Try again; if it happens again, tell the administrator.',
    'crud_delete_not_done' => 'The record was not deleted — a rule of the system refused it.',
    'bulk_toast_delete_refused' => ':n record(s) not deleted: :reason',
    'bulk_toast_delete_refused_more' => '(and :n other reason(s))',
    'cfg_hooks_before_delete' => 'Before Delete',
    'cfg_hooks_before_delete_desc' => 'Runs before deleting (single, bulk, force). Any failure refuses the delete; throw CrudHookAbort to tell the user why.',
    'cfg_hooks_after_delete' => 'After delete',
    'cfg_hooks_after_delete_desc' => 'Runs once the record is deleted (cache, audit, sync). A failure cannot undo the delete: it is shown as a warning.',
    'cfg_tip_hooks_before_delete' => 'A guard: refuse the delete of a record in use. Only the @Class::method syntax is useful here.',
    'cfg_tip_hooks_after_delete' => 'Hook run after the record is deleted — e.g. @BrandHooks::afterDelete',
    'bulk_n_selected' => ':n selected',
    'bulk_cancel' => 'Cancel selection',
    'bulk_delete_btn' => 'Delete selected',
    'bulk_action_confirm' => 'Apply to the :n selected record(s)?',
    'bulk_delete_confirm' => 'Delete :n selected record(s)? This action cannot be undone.',
    'bulk_toast_deleted' => ':n record(s) deleted',
    'bulk_restore_btn' => 'Restore selected',
    'bulk_force_delete_btn' => 'Empty trash',
    'bulk_force_delete_confirm' => 'Permanently remove :n record(s)? This action is irreversible.',
    'bulk_toast_restored' => ':n record(s) restored',
    'bulk_toast_force_deleted' => ':n record(s) permanently removed',
    'pagination_goto' => 'Go to:',
    'modal_unsaved_confirm' => 'You have unsaved changes. Close anyway?',
    'col_id' => 'ID',
    'col_created_at' => 'Created at',
    'col_updated_at' => 'Updated at',
    'pagination' => 'Showing :first–:last of :total records',
    'pagination_previous' => '← Previous',
    'pagination_next' => 'Next →',
    'pagination_page_of' => 'Page :current of :last',
    'pagination_nav_label' => 'Pagination',
    'pagination_previous_page' => 'Previous page',
    'pagination_next_page' => 'Next page',
    'pagination_current_page' => 'Current page',

    /*
    |--------------------------------------------------------------------------
    | Currency / number formatting
    |--------------------------------------------------------------------------
    */
    'currency_prefix' => '$',
    'number_dec_point' => '.',
    'number_thousands' => ',',

    /*
    |--------------------------------------------------------------------------
    | Modal create / edit
    |--------------------------------------------------------------------------
    */
    'modal_edit_prefix' => 'Edit',
    'modal_new_prefix' => 'New',
    'modal_new_prefix_f' => 'New',
    'modal_edit_subtitle' => 'Change fields and save',
    'modal_create_subtitle' => 'Fill in the fields below',
    'select_placeholder' => 'Select...',
    'password_keep' => 'Leave empty to keep the current one',
    'search_entity' => 'Search :label...',
    'no_results' => 'No results found.',
    'forge_select_filter_aria' => 'Filter options',
    'btn_cancel' => 'Cancel',
    'btn_save_changes' => 'Save changes',
    'btn_create' => 'Save',
    'btn_save' => 'Save',
    'btn_update' => 'Update',
    'btn_edit' => 'Edit',

    /*
    |--------------------------------------------------------------------------
    | Delete confirmation modal
    |--------------------------------------------------------------------------
    */
    'delete_title' => 'Confirm deletion',
    'delete_message' => 'This action cannot be undone.',
    'btn_delete' => 'Delete',

    /*
    |--------------------------------------------------------------------------
    | Boolean select options (CrudConfig)
    |--------------------------------------------------------------------------
    */
    'bool_yes' => 'Yes',
    'bool_no' => 'No',

    // Forge components — a11y labels / microcopy
    'alert_close' => 'Close alert',
    'modal_close' => 'Close',
    'notification_close' => 'Close notification',
    'input_show_password' => 'Show password',
    'input_hide_password' => 'Hide password',
    'spinner_loading' => 'Loading',
    'flag_green' => 'Green',
    'flag_yellow' => 'Yellow',
    'flag_red' => 'Red',

    /*
    |--------------------------------------------------------------------------
    | CRUD runtime messages
    |--------------------------------------------------------------------------
    */
    'crud_search_error' => 'The search for ":term" could not be run. Try another term or tell support.',
    'crud_load_error' => 'Failed to load data. Preferences reset.',
    'export_processing' => 'Processing... you will receive a notification.',
    'crud_save_error' => 'Error saving: :message',
    'crud_save_error_generic' => 'The record could not be saved. Try again; if it happens again, tell the administrator.',
    'crud_hook_aborted' => 'Operation cancelled: :message',
    'crud_hook_after_failed' => 'The record was saved, but a post-save step failed: :message',
    'crud_hook_after_delete_failed' => 'The record was deleted, but a post-delete step failed: :message',
    'crud_permission_denied' => 'You do not have permission to perform this action.',

    // -------------------------------------------------------------------------
    // 403 Error Page
    // -------------------------------------------------------------------------
    'error_btn_back' => 'Go back',
    'error_btn_home' => 'Go to start',
    'error_btn_reload' => 'Reload the page',
    'error_404_title' => 'Page not found',
    'error_404_body' => 'The address you opened does not exist, or the record it pointed to was removed. Check the link, or go back to where you were.',
    'error_405_title' => 'This address does not accept that action',
    'error_405_body' => 'The page exists, but it cannot be reached the way it was requested — usually an old form or a saved link. Go back and try again from the start.',
    'error_419_title' => 'Your session expired',
    'error_419_body' => 'The page sat idle long enough for the security token to lapse. Nothing was lost — reload and try again.',
    'error_429_title' => 'Too many requests',
    'error_429_body' => 'You hit the rate limit for this action. Wait a moment and try again; repeating it now will only extend the wait.',
    'error_500_title' => 'Something broke on our side',
    'error_500_body' => 'This is not your fault and nothing you typed caused it. The failure was recorded; try again in a moment, and if it persists, send the reference below to whoever supports this system.',
    'error_500_reference' => 'Reference for support:',
    'error_503_title' => 'Under maintenance',
    'error_503_body' => 'The system is briefly offline for an update. It should be back shortly — no action is needed on your side.',
    'error_403_title' => 'Access Denied',
    'error_403_heading' => 'You don\'t have permission to access this page.',
    'error_403_body' => 'Your current access profile does not include this resource. Contact the system administrator if you believe this is an error.',
    'error_403_btn_back' => 'Go Back',
    'error_403_btn_dashboard' => 'Go to Dashboard',
    'logged_as' => 'Logged in as: :name',

    /*
    |--------------------------------------------------------------------------
    | Export PDF/Excel
    |--------------------------------------------------------------------------
    */
    'export_date' => 'Export date',
    'export_total_records' => 'Total records',
    'export_no_data' => 'No records found to export.',
    'export_page_of' => 'Page :page of :total',
    'export_pdf_fpdf_missing' => 'The PDF export uses the setasign/fpdf package, which is not installed. Run "composer require setasign/fpdf", or set PTAH_PDF_DRIVER=dompdf in .env to use the dompdf driver.',
    'export_totalizers' => 'Totalizers',
    'export_sum' => 'Sum',
    'export_avg' => 'Average',
    'export_count' => 'Count',
    'export_max' => 'Maximum',
    'export_min' => 'Minimum',

    /*
    |--------------------------------------------------------------------------
    | Async export (Fase 3 — "grande volume") / Exports panel
    |--------------------------------------------------------------------------
    */
    'btn_export_async' => 'Export in background',
    'export_requires_queue' => 'Needs a queue',
    'export_queued_toast' => 'Export queued — check the Exports panel',
    'export_degraded_toast' => 'Generated directly — no queue configured',
    'exports_panel_title' => 'Exports',
    'export_status_queued' => 'Queued',
    'export_status_processing' => 'Processing',
    'export_status_done' => 'Done',
    'export_status_failed' => 'Failed',
    'exports_panel_col_model' => 'Model',
    'exports_panel_col_format' => 'Format',
    'exports_panel_col_status' => 'Status',
    'exports_panel_col_rows' => 'Rows',
    'exports_panel_col_created' => 'Requested at',
    'exports_panel_col_actions' => 'Actions',
    'exports_panel_empty' => 'No exports yet.',
    'exports_panel_remove_confirm' => 'Remove this export? The file will be permanently deleted.',
    'btn_download' => 'Download',

    /*
    |--------------------------------------------------------------------------
    | Permissions / Middleware
    |--------------------------------------------------------------------------
    */
    'menu_url_unsafe' => 'The URL must be http(s), mailto:, tel: or a relative path.',
    'menu_parent_cycle' => 'The parent group cannot be the item itself or an item below it.',
    'menu_not_found' => 'Menu item not found. It may have been deleted already.',
    'menu_item_created' => 'Item ":text" created.',
    'menu_item_updated' => 'Item ":text" updated.',
    'menu_item_activated' => 'Item activated.',
    'menu_item_deactivated' => 'Item deactivated.',
    'menu_item_deleted' => 'Item deleted.',
    'menu_delete_error' => 'Error deleting: :message',
    'permission_denied' => 'You do not have permission to perform this action.',

    /*
    |--------------------------------------------------------------------------
    | Auth — Livewire pages
    |--------------------------------------------------------------------------
    */
    'auth_link_sent' => 'If an account exists for this e-mail, a recovery link is on its way.',
    'auth_too_many_attempts' => 'Too many attempts. Try again in :seconds seconds.',
    'auth_invalid_credentials' => 'Invalid email or password.',
    'auth_password_reset_ok' => 'Password changed successfully! Please log in.',

    /*
    |--------------------------------------------------------------------------
    | Profile page
    |--------------------------------------------------------------------------
    */
    'profile_updated' => 'Profile updated successfully!',
    'profile_password_wrong' => 'Current password is incorrect.',
    'profile_password_updated' => 'Password changed successfully!',
    'profile_totp_enabled' => 'TOTP authentication enabled!',
    'profile_totp_invalid' => 'Invalid code. Please try again.',
    'profile_email_2fa_sent' => 'Code sent! Check your email to confirm.',
    'profile_recovery_regen' => 'Codes regenerated. Store them in a safe place!',
    'profile_2fa_disabled' => 'Two-factor authentication disabled.',
    'profile_session_revoked' => 'Session ended.',
    'profile_sessions_revoked' => ':count session(s) ended.',
    'profile_photo_updated' => 'Photo updated!',
    'profile_photo_removed' => 'Photo removed.',

    /*
    |--------------------------------------------------------------------------
    | Two-factor challenge page
    |--------------------------------------------------------------------------
    */
    'two_fa_code_invalid' => 'Invalid or expired code.',
    'two_fa_email_sent' => 'Code sent to :email',
    'two_fa_email_rate_limited' => 'Too many codes requested. Try again in :seconds seconds.',

    /*
    |--------------------------------------------------------------------------
    | Mail
    |--------------------------------------------------------------------------
    */
    'mail_two_factor_subject' => 'Your verification code — :app',

    /*
    |--------------------------------------------------------------------------
    | Validation messages (FormValidatorService)
    |--------------------------------------------------------------------------
    */
    'validation_required' => ':label is required.',
    'validation_min' => ':label must be at least :param.',
    'validation_max' => ':label must be at most :param.',
    'validation_minlength' => ':label must be at least :param characters.',
    'validation_maxlength' => ':label must be at most :param characters.',
    'validation_between' => ':label must be between :min and :max.',
    'validation_digits' => ':label must have exactly :param digit(s).',
    'validation_digits_between' => ':label must have between :min and :max digits.',
    'validation_in' => ':label must be one of: :param.',
    'validation_not_in' => ':label must not be: :param.',
    'validation_email' => ':label must be a valid e-mail.',
    'validation_url' => ':label must be a valid URL.',
    'validation_integer' => ':label must be an integer.',
    'validation_numeric' => ':label must be a numeric value.',
    'validation_alpha' => ':label must contain only letters.',
    'validation_alpha_num' => ':label must contain only letters and numbers.',
    'validation_ncm' => ':label must be a valid NCM (e.g. 8471.30.19 or 84713019).',
    'validation_invalid' => ':label is invalid.',
    'validation_phone' => ':label must be a valid phone number.',
    'validation_regex' => ':label has an invalid format.',
    'validation_date_invalid' => ':label has an invalid date.',
    'validation_after' => ':label must be a date after :ref.',
    'validation_before' => ':label must be a date before :ref.',
    'validation_confirmed' => ':label does not match the confirmation.',
    'validation_unique' => ':label is already in use.',
    'validation_date_format' => ':label must be in the format :format.',

    /*
    |--------------------------------------------------------------------------
    | Role validation (RoleService)
    |--------------------------------------------------------------------------
    */
    'role_master_cannot_deactivate' => 'The MASTER role cannot be deactivated.',
    'role_master_cannot_delete' => 'The MASTER role cannot be deleted.',
    'role_master_already_exists' => 'A MASTER role already exists. Only one MASTER role is allowed.',

    /*
    |--------------------------------------------------------------------------
    | Auth — Login page
    |--------------------------------------------------------------------------
    */
    'login_title' => 'Sign in to your account',
    'login_subtitle' => 'Welcome back',
    'login_password' => 'Password',
    'login_remember_me' => 'Remember me',
    'login_forgot' => 'Forgot your password?',
    'login_btn' => 'Sign in',
    'login_btn_loading' => 'Signing in...',

    /*
    |--------------------------------------------------------------------------
    | Auth — Forgot password page
    |--------------------------------------------------------------------------
    */
    'forgot_title' => 'Recover password',
    'forgot_subtitle' => "We'll send a password reset link to your email",
    'forgot_btn' => 'Send recovery link',
    'forgot_btn_loading' => 'Sending...',
    'forgot_remembered' => 'Remembered your password?',
    'forgot_back_login' => 'Back to login',

    /*
    |--------------------------------------------------------------------------
    | Auth — Reset password page
    |--------------------------------------------------------------------------
    */
    'reset_title' => 'New password',
    'reset_subtitle' => 'Enter and confirm your new password',
    'reset_new_password' => 'New password',
    'reset_confirm_password' => 'Confirm new password',
    'reset_btn' => 'Reset password',
    'reset_btn_loading' => 'Saving...',

    /*
    |--------------------------------------------------------------------------
    | Auth — Two-factor challenge page
    |--------------------------------------------------------------------------
    */
    'two_fa_page_title' => 'Two-step verification',
    'two_fa_recovery_subtitle' => 'Enter one of your recovery codes',
    'two_fa_auth_subtitle' => 'Enter the code from your authenticator app or email',
    'two_fa_email_subtitle' => 'We sent a 6-digit code to your email. Enter it below.',
    'two_fa_totp_subtitle' => 'Enter the 6-digit code from your authenticator app.',
    'two_fa_use_email_code' => 'Use the code sent by email',
    'two_fa_email_send_failed' => 'The code could not be sent right now. Use "Resend code via email".',
    'two_fa_recovery_code_label' => 'Recovery code',
    'two_fa_verification_label' => 'Verification code',
    'two_fa_verify_btn' => 'Verify',
    'two_fa_verifying' => 'Verifying...',
    'two_fa_use_authenticator' => 'Use authenticator code',
    'two_fa_use_recovery_code' => 'Use recovery code',
    'two_fa_resend_email' => 'Resend code via email',
    'two_fa_back_login' => 'Back to login',

    /*
    |--------------------------------------------------------------------------
    | Dashboard page
    |--------------------------------------------------------------------------
    */
    'dashboard_subtitle' => 'System overview',
    'dashboard_welcome' => 'Welcome',
    'dashboard_system' => 'System',
    'dashboard_environment' => 'Environment',
    'dashboard_laravel_ver' => 'Laravel Version',

    /*
    |--------------------------------------------------------------------------
    | Profile page — UI labels
    |--------------------------------------------------------------------------
    */
    'profile_title' => 'My Profile',
    'profile_subtitle' => 'Manage your personal information and security',
    'profile_tab_profile' => 'Profile',
    'profile_tab_password' => 'Password',
    'profile_tab_2fa' => '2FA Authentication',
    'profile_tab_sessions' => 'Sessions',
    'profile_tab_photo' => 'Photo',
    'profile_name' => 'Name',
    'profile_save_btn' => 'Save profile',
    'profile_current_pw' => 'Current password',
    'profile_email_password' => 'Current password (required to change the e-mail)',
    'profile_twofa_password' => 'Current password (required for any 2FA change)',
    'profile_new_pw' => 'New password',
    'profile_confirm_pw' => 'Confirm new password',
    'profile_change_pw_btn' => 'Change password',
    'profile_2fa_intro' => 'Two-factor authentication adds an extra layer of security to your account. Choose your preferred method:',
    'profile_totp_apps' => 'Google Authenticator, Authy, Bitwarden…',
    'profile_scan_qr' => 'Scan the QR code with your authenticator app:',
    'profile_enter_key' => 'Or enter the key manually:',
    'profile_confirm_btn' => 'Confirm',
    'profile_setup_btn' => 'Set up',
    'profile_email_code_hint' => 'Code sent to :email',
    'profile_enable_btn' => 'Enable',
    'profile_2fa_active_label' => '2FA is active',
    'profile_2fa_authenticator' => 'Authenticator App',
    'profile_recovery_codes_title' => 'Recovery codes',
    'profile_recovery_codes_hint' => 'Store these codes in a safe place each one can only be used once.',
    'profile_regenerate_btn' => 'Regenerate codes',
    'profile_view_recovery_btn' => 'View recovery codes',
    'profile_disable_2fa_btn' => 'Disable 2FA',
    'profile_disable_2fa_confirm' => 'Disable 2FA?',
    'profile_sessions_intro' => 'Devices with active sessions on your account.',
    'profile_disconnect_others' => 'Disconnect others',
    'profile_disconnect_confirm' => 'Disconnect all other devices?',
    'profile_no_sessions' => 'No sessions found.',
    'profile_this_session' => 'this session',
    'profile_unknown_browser' => 'Unknown browser',
    'profile_last_activity' => 'last activity',
    'profile_revoke_btn' => 'Revoke',
    'profile_select_image' => 'Select image',
    'profile_save_photo_btn' => 'Save photo',
    'profile_saving' => 'Saving...',
    'profile_remove_btn' => 'Remove',
    'profile_remove_confirm' => 'Remove profile photo?',

    'profile_tab_appearance' => 'Appearance',
    'profile_appearance_updated' => 'Appearance updated.',
    'profile_appearance_not_saved' => 'Applied on this browser only: the preference could not be saved (user_preferences points at another users table). Run php artisan ptah:preferences:realign.',
    'profile_appearance_light_label' => 'Light tone',
    'profile_appearance_dark_label' => 'Dark tone',
    'profile_appearance_accent_label' => 'Accent color',
    'profile_appearance_text_label' => 'Text color',
    'profile_appearance_light_puro' => 'Pure',
    'profile_appearance_light_papel' => 'Paper',
    'profile_appearance_light_nevoa' => 'Mist',
    'profile_appearance_dark_carvao' => 'Charcoal',
    'profile_appearance_dark_grafite' => 'Graphite',
    'profile_appearance_dark_meianoite' => 'Midnight',
    'profile_appearance_accent_marca' => 'Brand',
    'profile_appearance_accent_azul' => 'Blue',
    'profile_appearance_accent_violeta' => 'Violet',
    'profile_appearance_accent_ciano' => 'Cyan',
    'profile_appearance_accent_verde' => 'Green',
    'profile_appearance_accent_teal' => 'Teal',
    'profile_appearance_accent_ambar' => 'Amber',
    'profile_appearance_accent_vermelho' => 'Red',
    'profile_appearance_accent_rosa' => 'Pink',
    'profile_appearance_accent_cinza' => 'Gray',
    'profile_appearance_text_suave' => 'Soft',
    'profile_appearance_text_neutra' => 'Neutral',
    'profile_appearance_text_forte' => 'Strong',
    'profile_appearance_density_label' => 'Density',
    'profile_appearance_density_compacta' => 'Compact',
    'profile_appearance_density_confortavel' => 'Comfortable',
    'profile_appearance_density_espacosa' => 'Spacious',
    'profile_appearance_fontsize_label' => 'Font size',
    'profile_appearance_fontsize_pequena' => 'Small',
    'profile_appearance_fontsize_normal' => 'Normal',
    'profile_appearance_fontsize_grande' => 'Large',
    'profile_appearance_reset_btn' => 'Restore defaults',

    /*
    |--------------------------------------------------------------------------
    | Status labels (shared)
    |--------------------------------------------------------------------------
    */
    'lbl_active' => 'Active',
    'lbl_inactive' => 'Inactive',
    'lbl_all_types' => 'All types',
    'btn_clear' => 'Clear',
    'switcher_select_company' => 'Select company',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Company
    |--------------------------------------------------------------------------
    */
    'company_title' => 'Companies',
    'company_subtitle' => 'Manage the companies and branches in the system.',
    'company_new_btn' => 'New Company',
    'company_search_ph' => 'Search by name, e-mail or tax ID...',
    'company_col_abbr' => 'Abbr',
    'company_col_name' => 'Name',
    'company_col_default' => 'Default',
    'company_col_status' => 'Status',
    'company_col_actions' => 'Actions',
    'company_pagination' => ':first–:last of :total',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Menu
    |--------------------------------------------------------------------------
    */
    // The personal menu (1.65.0)
    'menu_personal_organize' => 'Organize menu',
    'menu_personal_more' => 'More menu options',
    'menu_personal_organizing' => 'Organizing your menu',
    'menu_personal_restore' => 'Restore default',
    'menu_personal_done' => 'Done',
    'menu_personal_favorites' => 'Favorites',
    'menu_personal_add_folder' => '+ Folder',
    'menu_personal_new_folder' => 'New folder',
    'menu_personal_folder_empty' => 'Empty folder',
    'menu_personal_favorites_empty' => 'Star an item to pin it here.',
    'menu_personal_pin' => 'Pin to Favorites: :label',
    'menu_personal_unpin' => 'Unpin from Favorites: :label',
    'menu_personal_drag' => 'Drag :label',
    'menu_personal_move_folder' => 'Move :label to another folder',
    'menu_personal_delete_folder' => 'Delete the folder :name',
    'menu_personal_folder_name' => 'Folder name',
    'menu_personal_hint' => 'Drag by the handle or use Alt + arrows. The star pins to Favorites.',
    'menu_personal_saved' => 'Menu saved.',
    'menu_personal_failed' => 'The menu could not be saved. Try again.',
    'menu_title' => 'Manage Menu',
    'menu_subtitle' => 'Register and organize the system sidebar items.',
    'menu_new_item_btn' => 'New Item',
    'menu_search_ph' => 'Search menu item...',
    'menu_all_types' => 'All types',
    'menu_filter_by_type' => 'Filter by type:',
    'menu_col_icon' => 'Icon',
    'menu_col_text' => 'Text',
    'menu_col_type' => 'Type',
    'menu_col_url' => 'URL',
    'menu_col_parent' => 'Parent group',
    'menu_col_order' => 'Order',
    'menu_col_status' => 'Status',
    'menu_col_actions' => 'Actions',
    'menu_empty' => 'Add the first item using the \'New Item\' button',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Roles / Permissions
    |--------------------------------------------------------------------------
    */
    'role_title' => 'Roles / Profiles',
    'role_subtitle' => 'Manage access profiles and their permissions per object.',
    'role_new_btn' => 'New Role',
    'role_search_ph' => 'Search role...',
    'role_col_name' => 'Name',
    'role_col_department' => 'Department',
    'role_col_permissions' => 'Permissions',
    'role_col_status' => 'Status',
    'role_col_actions' => 'Actions',
    'role_objects_count' => ':count objects',
    'role_manage_perms_btn' => '🔑 Permissions',
    'role_manage_perms_title' => 'Manage permissions',
    'role_form_title_edit' => 'Edit Role',
    'role_form_name' => 'Name *',
    'role_form_desc' => 'Description',
    'role_form_color' => 'Color (hex)',
    'role_form_dept' => 'Department',
    'role_form_active' => 'Active role',
    'role_form_no_dept' => 'No department',
    'role_form_master' => 'MASTER Role (total bypass)',
    'role_form_is_master_badge' => '👑 This is the MASTER role',
    'role_form_master_warn' => '⚠️ MASTER roles have unrestricted access. Only 1 role can be MASTER.',
    'role_empty_found' => 'No roles found',
    'role_empty_hint' => 'Add the first access profile',
    'role_bind_modal_prefix' => 'Manage Permissions ',
    'role_bind_filter_ph' => 'Search pages or objects...',
    'role_bind_filter_aria' => 'Filter pages and objects',
    'role_bind_perm_read' => 'Read',
    'role_bind_perm_create' => 'Create',
    'role_bind_perm_edit' => 'Edit',
    'role_bind_perm_delete' => 'Delete',
    'role_bind_empty' => 'No objects registered. Go to Pages and register objects first.',
    'role_bind_filter_empty' => 'No pages or objects match your search.',
    'role_bind_save' => 'Save Permissions',
    'role_delete_text' => 'Delete this role? Permissions and user bindings will be removed.',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Company (form)
    |--------------------------------------------------------------------------
    */
    'company_modal_new' => 'New Company',
    'company_modal_edit' => 'Edit Company',
    'company_form_label' => 'Abbr (4 chars)',
    'company_form_label_hint' => 'Displayed in the menu badge',
    'company_form_phone' => 'Phone',
    'company_form_phone_ph' => '(00) 00000-0000',
    'company_form_email_ph' => 'contact@company.com',
    'company_form_doc_type' => 'Document type',
    'company_form_is_active' => 'Active company',
    'company_form_is_default' => 'Default company',
    'company_empty_found' => 'No companies found',
    'company_empty_adjust' => 'Adjust the search filter',
    'company_empty_add' => 'Add the first company',
    'company_delete_text' => 'Are you sure you want to delete this company? This action cannot be undone.',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Menu (form)
    |--------------------------------------------------------------------------
    */
    'menu_form_title_new' => 'New Menu Item',
    'menu_form_title_edit' => 'Edit Menu Item',
    'menu_form_type' => 'Type',
    'menu_form_direct_link' => 'Direct link',
    'menu_form_group_type' => 'Group (with sub-items)',
    'menu_form_text_label' => 'Displayed text',
    'menu_form_text_ph' => 'e.g.: Products, Reports...',
    'menu_form_url_ph' => '/dashboard, /products, https://...',
    'menu_form_icon_label' => 'Icon',
    'menu_form_icon_hint' => '(CSS class Boxicons or FontAwesome)',
    'menu_form_icon_ph' => 'bx bx-home  /  fas fa-user',
    'menu_form_icon_preview' => 'Preview',
    'menu_form_icon_examples' => 'Examples:',
    'menu_form_parent_group' => 'Parent group',
    'menu_form_root' => 'Root (top level) ',
    'menu_form_order' => 'Order',
    'menu_form_opening' => 'Opening target',
    'menu_form_same_tab' => 'Same tab',
    'menu_form_new_tab' => 'New tab',
    'menu_form_active' => 'Active',
    'menu_save_changes' => 'Save changes',
    'menu_create_item' => 'Create item',
    'menu_delete_title' => 'Delete item',
    'menu_delete_text' => 'This action cannot be undone. If it is a group, the children will be unlinked.',
    'menu_delete_confirm' => 'Yes, delete',
    'menu_group_badge' => 'Group',
    'menu_link_badge' => 'Link',
    'menu_toggle_disable' => 'Click to disable',
    'menu_toggle_enable' => 'Click to enable',
    'menu_empty_found' => 'No menu items found',

    /*
    |--------------------------------------------------------------------------
    | Shared UI
    |--------------------------------------------------------------------------
    */
    'btn_saving' => 'Saving...',
    'btn_yes_delete' => 'Yes, delete',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Department
    |--------------------------------------------------------------------------
    */
    'dept_title' => 'Departments',
    'dept_subtitle' => 'Group profiles/roles by department.',
    'dept_new_btn' => 'New Department',
    'dept_search_ph' => 'Search department...',
    'dept_col_name' => 'Name',
    'dept_col_desc' => 'Description',
    'dept_col_roles' => 'Roles',
    'dept_col_status' => 'Status',
    'dept_col_actions' => 'Actions',
    'dept_empty_found' => 'No departments found',
    'dept_empty_hint' => 'Add the first department',
    'dept_modal_new' => 'New Department',
    'dept_modal_edit' => 'Edit Department',
    'dept_form_name' => 'Name *',
    'dept_form_desc' => 'Description',
    'dept_form_active' => 'Active department',
    'dept_delete_text' => 'Delete this department? Linked roles will lose their department.',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Audit
    |--------------------------------------------------------------------------
    */
    'audit_title' => 'Permission Auditing',
    'audit_subtitle' => 'Log of granted and denied accesses. Read-only.',
    'audit_search_ph' => 'Search resource, IP, user...',
    'audit_all_results' => 'All results',
    'audit_result_granted' => '✅ Granted',
    'audit_result_denied' => '❌ Denied',
    'audit_all_actions' => 'All actions',
    'audit_action_create' => 'Create',
    'audit_action_read' => 'Read',
    'audit_action_update' => 'Edit',
    'audit_action_delete' => 'Delete',
    'audit_title_from' => 'From',
    'audit_title_to' => 'To',
    'audit_col_datetime' => 'Date/Time',
    'audit_col_user' => 'User',
    'audit_col_resource' => 'Resource',
    'audit_col_action' => 'Action',
    'audit_col_result' => 'Result',
    'audit_col_ip' => 'IP',
    'audit_empty_filtered' => 'No records found',
    'audit_empty_filtered_hint' => 'Try adjusting the applied filters.',
    'audit_empty_title' => 'No audit records',
    'audit_empty_hint' => 'Activate with PTAH_PERMISSION_AUDIT=true in .env.',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Pages & Objects
    |--------------------------------------------------------------------------
    */
    'page_title' => 'Pages and Objects',
    'page_subtitle' => 'Register system pages and their objects (buttons, fields, links) for access control.',
    'page_col_pages' => 'Pages',
    'page_new_btn' => 'Page',
    'page_search_ph' => 'Search page...',
    'page_empty_found' => 'No pages registered',
    'page_empty_hint' => 'Create the first page to get started.',
    'page_objects_header' => 'Objects :page',
    'page_new_obj_btn' => 'Object',
    'page_obj_search_ph' => 'Search object...',
    'page_obj_col_key_label' => 'Key / Label',
    'page_obj_col_type' => 'Type',
    'page_obj_col_section' => 'Section',
    'page_obj_col_actions' => 'Actions',
    'page_obj_empty_found' => 'No objects on this page',
    'page_obj_empty_hint' => 'Add objects to control access.',
    'page_select_hint' => 'Select a page to see its objects',
    'page_modal_new' => 'New Page',
    'page_modal_edit' => 'Edit Page',
    'page_form_slug' => 'Slug *',
    'page_form_name' => 'Name *',
    'page_form_desc' => 'Description',
    'page_form_route' => 'Laravel Route',
    'page_form_icon' => 'Icon',
    'page_form_active' => 'Active page',
    'page_form_order' => 'Order',
    'page_obj_modal_new' => 'New Object',
    'page_obj_modal_edit' => 'Edit Object',
    'page_obj_form_section' => 'Section',
    'page_obj_form_type' => 'Type *',
    'page_obj_form_key' => 'Key *',
    'page_obj_form_label' => 'Label *',
    'page_obj_form_active' => 'Active object',
    'page_obj_form_order' => 'Order',
    'page_delete_page_text' => 'Delete this page? All linked objects will also be removed.',
    'page_delete_obj_text' => 'Delete this object? Role permissions linked to it will be removed.',

    /*
    |--------------------------------------------------------------------------
    | Module pages — User Permission
    |--------------------------------------------------------------------------
    */
    'user_perm_title' => 'Users Access Control',
    'user_perm_subtitle' => 'Assign roles and companies to system users.',
    'user_perm_search_ph' => 'Search by name or e-mail...',
    'user_perm_all_roles' => 'All roles',
    'user_perm_filter_role' => 'Filter by role:',
    'user_perm_col_user' => 'User',
    'user_perm_col_roles' => 'Assigned roles',
    'user_perm_col_actions' => 'Actions',
    'user_perm_no_roles' => 'No roles',
    'user_perm_manage_btn' => '🔑 Manage Access',
    'user_perm_empty' => 'No users found',
    'user_perm_empty_hint' => 'Try adjusting the search filters.',
    'user_perm_modal_prefix' => 'Access ',
    'user_perm_assigned_roles' => 'Assigned roles',
    'user_perm_remove_btn' => 'Remove',
    'user_perm_protected' => 'Protected',
    'user_perm_no_assigned' => 'No roles assigned.',
    'user_perm_add_role' => 'Add role',
    'user_perm_company_label' => 'Company',
    'user_perm_global' => 'Global (no company)',
    'user_perm_add_btn' => 'Add',
    'user_perm_close_btn' => 'Close',
    'users_new' => 'New user',
    'users_new_title' => 'New user',
    'users_edit' => 'Edit',
    'users_edit_title' => 'Edit user',
    'users_field_name' => 'Name',
    'users_field_email' => 'E-mail',
    'users_field_password' => 'Password',
    'users_password_hint_new' => 'Leave blank to let the person choose it: they receive a link to set their password.',
    'users_password_hint_edit' => 'Leave blank to keep the current password.',
    'users_send_link_on_save' => 'Send a link to set the password',
    'users_send_link' => 'Send password link',
    'users_link_confirm' => 'Send a link to set the password to :email?',
    'users_created' => 'User created.',
    'users_saved' => 'User saved.',
    'users_link_sent' => 'Password link sent.',
    'users_link_failed' => 'The password link could not be sent — check the mail settings.',

    /*
    |--------------------------------------------------------------------------
    | Module pages — Permission Guide
    |--------------------------------------------------------------------------
    */
    'guide_title' => 'Permission System Guide',
    'guide_subtitle' => 'How the Ptah ACL works and how to configure access step by step.',
    'guide_badge' => '📖 Documentation',

    // Tabs
    'guide_tab_overview' => '🗺️ Overview',
    'guide_tab_setup' => '🔧 Step by Step',
    'guide_tab_code' => '💻 Code Examples',
    'guide_tab_faq' => '❓ FAQ',

    // Overview — Intro
    'guide_ov_title' => "What is Ptah's permission system?",
    'guide_ov_body' => 'The Ptah ACL (Access Control List) is an access control system based on <strong>Roles</strong>, inspired by the RBAC standard. It allows you to define <em>who can do what</em> in each part of the system, with granularity down to a button or individual field level.<br><br>Unlike Laravel\'s simple <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Gate/Policy</code>, Ptah ACL is <strong>dynamic and manageable via interface</strong> as far as Pages/Objects/Roles/bindings go — but the CHECK POINT is still code (<code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_can()</code>, the <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah.can</code> middleware, <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissionIdentifier</code>). The 4 actions (Read/Create/Edit/Delete) are fixed; a new capability is modeled as a new OBJECT (e.g. <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">crud.config</code>), not as a new verb — a new verb would require a new column (a migration).',

    // Overview — Architecture
    'guide_ov_arch_title' => 'Architecture — How concepts relate',
    'guide_ov_dept_title' => 'Departments',
    'guide_ov_dept_desc' => 'Optional logical grouping of Roles',
    'guide_ov_dept_ex' => 'ex: IT, Sales, Finance',
    'guide_ov_roles_title' => 'Roles / Profiles',
    'guide_ov_roles_desc' => 'Carries permissions per object',
    'guide_ov_roles_ex' => 'ex: Admin, Seller, Support',
    'guide_ov_pages_title' => 'Pages + Objects',
    'guide_ov_pages_desc' => 'What can be controlled',
    'guide_ov_pages_ex' => 'ex: /sales, "Export" button, "Discount" field',
    'guide_ov_users_title' => 'Users',
    'guide_ov_users_desc' => 'Receive Roles per Company',
    'guide_ov_users_ex' => 'ex: John — Admin in Company A',
    'guide_ov_co_title' => 'Companies',
    'guide_ov_co_desc' => 'Binding scope (optional)',
    'guide_ov_co_ex' => 'ex: Multi-tenant or Global',

    // Overview — Concepts
    'guide_ov_concepts_title' => 'Core concepts',
    'guide_con_role_title' => 'Role (Profile)',
    'guide_con_role_body' => 'A Role is a set of permissions. Instead of giving permissions directly to the user, you create a Role with the permissions and assign the Role to the user.',
    'guide_con_page_title' => 'Page',
    'guide_con_page_body' => 'Represents a module or route in the system. Each Page contains <strong>Objects</strong> — individual elements whose access can be controlled (buttons, fields, links, actions).',
    'guide_con_obj_title' => 'Object + Permission',
    'guide_con_obj_body' => 'An Object is a granular element within a Page. Each object has 4 permission flags: <strong>Read, Create, Edit, Delete</strong>. A Role can have partial permission (read-only, for example).',
    'guide_con_perms_read' => 'Read',
    'guide_con_perms_create' => 'Create',
    'guide_con_perms_edit' => 'Edit',
    'guide_con_perms_delete' => 'Delete',
    'guide_con_master_title' => 'MASTER Role',
    'guide_con_master_body' => 'A Role marked as MASTER has unrestricted access to <strong>all resources</strong>, bypassing checks — and is <strong>GLOBAL by definition</strong>: a MASTER binding with a company set restricts nothing, the company is simply ignored when resolving (silently normalised to NULL on save, and flagged by <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah:config:doctor</code> if one already exists that way in the database). The "only 1 MASTER" rule is enforced by the interface, not the database — it is a possible race (check-then-act, no transaction), not a schema guarantee.',
    'guide_con_master_warn' => '⚠️ Use with care — bypasses all checks and is global; there is no "MASTER for Company X"',
    'guide_con_scope_title' => 'Company Scope',
    'guide_con_scope_body' => 'A user can have different Roles in different companies. With an active company in the session, the check considers that company\'s grants <strong>plus the global ones</strong> (a binding with company <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">NULL</code>). <strong>Without</strong> a selected company — or with <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_MULTI_COMPANY=false</code> — only global grants count; a grant scoped to one specific company denies everything in that case. MASTER (above) follows neither rule: it is always global.',
    'guide_con_audit_title' => 'Audit',
    'guide_con_audit_body' => 'When <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT=true</code>, every GRANTED check is logged. Denied ones are only logged with <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_DENIED=true</code> (default: true); MASTER accesses only with <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_MASTER=true</code> (default: <strong>false</strong>). Column-level checks (<code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code>) are never audited. A logging failure never brings the request down.',

    // Overview — Flow
    'guide_ov_flow_title' => 'Access verification flow',
    'guide_flow_q1' => '① Is the user authenticated?',
    'guide_flow_q2' => '② Is the requested action create, read, update or delete?',
    'guide_flow_q3' => '③ Does any of the user\'s Roles have MASTER?',
    'guide_flow_q4' => '④ Resolve the scope: active company in the session (that company\'s grants + globals) — or, with no company/multi-company off, only globals',
    'guide_flow_q5' => '⑤ Does the obj_key exist in the BARE map, with can_{action} = true on some active Role?',
    'guide_flow_q6' => '⑥ Missed the bare map and the key is qualified (contains "::")? Consult the QUALIFIED map (page::obj_key)',
    'guide_flow_no' => 'DENIED',
    'guide_flow_granted' => '✅ ACCESS GRANTED',
    'guide_flow_denied' => '🚫 ACCESS DENIED',

    // Setup tab - Prerequisite
    'guide_setup_prereq' => '<strong>Prerequisite (human execution — do not automate on deploy):</strong> Run <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan migrate</code> to create the Ptah tables, and <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan db:seed --class=Ptah\\Seeders\\DefaultCompanySeeder</code> to create the default company.',

    // Setup — Step 1
    'guide_s1_title' => 'Register Departments <span class="ptah-c-mod_subttl font-normal">(Optional)</span>',
    'guide_s1_desc' => 'Group your Roles into departments for better organization.',
    'guide_s1_btn' => 'Go to Departments →',
    'guide_s1_body' => 'Departments are optional logical groupings for your Roles. Useful when the system has many profiles.',
    'guide_s1_example' => 'Example',
    'guide_s1_ex_it' => 'Department <strong>IT</strong> → Roles: Developer, DevOps, IT Support',
    'guide_s1_ex_sales' => 'Department <strong>Sales</strong> → Roles: Seller, Sales Manager, SDR',
    'guide_s1_ex_fin' => 'Department <strong>Finance</strong> → Roles: Financial Analyst, Controller',

    // Setup — Step 2
    'guide_s2_title' => 'Register Pages and Objects',
    'guide_s2_desc' => 'Register the system modules and what can be controlled in them.',
    'guide_s2_btn' => 'Go to Pages →',
    'guide_s2_body' => 'A <strong>Page</strong> represents a module or section of the system (ex: <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">admin.sales</code>). Each page can have multiple <strong>Objects</strong> — representing granular elements such as buttons, fields or actions. An <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">obj_key</code> is only unique within its own Page (more precisely, Page + section); if the same <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">obj_key</code> exists on another Page, use the QUALIFIED key <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">page::obj_key</code> (or <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">page::section::obj_key</code>) to disambiguate — see the <strong>Code Examples</strong> tab.',
    'guide_s2_page_title' => '📄 Page Example',
    'guide_s2_page_slug' => 'Slug',
    'guide_s2_page_name' => 'Name',
    'guide_s2_page_icon' => 'Icon',
    'guide_s2_obj_title' => '🔑 Objects of this Page',

    // Setup — Step 3
    'guide_s3_title' => 'Create Roles and define permissions',
    'guide_s3_desc' => 'Create access profiles and configure which objects each profile can access.',
    'guide_s3_btn' => 'Go to Roles →',
    'guide_s3_body' => 'Create a Role with name and color. Then click <strong>🔑 Permissions</strong> to define which objects this Role can <em>Read, Create, Edit and Delete</em>.',
    'guide_s3_ex_title' => 'Example: Role "Standard Seller"',
    'guide_s3_col_obj' => 'Object',
    'guide_s3_col_read' => 'Read',
    'guide_s3_col_create' => 'Create',
    'guide_s3_col_edit' => 'Edit',
    'guide_s3_col_delete' => 'Delete',
    'guide_s3_note' => '↑ Seller can create orders but cannot see discounts and cannot export without restriction. Unchecking "Read" on an object that is a CRUD screen\'s `permissionIdentifier` now closes the WHOLE screen (HTTP 403) for whoever lacks it — not just a hidden field anymore.',

    // Setup — Step 4
    'guide_s4_title' => 'Link users to Roles',
    'guide_s4_desc' => 'Assign one or more Roles to each user, with company scope.',
    'guide_s4_btn' => 'Go to Users →',
    'guide_s4_body' => 'On the Access Control screen, click <strong>🔑 Manage Access</strong> next to the user. Select a Role and a Company (or "Global" for scope-free access).',
    'guide_s4_ex_title' => 'Example: User <strong>John Silva</strong>',
    'guide_s4_ex1' => 'Role <strong>Admin</strong> at company <strong>Company A Ltda</strong> <span class="ptah-c-mod_subttl">→ full access in Company A</span>',
    'guide_s4_ex2' => 'Role <strong>Reader</strong> at company <strong>Company B SA</strong> <span class="ptah-c-mod_subttl">→ read-only in Company B</span>',

    // Setup — Step 5
    'guide_s5_title' => 'Use permissions in code',
    'guide_s5_desc' => 'See the "Code Examples" tab for full details.',
    'guide_s5_btn' => 'See examples →',
    'guide_s5_body' => 'Use the helper <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_can(\'object.key\', \'read\')</code> in Blade views or the middleware <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah.can:object.key,read</code> in routes to protect access.',
    'guide_s5_permid_note' => 'On a Ptah CRUD screen (<code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Ptah\\Livewire\\BaseCrud\\BaseCrud</code>), you don\'t need to call the helper by hand: configure <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissions.permissionIdentifier</code> in the CrudConfig and the component itself already requires <em>create/update/delete</em> — and also <em>read</em>: without the permission, the screen responds HTTP 403 before the listing is even queried. With no <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissionIdentifier</code> configured, the CRUD stays open (grants are never consulted). After registering the Page/Objects, run <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan ptah:permission:sync</code> to check/generate the expected permission columns.',

    // Setup — Column-level permission (colsPermission, optional)
    'guide_s_col_title' => 'Restrict columns by permission (optional)',
    'guide_s_col_desc' => 'Hide an entire CRUD column from whoever lacks read permission on that object.',
    'guide_s_col_body' => 'In the CrudConfig, tag the column with <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code> pointing at the <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">obj_key</code> that controls access to it. Required order: 1) register the Object (Step 2); 2) grant <em>Read</em> to the Roles that should see the column (Step 3); 3) only then tag <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code> on the column. This also applies to exports — the column disappears from the generated file, not just from the screen.',
    'guide_s_col_warn' => '⚠️ A column tagged with <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code> is born CLOSED: hidden from EVERYONE until a read grant exists for that object — there is no grace period. A column without the tag stays public, as it always was.',

    // FAQ items
    'guide_faq_q1' => 'What happens if the user has no Role?',
    'guide_faq_a1' => 'Without any Role, the user will not have access to any controlled object. Checks with <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_can()</code> return <strong>false</strong> and the middleware <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah.can</code> returns HTTP 403.',
    'guide_faq_q2' => 'Can a user have more than one Role?',
    'guide_faq_a2' => 'Yes! A user can have multiple Roles, including in different companies. If ANY of the user\'s Roles has the requested permission, access is granted — as long as that Role is active, the binding is active in the resolved scope, and the Object is active on an active Page (the 4 activity conditions).',
    'guide_faq_q3' => 'What is the MASTER Role and when should I use it?',
    'guide_faq_a3' => 'A MASTER Role bypasses <strong>all</strong> permission checks, granting unrestricted access — and is <strong>global</strong>, no matter which company the binding carries. Use exclusively for system superadmins. The interface prevents a 2nd MASTER, but that is application-level validation (not the database): it is a possible race, not a schema guarantee.',
    'guide_faq_q4' => 'How does company scope work?',
    'guide_faq_a4' => 'When linking a user to a Role, you can specify a Company. (a) With an active company in the session: counts that company\'s grants + the global ones (a binding with company <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">NULL</code>). (b) With no company selected — or <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_MULTI_COMPANY=false</code>: only globals count. (c) MASTER follows neither rule — it is always global.',
    'guide_faq_q5' => 'Are permissions cached?',
    'guide_faq_a5' => 'Yes, by generation: the cache key embeds global and per-user counters, bumped when a Role/RolePermission/UserRole/PageObject/Page changes. Invalidation is instant on any cache driver — including bulk revocations. Manually clearing the framework cache is never required in the normal flow.',
    'guide_faq_q6' => 'Can I create Pages and Objects automatically via code?',
    'guide_faq_a6' => 'Yes. Use the seeder or create records in <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Ptah\Models\PtahPage</code> (the Page) and <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Ptah\Models\PageObject</code> (the Object) directly. Prefer a seeder or <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan ptah:permission:sync</code> over a data migration: the package\'s migrations are auto-discovered and fire on any host\'s <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan migrate</code>, even when the feature is unused.',
    'guide_faq_q7' => 'What happens if I delete an Object that already has defined permissions?',
    'guide_faq_a7' => 'The permission table entries associated with the object are cascade-removed (irreversible). Roles that had that object lose permission automatically. MASTER users are not affected (bypass). Reversible alternative: mark the Object inactive instead of deleting it — also revokes access, without losing the bindings.',
    'guide_faq_q8' => 'How to audit who accessed what?',
    'guide_faq_a8' => 'Enable <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT=true</code> in .env — logs GRANTED accesses. Denied ones also need <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_DENIED=true</code> (default: true); MASTER accesses need <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_MASTER=true</code> (default: false). Column-level checks are never audited. Access the log at <a href=":audit_url" class="text-primary underline">Audit</a>.',
    'guide_faq_q9' => 'Why can\'t this user do X?',
    'guide_faq_a9' => 'Run <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan ptah:permission:why {user} {obj_key} --action=read --company=</code>. It prints the single most specific missing piece, in this order: nonexistent object → inactive object → inactive page → no active Role → no binding → <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">can_{action}=false</code> → trashed binding → grant scoped to a different company → grant only on a different Page (suggesting the qualified key). It runs with auditing off, so it never pollutes <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_permission_audits</code>.',
    'guide_faq_q10' => 'Does unchecking "Read" hide the whole screen?',
    'guide_faq_a10' => 'Yes, when the CRUD has <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissions.permissionIdentifier</code> configured: <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">render()</code> aborts with HTTP 403 before the listing is even queried, and export/print follow the same rule. <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">can_read</code> defaults to <strong>true</strong>, so no existing binding changes behavior — it only kicks in for whoever explicitly unchecks "Read". With no <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissionIdentifier</code> configured, the screen stays open.',
    'guide_faq_help_title' => 'Need more help?',
    'guide_faq_help_body' => 'Check the <strong>Overview</strong> to understand the architecture, the <strong>Step by Step</strong> to configure, and the <strong>Code Examples</strong> to integrate into your project.',

    // Rodape do guia. O numero em si nao e traduzivel; a chave e para o tooltip.
    'guide_version_title' => 'Installed Ptah version',

    /*
    |--------------------------------------------------------------------------
    | CRUD Config (crud-config.blade.php)
    |--------------------------------------------------------------------------
    */
    // Button & header
    'cfg_btn_title' => 'Configure CRUD',

    // Sidebar nav
    'cfg_nav_cols' => 'Columns',
    'cfg_nav_actions' => 'Actions',
    'cfg_nav_filters' => 'Custom Filters',
    'cfg_nav_styles' => 'Styles',
    'cfg_nav_joins' => 'JOINs',
    'cfg_nav_general' => 'General',
    'cfg_nav_permissions' => 'Permissions',
    'cfg_nav_hooks' => 'Lifecycle Hooks',
    'cfg_nav_notifications' => 'Notifications',

    // Top bar tab titles
    'cfg_tab_title_cols' => 'Column Configuration',
    'cfg_tab_title_actions' => 'Row Actions',
    'cfg_tab_title_filters' => 'Custom Filters',
    'cfg_tab_title_styles' => 'Conditional Styles',
    'cfg_tab_title_joins' => 'Configured JOINs',
    'cfg_tab_title_general' => 'General Settings',
    'cfg_tab_title_permissions' => 'Permissions & Access',
    'cfg_tab_title_hooks' => 'Lifecycle Hooks',
    'cfg_tab_title_notifications' => 'Notification Rules',

    // Top bar tab descriptions
    'cfg_tab_desc_cols' => 'Define, sort and configure each table column',
    'cfg_tab_desc_actions' => 'Buttons and links displayed on each row',
    'cfg_tab_desc_filters' => 'Advanced filters with relations and aggregations',
    'cfg_tab_desc_styles' => 'Style rows based on data conditions',
    'cfg_tab_desc_joins' => 'SQL JOINs between tables — without relying on Eloquent relationships',
    'cfg_tab_desc_general' => 'Cache, export, appearance and behavior',
    'cfg_tab_desc_permissions' => 'Laravel Gates and button visibility',
    'cfg_tab_desc_hooks' => 'Custom logic (inline expression or class) before/after create/update operations',
    'cfg_tab_desc_notifications' => 'Rules that turn create/update/delete events into user notifications',

    // Lifecycle Hooks tab
    'cfg_hooks_info_title' => 'Dynamic Logic (Lifecycle Hooks)',
    'cfg_hooks_info_desc' => 'Write a safe inline expression OR reference a PHP class with the @ syntax. Inline hooks do NOT run arbitrary PHP (no eval): they are evaluated in a sandbox and can only reshape the data. Errors are logged but won\'t break the save operation.',
    'cfg_hooks_before_create' => 'Before Create',
    'cfg_hooks_before_create_desc' => 'Runs before inserting a new record. Inline: return merge(data, {...}). Class: modify $data by reference. Variables: data, record, user.',
    'cfg_hooks_after_create' => 'After Create',
    'cfg_hooks_after_create_desc' => 'Runs after creating the record. For side effects (events, cache, logging) use a hook class. Variables: record (Model), data (array).',
    'cfg_hooks_before_update' => 'Before Update',
    'cfg_hooks_before_update_desc' => 'Runs before updating an existing record. Inline: return merge(data, {...}). Class: modify $data by reference. Variables: data, record, user.',
    'cfg_hooks_after_update' => 'After Update',
    'cfg_hooks_after_update_desc' => 'Runs after updating the record. For side effects (events, cache, logging) use a hook class. Variables: record (Model), data (array).',
    'cfg_hooks_example' => 'Example',
    'cfg_hooks_example_syntax' => 'Two syntaxes available:',
    'cfg_hooks_example_inline' => 'Inline expression (sandboxed, no eval):',
    'cfg_hooks_example_class' => 'PHP Class (recommended):',
    'cfg_hooks_warning_title' => 'Security Warning',
    'cfg_hooks_warning_desc' => 'Inline hooks are evaluated as a safe expression (symfony/expression-language), not as PHP — available functions: merge, now, upper, lower, slug, uuid. For complex logic or side effects, use PHP classes (@MyHooks::method). Only administrators should have access to this configuration.',

    // Notifications tab (config-driven CRUD notifications)
    'cfg_notif_off_title' => 'Notification module disabled',
    'cfg_notif_off_desc' => 'CRUD notifications need the opt-in ptah_notifications table. Three steps, run once per environment:',
    'cfg_notif_off_step_env' => 'Set <code class="px-1 rounded bg-slate-100">PTAH_MODULE_NOTIFICATIONS=true</code> in your .env file.',
    'cfg_notif_off_step_publish' => 'Publish the migration: <code class="px-1 rounded bg-slate-100">php artisan vendor:publish --tag=ptah-notifications</code>',
    'cfg_notif_off_step_migrate' => 'Run it: <code class="px-1 rounded bg-slate-100">php artisan migrate</code>',
    'cfg_notif_trait_missing' => 'This model does not use the :trait trait yet — these rules will never fire. Add `use :trait;` to the model.',
    'cfg_notif_empty' => 'No notification rules yet',
    'cfg_notif_empty_hint' => 'Add a rule below to notify users when a record is created, updated or deleted.',
    'cfg_notif_edit_btn' => 'Edit',
    'cfg_notif_remove_btn' => 'Remove',
    'cfg_notif_remove_confirm' => 'Remove this notification rule?',
    'cfg_notif_form_new' => 'New notification rule',
    'cfg_notif_form_editing' => 'Editing',
    'cfg_notif_event_label' => 'Event',
    'cfg_notif_event_created' => 'Created',
    'cfg_notif_event_updated' => 'Updated',
    'cfg_notif_event_deleted' => 'Deleted',
    'cfg_notif_type_label' => 'Type',
    'cfg_notif_type_info' => 'Info',
    'cfg_notif_type_success' => 'Success',
    'cfg_notif_type_warning' => 'Warning',
    'cfg_notif_type_danger' => 'Danger',
    'cfg_notif_audience_label' => 'Audience',
    'cfg_notif_audience_user' => 'Specific user',
    'cfg_notif_audience_role' => 'Role',
    'cfg_notif_audience_staff' => 'All staff',
    'cfg_notif_audience_value_label' => 'Audience value',
    'cfg_notif_audience_value_placeholder' => 'user id or role name',
    'cfg_notif_audience_count' => ':count recipient(s)',
    'cfg_notif_title_label' => 'Title',
    'cfg_notif_body_label' => 'Body',
    'cfg_notif_placeholders_hint' => 'Available placeholders (replaced with the record\'s column values):',
    'cfg_notif_url_label' => 'URL',
    'cfg_notif_action_label_label' => 'Action label',
    'cfg_notif_category_label' => 'Category',
    'cfg_notif_icon_label' => 'Icon',
    'cfg_notif_notify_self_label' => 'Notify the author',
    'cfg_notif_notify_self_hint' => 'By default, the user who triggered the event is excluded.',
    'cfg_notif_cancel_edit' => 'Cancel',
    'cfg_notif_btn_update' => 'Update rule',
    'cfg_notif_btn_add' => 'Add rule',

    // Columns tab — table
    'cfg_col_table_title' => 'Table Columns',
    'cfg_col_table_hint' => 'Drag to reorder. Click ✏ to edit.',
    'cfg_col_th_field' => 'Physical Field',
    'cfg_col_th_label' => 'Label',
    'cfg_col_th_type' => 'Type',
    'cfg_col_th_renderer' => 'Renderer',
    'cfg_col_th_mask' => 'Mask',
    'cfg_col_th_save' => 'Save',
    'cfg_col_th_filterable' => 'Filterable',
    'cfg_col_th_actions' => 'Actions',
    'cfg_col_empty' => 'No columns configured. Add below.',
    'cfg_col_remove_confirm' => "Remove column ':col'?",

    // Columns tab — form
    'cfg_col_form_editing' => '✏ Editing column',
    'cfg_col_form_new' => '+ New Column',
    'cfg_col_cancel_edit' => 'Cancel editing',
    'cfg_col_subtab_basic' => 'Basic',
    'cfg_col_subtab_display' => 'Display',
    'cfg_col_subtab_mask' => 'Mask',
    'cfg_col_subtab_validation' => 'Validation',
    'cfg_col_subtab_relation' => 'Relation',
    'cfg_col_subtab_sd' => 'SearchDropdown',
    'cfg_col_subtab_totalizer' => 'Totalizer',

    // Columns tab — Basic fields
    'cfg_col_field_label' => 'Physical Field (DB) *',
    'cfg_col_logic_label' => 'Label (display)',
    'cfg_col_sql_label' => 'SQL Source',
    'cfg_col_type_label' => 'Type',
    'cfg_col_align_label' => 'Alignment',
    'cfg_col_align_left' => 'Left',
    'cfg_col_align_center' => 'Center',
    'cfg_col_align_right' => 'Right',
    'cfg_col_cb_save' => 'Include in Form (Save)',
    'cfg_col_cb_required' => 'Required',
    'cfg_col_default_value' => 'Default value on New',
    'cfg_tip_cols_default_value' => 'Pre-filled when the user clicks New. For a boolean: 1 or 0.',
    'cfg_col_cb_filterable' => 'Filterable',
    'cfg_col_cb_filter_multiple' => 'Filter by more than one',
    'cfg_col_cb_readonly' => 'Read-only',

    // Columns tab — column-level permission (requires the "permissions" module)
    'cfg_col_permission_label' => 'Visibility permission',
    'cfg_col_permission_none' => 'None (everyone sees it)',
    'cfg_col_permission_hint' => 'Marking a column here hides it from everyone — including today\'s viewers — until access is granted to a role for this key.',
    'cfg_col_permission_badge_title' => 'Gated by permission key: :key',

    // Type options
    'cfg_col_type_text' => 'text — Text',
    'cfg_col_type_number' => 'number — Number',
    'cfg_col_type_date' => 'date — Date',
    'cfg_col_type_datetime' => 'datetime — Date & Time',
    'cfg_col_type_select' => 'select — Selection',
    'cfg_col_type_sd' => 'searchdropdown — Relational Search',
    'cfg_col_type_boolean' => 'boolean — Yes/No',
    'cfg_col_type_textarea' => 'textarea — Long Text',
    'cfg_col_type_image' => 'image — Image with Preview',

    // Image input
    'image_pick_file' => 'Pick a file…',
    'image_preview_label' => 'preview',
    'image_uploading' => 'Uploading…',
    'image_remove_file' => 'Remove file',
    'image_or_url' => 'or paste a URL',
    'image_error_size' => 'The file must not exceed :max KB.',
    'image_error_type' => 'Allowed file types: :types.',
    'image_error_mime' => 'Invalid file: please upload an image (SVG is not allowed).',

    // Cell style
    'cfg_col_cell_style_title' => 'Cell Style',
    'cfg_col_cell_preview' => 'Preview:',
    'cfg_col_cell_example' => 'Example value',

    // Renderer
    'cfg_col_renderer_badge_map' => 'Badge Mapping',
    'cfg_col_renderer_add_badge' => '+ Add badge',
    'cfg_col_renderer_bool_true' => 'True Text',
    'cfg_col_renderer_bool_false' => 'False Text',
    'cfg_col_renderer_currency' => 'Currency',
    'cfg_col_renderer_decimals' => 'Decimal Places',
    'cfg_col_renderer_url_tmpl' => 'URL Template',
    'cfg_col_renderer_link_label' => 'Link label (optional)',
    'cfg_col_renderer_new_tab' => 'Open in new tab',
    'cfg_col_renderer_width' => 'Width (px)',
    'cfg_col_renderer_height' => 'Height (px, optional)',
    'cfg_col_renderer_max_chars' => 'Max Characters',
    'cfg_col_renderer_max_val' => 'Maximum Value',
    'cfg_col_renderer_color' => 'Color',
    'cfg_col_renderer_max_stars' => 'Max Stars',
    'cfg_col_renderer_duration' => 'Input Unit',
    'cfg_col_renderer_qr_size' => 'Size',

    // Mask sub-tab
    'cfg_col_mask_label' => 'Input Mask',
    'cfg_col_mask_transform' => 'Transform before Saving',

    // Validation sub-tab
    'cfg_col_valid_email' => 'Valid e-mail',
    'cfg_col_valid_url' => 'Valid URL',
    'cfg_col_valid_integer' => 'Integer',
    'cfg_col_valid_numeric' => 'Numeric',
    'cfg_col_valid_cpf' => 'Valid CPF',
    'cfg_col_valid_cnpj' => 'Valid CNPJ',
    'cfg_col_valid_phone' => 'Valid phone',
    'cfg_col_valid_alpha' => 'Letters only',
    'cfg_col_valid_alphanum' => 'Letters + numbers',
    'cfg_col_valid_ncm' => 'Valid NCM (8 digits)',
    'cfg_col_valid_min' => 'Minimum Value (min:X)',
    'cfg_col_valid_max' => 'Maximum Value (max:X)',
    'cfg_col_valid_min_len' => 'Minimum Length (minLength:X)',
    'cfg_col_valid_max_len' => 'Maximum Length (maxLength:X)',
    'cfg_col_valid_regex' => 'Custom Regex',
    'cfg_col_valid_digits' => 'Exactly N Digits (digits:N)',
    'cfg_col_valid_digits_btw' => 'Digits Between N and M (digitsBetween:N,M)',
    'cfg_col_valid_after' => 'Date After (after:date)',
    'cfg_col_valid_before' => 'Date Before (before:date)',
    'cfg_col_valid_date_fmt' => 'Date Format (dateFormat:format)',
    'cfg_col_valid_confirmed' => 'Confirmation (confirmed:field)',
    'cfg_col_valid_unique' => 'Unique (unique:Model,field)',
    'cfg_col_valid_in' => 'Allowed Values (in:a,b,c)',
    'cfg_col_valid_not_in' => 'Forbidden Values (notIn:a,b,c)',
    'cfg_col_valid_rules_active' => 'Active rules:',

    // Relation sub-tab
    'cfg_col_rel_name' => 'Eloquent Relation',
    'cfg_col_rel_display' => 'Display Field',

    // Totalizer sub-tab
    'cfg_col_total_enable' => 'Enable Totalizer on this Column',

    // Column save buttons
    'cfg_col_btn_save' => 'Save Column Changes',
    'cfg_col_btn_add' => 'Add Column',

    // Columns > Basic extra
    'cfg_col_select_opts' => 'Select Options',
    'cfg_col_custom_method' => 'Custom Method (PHP)',
    'cfg_col_method_raw_label' => 'colsMetodoRaw — Render return as raw HTML (no escape)',
    'cfg_col_method_syntax' => 'View syntax and examples',
    'cfg_col_order_by' => 'Alternative sort (colsOrderBy)',

    // Columns > Cell Style extra labels
    'cfg_col_cell_style_hint' => 'Applied to the cell content wrapper',
    'cfg_col_cell_min_width' => 'Min Width (colsMinWidth)',
    'cfg_col_cell_icon_prefix' => 'Prefix Icon (colsCellIcon)',
    'cfg_col_cell_tw_class' => 'Tailwind Class / Extra CSS',

    // Columns > Renderer select options
    'cfg_col_renderer_label' => 'Renderer',
    'cfg_col_renderer_none' => '— None (raw value) —',
    'cfg_col_renderer_opt_badge' => 'badge — Colored badge by value',
    'cfg_col_renderer_opt_pill' => 'pill — Rounded pill',
    'cfg_col_renderer_opt_boolean' => 'boolean — Yes / No',
    'cfg_col_renderer_opt_money' => 'money — Monetary value',
    'cfg_col_renderer_opt_date' => 'date — Date (d/m/Y)',
    'cfg_col_renderer_opt_datetime' => 'datetime — Date and Time',
    'cfg_col_renderer_opt_link' => 'link — Clickable link',
    'cfg_col_renderer_opt_image' => 'image — Thumbnail',
    'cfg_col_renderer_opt_truncate' => 'truncate — Truncated text',
    'cfg_col_renderer_group_data' => 'Data',
    'cfg_col_renderer_opt_number' => 'number — Formatted number (1,234.56)',
    'cfg_col_renderer_opt_filesize' => 'filesize — File size (KB/MB)',
    'cfg_col_renderer_opt_duration' => 'duration — Duration (1h 35min)',
    'cfg_col_renderer_opt_code' => 'code — Monospace code',
    'cfg_col_renderer_opt_color_sw' => 'color — Hex color swatch',
    'cfg_col_renderer_group_visual' => 'Visual',
    'cfg_col_renderer_opt_progress' => 'progress — Progress bar',
    'cfg_col_renderer_opt_rating' => 'rating — Star rating',
    'cfg_col_renderer_opt_qrcode' => 'qrcode — QR Code (via JS)',

    // Columns > Mask extra
    'cfg_col_valid_hint' => 'Additional rules beyond <strong>Required</strong> (configured in Basic tab).',

    // Columns > SearchDropdown
    'cfg_col_sd_search_mode' => 'Search Mode',
    'cfg_col_sd_mode_service' => 'Custom Service',
    'cfg_col_sd_model' => 'Model (relative to App\\Models)',
    'cfg_col_sd_service' => 'Service (relative to App\\Services)',
    'cfg_col_sd_method' => 'Service Method',
    'cfg_col_sd_value_field' => 'Value Field (value)',
    'cfg_col_sd_label_field' => 'Label Field (label)',
    'cfg_col_sd_label_two' => 'Label Two (optional)',
    'cfg_col_sd_label_three' => 'Label Three (optional)',
    'cfg_col_sd_order_by' => 'Sort order (orderByRaw)',
    'cfg_col_sd_limit' => 'Results Limit',
    'cfg_col_sd_filters' => 'Static Filters (JSON)',
    'cfg_col_sd_init_with_data' => 'Load the list before typing (start with the list loaded)',
    'cfg_col_sd_init_with_data_hint' => 'When off, the dropdown stays empty until the user types a search term — lighter for very large tables.',
    'cfg_col_sd_start_list' => 'List position',
    'cfg_col_sd_start_list_bottom' => 'Below the field (default)',
    'cfg_col_sd_start_list_top' => 'Above the field',
    'cfg_col_sd_array_search' => 'Extra search columns (comma-separated)',
    'cfg_col_sd_array_search_hint' => 'Columns also matched by the search term besides the label, e.g. cnpj,email.',
    'cfg_col_sd_mask_one' => 'Label mask',
    'cfg_col_sd_mask_two' => 'Label Two mask',
    'cfg_col_sd_mask_three' => 'Label Three mask',

    // Columns > Totalizer extra
    'cfg_col_total_func' => 'Function',
    'cfg_col_total_format' => 'Format',
    'cfg_col_total_sum' => 'SUM — Sum',
    'cfg_col_total_avg' => 'AVG — Average',
    'cfg_col_total_count' => 'COUNT — Count',
    'cfg_col_total_min' => 'MIN — Minimum',
    'cfg_col_total_max' => 'MAX — Maximum',

    // Filter aggregate options
    'cfg_filter_agg_sum' => 'SUM — sum of values',
    'cfg_filter_agg_count' => 'COUNT — record count',
    'cfg_filter_agg_avg' => 'AVG — average',
    'cfg_filter_agg_max' => 'MAX — maximum value',
    'cfg_filter_agg_min' => 'MIN — minimum value',
    'cfg_filter_agg_hint' => 'Only fill if you want to filter by a calculated value (ex: SUM >= 100).',

    // Shared operator options
    'op_eq' => '= (equals)',
    'op_eq2' => '== (equals)',
    'op_neq' => '!= (different)',
    'op_like' => 'LIKE (contains text)',
    'op_gt' => '> (greater than)',
    'op_lt' => '< (less than)',
    'op_gte' => '>= (greater or equal)',
    'op_lte' => '<= (less or equal)',
    'op_style_case_hint' => 'Exact as in the database (case-sensitive).',

    // base-crud
    'crud_no_config' => 'BaseCrud configuration not found for',

    // Columns > Select options placeholder & inline hint
    'cfg_col_select_opts_ph' => 'key;Label;;key2;Label2',
    'cfg_col_select_fmt_hint' => 'Format: <code class="px-1 rounded bg-slate-100">key;Label</code> separated by <code class="px-1 rounded bg-slate-100">;;</code>',

    // Columns > Cell icon hint
    'cfg_col_cell_icon_hint' => 'CSS class of the icon (Boxicons, FontAwesome...)',

    // Columns > Badge / Pill map
    'cfg_col_badge_map_hint' => 'Each entry maps a database value to a label and color.',
    'cfg_col_badge_label_ph' => 'label',

    // Columns > Boolean renderer placeholder
    'cfg_col_bool_false_ph' => 'No',

    // Columns > Currency options
    'cfg_col_currency_brl' => 'BRL — Brazilian Real',
    'cfg_col_currency_usd' => 'USD — Dollar',
    'cfg_col_currency_eur' => 'EUR — Euro',

    // Columns > Mask select options
    'cfg_col_mask_none' => '— No mask —',
    'cfg_col_mask_grp_monetary' => 'Monetary',
    'cfg_col_mask_ean13' => 'ean13 — 0000000000000 (13 digits)',
    'cfg_col_mask_grp_vehicle' => 'Vehicles',
    'cfg_col_mask_uppercase_opt' => 'uppercase — automatic UPPERCASE',
    'cfg_col_mask_plate_sfx' => '(upper. + alphanum.)',
    'cfg_col_mask_trim_opt' => 'trim — Remove spaces from edges',
    'cfg_col_mask_transform_save' => '⚡ Transformation applied on save:',
    'cfg_col_mask_plate_case' => '(uppercase + alphanumeric)',

    // Columns > Validation inline hints
    'cfg_col_valid_confirmed_hint' => 'Confirmation field name in the form',
    'cfg_col_valid_unique_hint' => 'Automatically ignores the record being edited',

    // Columns > Relation inline hints
    'cfg_col_rel_name_hint' => 'Relation method name on the Model',
    'cfg_col_rel_nested_title' => '🔗 Nested Relation (Dot Notation)',
    'cfg_col_rel_nested_desc' => 'Use when data is at multiple levels:',
    'cfg_col_rel_nested_auto' => 'Eager loading is automatic. The last segment is the field; the previous ones are the relations.',
    'cfg_col_rel_nested_label' => 'Dot Notation Path',

    // Columns > SearchDropdown type hint
    'cfg_col_sd_type_hint' => 'Configuration for type <strong>searchdropdown</strong>. Available only when the column type is SearchDropdown.',

    // Filter > field inline hints
    'cfg_filter_field_hint' => 'Unique name for this filter. Does not need to exist in the database.',
    'cfg_filter_rel_method_hint' => 'Relation method name on the Model (ex: <code class="px-1 rounded bg-slate-100">supplier</code>, <code class="px-1 rounded bg-slate-100">stockMovements</code>).',
    'cfg_filter_rel_col_hint' => 'Column inside the related table that will be filtered.',

    // Filter > guide box titles & descriptions
    'cfg_filter_guide_s1_title' => '① Simple filter — direct field in the table',
    'cfg_filter_guide_s1_desc' => 'Use when the field you want to filter is in the model\'s own table.',
    'cfg_filter_guide_s2_title' => '② Filter via relation — whereHas',
    'cfg_filter_guide_s2_desc' => 'Use when the field is in an Eloquent relation (ex: filter Products by Supplier name).',
    'cfg_filter_guide_s3_title' => '③ Aggregate filter — whereHas + Aggregate',
    'cfg_filter_guide_s3_desc' => 'Use to filter by calculated values within a relation (ex: products with total stock &gt; X).',
    'cfg_filter_guide_tip' => '<strong>Tip:</strong> The <em>Field</em> is just an internal identifier — it does not need to exist in the database. What matters for the query is the <em>whereHas</em> + <em>Relation Field</em>.',

    // Style > guide box
    'cfg_style_guide_intro' => 'The CSS style is applied to the <strong>entire row</strong> of the table when the condition is true. The <strong>Field</strong> must be a real model attribute (database column or relation).',
    'cfg_style_guide_ex2_title' => '② Highlight by numeric value',
    'cfg_style_guide_ex2_sample' => 'Example — critical stock ≤ 5',
    'cfg_style_guide_tip' => 'The CSS is applied as <code class="px-1 rounded bg-slate-100">style=""</code> directly on the <code class="px-1 rounded bg-slate-100">&lt;tr&gt;</code> tag.',

    // JOIN > guide box
    'cfg_join_guide_intro' => 'Configurable JOINs allow bringing columns from other tables <strong>without Eloquent relationships</strong>, with support for filtering, sorting and export.',
    'cfg_join_guide_ex1_title' => 'Simple example — 1 level',
    'cfg_join_guide_ex2_title' => 'Chained example — 2 JOINs (3 levels)',
    'cfg_join_guide_j1_title' => 'JOIN 1 — intermediate (no extra columns)',
    'cfg_join_guide_j2_title' => 'JOIN 2 — target table (with column)',
    'cfg_join_guide_chain_note' => 'The 2nd JOIN can use columns from the 1st JOIN in the ON condition — SQL is generated in sequence.',

    // JOIN > form inline hints
    'cfg_join_distinct_hint' => 'Avoids duplicate rows when the JOIN can generate multiple matches (1-to-many).',
    'cfg_join_selectraw_hint' => 'Each line defines a column: <code class="px-1 rounded bg-slate-100">table.column:alias</code>. The alias is how the field appears in Blade and filters. If you omit the alias, it will be auto-generated (ex: <code class="px-1 rounded bg-slate-100">suppliers.name</code> → <code class="px-1 rounded bg-slate-100">suppliers_name</code>).',
    'cfg_join_exist_err_prefix' => 'A JOIN for table',
    'cfg_join_exist_err_suffix' => 'already exists. Edit the existing one or use a different name.',
    'cfg_join_notice_title' => 'Next step: add the columns in the <span class="text-indigo-700">Columns</span> tab',
    'cfg_join_notice_footer' => 'For chained JOINs (3+ levels), set up an intermediate JOIN <em>without columns</em> and a second JOIN with the desired columns. See the guide above for the full example.',

    // Shared guide-box terms (reused across Columns/Filter/JOIN guides)
    'cfg_term_phys_name' => 'Physical Name',
    'cfg_term_sql_source' => 'SQL Source',
    'cfg_term_rel_name_ph' => '(relation name)',

    // General tab form hints
    'cfg_gen_display_name_ph' => 'e.g. Business Partners',
    'cfg_gen_display_name_hint' => 'Appears in the modal header and toolbar. Default: model name.',
    'cfg_gen_broadcast_off_hint' => 'Enable to configure the Echo channel and event that will trigger automatic table update.',
    'cfg_gen_broadcast_type' => 'Channel',
    'cfg_gen_broadcast_private' => 'Private (authorised by Broadcast::channel)',
    'cfg_gen_broadcast_presence' => 'Presence (authorised, knows who is connected)',
    'cfg_gen_broadcast_public' => 'Public (anyone with the key can subscribe)',
    'cfg_gen_broadcast_per_company' => 'One channel per company',
    'cfg_gen_broadcast_public_warn' => 'A public channel can be subscribed by anyone who has the websocket key, which ships in the page. Send no record data on it — only "something changed".',

    // JOIN notice box list items
    'cfg_join_notice_phys' => '<strong>Physical Name</strong> = the alias (ex: <code class="px-1 rounded bg-amber-100">supplier_name</code>)',
    'cfg_join_notice_sql' => '<strong>SQL Source</strong> = qualified SQL name (ex: <code class="px-1 rounded bg-amber-100">suppliers.name</code>) — enables filters and sorting',

    // JOIN guide box: rules list items
    'cfg_join_guide_rule_phys' => '<strong>Physical Name</strong> = alias declared in the Columns field above (ex: <code class="px-1 rounded bg-slate-100">product_name</code>)',
    'cfg_join_guide_rule_left' => '<strong>LEFT JOIN</strong> keeps records without a match (optional data). <strong>INNER JOIN</strong> filters only matching records.',

    // Columns > SQL Source info box (always-visible reference box)
    'cfg_col_field_guide_title' => 'Relationship between Physical Name and SQL Source:',
    'cfg_col_field_guide_phys_desc' => '= alias declared in the JOIN (ex: <code class="px-1 bg-white rounded">supplier_name</code>). This is how Blade accesses the value.',
    'cfg_col_field_guide_sql_desc' => '= qualified SQL name (ex: <code class="px-1 bg-white rounded">suppliers.name</code>). Used in <code class="px-1 bg-white rounded">WHERE</code> and <code class="px-1 bg-white rounded">ORDER BY</code>. <strong>Without this, filters won\'t work.</strong>',
    'cfg_col_field_guide_formats' => 'Accepted formats <span class="text-slate-400">(the system corrects automatically)</span>:',
    'cfg_col_field_guide_enc' => 'chained → extracted as',
    'cfg_col_field_guide_qualified' => '— qualified SQL (correct)',
    'cfg_col_field_guide_singular' => '— singular Eloquent → converted to',
    'cfg_col_sql_optional' => '(optional — only for JOIN columns)',
    'cfg_col_write_warn' => '⚠ <strong>Write</strong> must be disabled for JOIN columns — never write to external tables.',

    // Columns > Method syntax guide bullets
    'cfg_col_method_guide_sub' => 'replaced by the field value in the record',
    'cfg_col_method_guide_multi' => 'Multiple parameters separated by comma — each becomes a separate PHP argument',
    'cfg_col_method_guide_prefix' => 'is added automatically',

    // Badge/Pill renderer — color swatch tooltip names
    'color_green' => 'Green',
    'color_yellow' => 'Yellow',
    'color_red' => 'Red',
    'color_blue' => 'Blue',
    'color_indigo' => 'Indigo',
    'color_purple' => 'Purple',
    'color_pink' => 'Pink',
    'color_gray' => 'Gray',

    // Actions tab
    'cfg_act_tab_title' => 'Row Actions',
    'cfg_act_th_name' => 'Name',
    'cfg_act_th_type' => 'Type',
    'cfg_act_th_value' => 'Value / URL',
    'cfg_act_th_icon' => 'Icon',
    'cfg_act_th_color' => 'Color',
    'cfg_act_th_permission' => 'Permission',
    'cfg_act_remove_confirm' => 'Remove action?',
    'cfg_act_form_editing' => '✏️ Edit Action',
    'cfg_act_form_new' => '+ New Action',
    'cfg_act_cancel_edit' => 'Cancel editing',
    'cfg_act_name_label' => 'Action Name',
    'cfg_act_type_label' => 'Type',
    'cfg_act_value_label' => 'Value',
    'cfg_act_icon_label' => 'Icon (Boxicons CSS class)',
    'cfg_act_color_label' => 'Color',
    'cfg_act_permission_label' => 'Permission (optional)',
    'cfg_act_confirm_label' => 'Ask for confirmation',
    'cfg_act_confirm_message_label' => 'Confirmation message',
    'cfg_act_visible_when_label' => 'Show only when…',
    'cfg_act_visible_when_hint' => 'All rules must hold (AND). Without rules, the action shows on every row. For "is in"/"is not in", list the values separated by commas. Hiding is a screen matter: the action must still check on the server.',
    'cfg_act_visible_add_rule' => 'Add rule',
    'cfg_act_visible_remove_rule' => 'Remove rule',
    'cfg_act_visible_class_label' => 'Or a class that decides (@...)',
    'cfg_act_when_hidden_label' => 'When it does not apply',
    'cfg_act_when_hidden_hide' => 'Hide',
    'cfg_act_when_hidden_disable' => 'Show disabled',
    'cfg_act_disabled_reason_label' => 'Reason (tooltip)',
    'cfg_op_in_list' => 'is in',
    'cfg_op_not_in_list' => 'is not in',
    'cfg_tip_action_confirm' => 'Shows a confirmation before the action runs.',
    'cfg_tip_action_confirm_message' => 'Text of the confirmation. Blank uses "Are you sure?".',
    'cfg_act_type_link' => 'link — Redirect URL',
    'cfg_act_type_livewire' => 'livewire — Call method',
    'cfg_act_type_js' => 'javascript — Execute JS',
    'cfg_act_btn_save' => '💾 Save Changes',
    'cfg_act_btn_add' => '+ Add Action',

    // Filters tab
    'cfg_filter_guide_title' => 'How to use Custom Filters',
    'cfg_filter_remove_confirm' => 'Remove filter?',
    'cfg_filter_form_title' => '+ New Custom Filter',
    'cfg_filter_field_label' => 'Field',
    'cfg_filter_lbl_label' => 'Label',
    'cfg_filter_type_label' => 'Input Type',
    'cfg_filter_op_label' => 'Operator',
    'cfg_filter_rel_sep' => 'Eloquent Relation (optional)',
    'cfg_filter_rel_field' => 'Relation Field',
    'cfg_filter_aggregate' => 'Aggregation',
    'cfg_filter_agg_none' => '— None (direct filter) —',
    'cfg_filter_btn_add' => '+ Add Filter',
    'cfg_filter_type_text' => 'text — free text',
    'cfg_filter_type_number' => 'number — numeric',
    'cfg_filter_type_date' => 'date — date',
    'cfg_filter_type_select' => 'select — fixed list',

    // Styles tab
    'cfg_style_guide_title' => 'How to use Conditional Styles',
    'cfg_style_remove_confirm' => 'Remove style?',
    'cfg_style_preview_row' => 'Preview of this row',
    'cfg_style_form_title' => '+ New Conditional Style',
    'cfg_style_field_label' => 'Field',
    'cfg_style_op_label' => 'Operator',
    'cfg_style_val_label' => 'Value',
    'cfg_style_css_label' => 'Inline CSS',
    'cfg_style_preview_label' => 'Preview:',
    'cfg_style_presets' => 'Quick presets:',
    'cfg_style_preset_cancelled' => 'Cancelled',
    'cfg_style_preset_urgent' => 'Urgent',
    'cfg_style_preset_success' => 'Success',
    'cfg_style_preset_alert' => 'Alert',
    'cfg_style_preset_info' => 'Info',
    'cfg_style_btn_add' => '+ Add Style',

    // JOINs tab
    'cfg_join_guide_title' => 'How to use configurable JOINs',
    'cfg_join_remove_confirm' => "Remove JOIN with ':table'?",
    'cfg_join_edit_btn' => 'Edit',
    'cfg_join_remove_btn' => 'Remove',
    'cfg_join_no_cols_warn' => '⚠ No columns configured — the JOIN will be applied but will not add columns to SELECT.',
    'cfg_join_empty' => 'No JOINs configured',
    'cfg_join_empty_hint' => 'Use the form below to add the first JOIN',
    'cfg_join_form_editing' => 'Editing',
    'cfg_join_form_new' => '+ New JOIN',
    'cfg_join_type_label' => 'Type',
    'cfg_join_table_label' => 'Table',
    'cfg_join_left_col' => 'Left Column',
    'cfg_join_right_col' => 'Right Column',
    'cfg_join_distinct' => 'Apply DISTINCT',
    'cfg_join_cols_label' => 'Columns to select',
    'cfg_join_type_left' => 'LEFT JOIN — includes all main records',
    'cfg_join_type_inner' => 'INNER JOIN — only matches',
    'cfg_join_cancel_edit' => 'Cancel Edit',
    'cfg_join_btn_update' => 'Update JOIN',
    'cfg_join_btn_add' => '+ Add JOIN',
    'cfg_join_cols_show' => 'Columns',

    // General tab
    'cfg_gen_appearance' => 'Appearance',
    'cfg_gen_link_linha' => 'Row Link (colsLinkLinha)',
    'cfg_gen_broadcast_desc' => 'Silently updates the table when an Echo event is received.',
    'cfg_gen_display_name' => 'Display Name',
    'cfg_gen_display_name_singular' => 'Name of one record',
    'cfg_gen_display_name_singular_ph' => 'e.g. Business Partner',
    'cfg_gen_display_name_gender' => 'Title prefix',
    'cfg_tip_gen_display_name_singular' => 'Used in the modal title ("New Business Partner"). Falls back to the display name, then the model name.',
    'cfg_tip_gen_display_name_gender' => 'Grammatical gender of the name, for languages where "New" agrees with the noun (pt_BR: Novo / Nova).',
    'cfg_gen_table_class' => 'Table Class',
    'cfg_gen_thead_class' => 'Thead Class',
    'cfg_gen_compact' => 'Compact Mode',
    'crud_filter_by_cell' => 'Filter by this value',
    'crud_copy_cell' => 'Copy',
    'crud_copy_failed' => 'Could not copy',
    'crud_copied' => 'Copied',
    'cfg_gen_copy_cell' => 'Copy / filter buttons on cells',
    'cfg_tip_gen_copy_cell' => 'Shows copy and "filter by this value" buttons when the mouse rests on a cell.',
    'cfg_gen_sticky' => 'Sticky Header',
    'cfg_gen_totalizer' => 'Show Totalizer',
    'cfg_gen_cache' => 'Cache',
    'cfg_gen_cache_enabled' => 'Enabled',
    'cfg_gen_ttl' => 'TTL (seconds)',
    'cfg_gen_export' => 'Export',
    'cfg_gen_export_async' => 'Async Threshold (rows)',
    'cfg_gen_export_max' => 'Max Rows',
    'cfg_gen_export_orientation' => 'PDF Orientation',
    'cfg_gen_export_landscape' => 'Landscape',
    'cfg_gen_export_portrait' => 'Portrait',
    'cfg_gen_broadcast' => 'Real Time (Broadcast)',
    'cfg_gen_broadcast_enabled' => 'Enabled',
    'cfg_gen_channel' => 'Channel (channel)',
    'cfg_gen_event' => 'Event (.event)',

    // Permissions tab
    'cfg_perm_gates_title' => 'Access Gates',
    'cfg_perm_create' => 'Create',
    'cfg_perm_edit' => 'Edit',
    'cfg_perm_delete' => 'Delete',
    'cfg_perm_export' => 'Export',
    'cfg_perm_restore' => 'Restore',
    'cfg_perm_identifier' => 'Permission Identifier',
    'cfg_perm_visibility_title' => 'Button Visibility',
    'cfg_perm_btn_create' => 'Create Button',
    'cfg_perm_btn_edit' => 'Edit Button',
    'cfg_perm_btn_delete' => 'Delete Button',
    'cfg_perm_btn_trash' => 'Trash Button',

    // Footer
    'cfg_footer_cancel' => 'Cancel',
    'cfg_footer_save' => 'Save Configuration',
    'cfg_footer_unit_cols' => 'columns',
    'cfg_footer_unit_filters' => 'filters',
    'cfg_footer_unit_styles' => 'styles',

    /*
    |--------------------------------------------------------------------------
    | General
    |--------------------------------------------------------------------------
    */
    'unknown' => 'Unknown',

    /*
    |--------------------------------------------------------------------------
    | GroupBy
    |--------------------------------------------------------------------------
    */
    'groupby_label' => 'Grouped by :field',

    /*
    |--------------------------------------------------------------------------
    | Navbar & Sidebar
    |--------------------------------------------------------------------------
    */
    'navbar_dark_title' => 'Switch to dark mode',
    'navbar_light_title' => 'Switch to light mode',
    'navbar_admin_title' => 'Administration',
    'navbar_admin_company' => 'Company',
    'navbar_admin_departments' => 'Departments',
    'navbar_admin_roles' => 'Access Profiles',
    'navbar_admin_pages' => 'Pages & Objects',
    'navbar_admin_users' => 'Users & Permissions',
    'navbar_admin_audit' => 'Audit Log',
    'navbar_admin_guide' => 'Permissions Guide',
    'navbar_admin_menu' => 'Manage Menu',
    'navbar_admin_ai_models' => 'AI Models',
    'navbar_user_profile' => 'Profile',
    'crud_color_pick' => 'Pick a colour for :field',
    'crud_color_clear' => 'Clear the colour',
    'sidebar_jump_placeholder' => 'Jump to a screen',
    'sidebar_jump_clear' => 'Clear',
    'sidebar_jump_empty' => 'No screen matches that.',
    'navbar_user_logout' => 'Log out',

    // -------------------------------------------------------------------------
    // AI Agent Module
    // -------------------------------------------------------------------------
    'ai_widget_no_provider' => 'The assistant is not available: no AI provider is active. Ask an administrator to activate one.',
    'ai_config_created' => 'AI provider added.',
    'ai_config_updated' => 'AI provider updated.',
    'ai_error_auth' => 'The AI provider rejected the credential. Check the API key saved for this provider.',
    'ai_error_endpoint' => 'The AI provider address was not found. Check the endpoint saved for this provider.',
    'ai_error_rate_limit' => 'The AI provider is throttling requests. Wait a moment and try again.',
    'ai_error_model' => 'The AI provider does not serve the configured model. Check the model name.',
    'ai_error_schema' => 'The AI provider refused the request format. This is a configuration problem, not something you did — the details are in the application log.',
    'ai_error_unreachable' => 'Could not reach the AI provider. Check the endpoint and whether the service is running.',
    'ai_error_overloaded' => 'The AI provider is unavailable right now. Try again in a moment.',
    'ai_error_rejected' => 'The AI provider refused the request. The details are in the application log.',
    'ai_error_generic' => 'The AI request could not be completed. The details are in the application log.',
    // Returned to the MODEL, not to the user: it is what a tool answers
    // when it cannot be built or blows up, so the assistant can say that
    // one capability is down instead of the turn dying.
    'ai_tool_failed' => 'The tool :tool is unavailable right now.',
    'ai_tool_forbidden' => 'You do not have permission to use :tool. Tell the user instead of trying another tool.',
    'ai_message_too_long' => 'The message is too long (max. :max characters).',
    'ai_widget_hide_launcher' => 'Hide the assistant button',
    'ai_widget_show_launcher' => 'Show the assistant',
    'ai_widget_expand' => 'Expand to full screen',
    'ai_widget_collapse' => 'Back to the corner',
    // Attachments. The `ai_attach_note_*` strings go into the PROMPT, not
    // on screen: they tell the model a file did not make it, so it says so
    // instead of inventing content it was never given.
    'ai_attach_provider_no_docs' => ':name was refused: the provider :provider cannot receive documents. Attach an image or a text file, or pick another provider above.',
    'ai_attach_blocked_hint' => 'This provider does not take :formats.',
    'ai_attach_note_unsupported' => 'NOTE: :name could not be sent to :provider, which does not receive documents; say so instead of guessing its content.',
    'ai_attach_manifest' => 'The user attached the following to this message: :list.',
    'ai_attach_manifest_image' => ':name (image)',
    'ai_attach_manifest_document' => ':name (document)',
    'ai_attach_manifest_text' => ':name (text file, content included below)',
    'ai_attach_btn' => 'Attach a file',
    'ai_attach_hint' => 'Attach, paste (Ctrl+V) or drop a file',
    'ai_attach_drop' => 'Drop the file to attach it',
    'ai_attach_remove' => 'Remove :name',
    'ai_attach_too_many' => 'At most :max files per message.',
    'ai_attach_too_big' => ':name is over the :max KB limit.',
    'ai_attach_bad_type' => ':name is not an accepted type (:allowed).',
    'ai_attach_note_missing' => 'NOTE: the file :name did not arrive; do not answer about its content.',
    'ai_attach_note_unreadable' => 'NOTE: :name could not be read on this provider; say so instead of guessing its content.',
    'ai_attach_note_empty' => 'NOTE: :name yielded no readable text; say so instead of guessing.',
    'ai_attach_inline_header' => 'Content of the attached file :name:',
    'ai_attach_truncated' => '[... document truncated, it continues beyond this point ...]',
    'ai_widget_provider' => 'AI provider',
    'ai_widget_provider_default' => 'default',
    'ai_widget_title' => 'AI Assistant',    'ai_widget_placeholder' => 'Type a message…',
    'ai_widget_send' => 'Send',
    'ai_widget_new_chat' => 'New conversation',
    'ai_widget_unavailable' => 'AI assistant not available. Please configure a provider first.',
    'ai_widget_rate_limit' => 'Too many requests. Please wait a moment.',
    'ai_widget_error' => 'An error occurred. Please try again.',
    'ai_config_title' => 'AI Model Configuration',
    'ai_config_subtitle' => 'Manage AI providers and models used by the assistant.',
    'ai_config_new' => 'New configuration',
    'ai_config_name' => 'Name',
    'ai_config_label' => 'Display label',
    'ai_config_provider' => 'Provider',
    'ai_config_model' => 'Model',
    'ai_config_api_key' => 'API Key',
    'ai_config_api_key_leave_blank' => 'leave blank to keep current key',
    'ai_config_api_key_optional' => 'optional for Ollama',
    'ai_config_api_endpoint' => 'API Endpoint (optional)',
    'ai_config_endpoint' => 'Custom Endpoint (optional)',
    'ai_config_endpoint_hint' => 'Leave blank to use the provider default. Required for Ollama and self-hosted models.',
    'ai_config_max_tokens' => 'Max tokens',
    'ai_config_temperature' => 'Temperature',
    'ai_config_system_prompt' => 'System prompt',
    'ai_config_system_prompt_placeholder' => 'You are a helpful assistant…',
    'ai_config_system_prompt_hint' => 'Optional instruction sent before every conversation.',
    'ai_config_notes' => 'Notes',
    'ai_config_is_active' => 'Active',
    'ai_config_active' => 'Active',
    'ai_config_inactive' => 'Inactive',
    'ai_config_status' => 'Status',
    'ai_config_default' => 'Default',
    'ai_config_is_default' => 'Default',
    'ai_config_set_default' => 'Set as default',
    'ai_config_set_default_ok' => 'Default model updated.',
    'ai_config_saved' => 'Configuration saved.',
    'ai_config_deleted' => 'Configuration deleted.',
    'ai_config_how_to_title' => 'How to configure an AI provider',
    'ai_config_how_to_intro' => 'Choose a provider below and follow the instructions to obtain your API key:',
    'ai_config_how_to_openai' => 'OpenAI: Go to platform.openai.com → API Keys → Create new secret key.',
    'ai_config_how_to_anthropic' => 'Anthropic: Go to console.anthropic.com → API Keys → Create Key.',
    'ai_config_how_to_gemini' => 'Google Gemini: Go to aistudio.google.com → Get API Key.',
    'ai_config_how_to_ollama' => 'Ollama (local): Install ollama.ai, run "ollama pull <model>" and set the endpoint to http://localhost:11434.',
    'ai_config_how_to_groq' => 'Groq: Go to console.groq.com → API Keys → Create API Key.',
    'ai_config_how_to_mistral' => 'Mistral AI: Go to console.mistral.ai → API Keys → Create new key.',
    'ai_config_how_to_note' => 'API keys are encrypted at rest. Never share them with third parties.',
    'ai_widget_empty_hint' => 'Ask me anything — I am here to help!',
    'ai_widget_keyboard_hint' => 'Press Enter to send · Shift+Enter for new line',
    'ai_widget_close' => 'Close assistant',
    'ai_widget_open' => 'Open AI assistant',
    'ai_widget_loading' => 'Saving…',
    'ai_widget_history' => 'Conversation history',
    'ai_widget_no_history' => 'No previous conversations',
    'ai_widget_untitled' => 'New conversation',
    'ai_widget_load_more' => 'Load more',

    // -------------------------------------------------------------------------
    // BaseCrud UX (toasts, a11y, productivity)
    // -------------------------------------------------------------------------
    'toast_undo' => 'Undo',
    'filters_active_count' => '{1} :count active|[2,*] :count active',
    'bulk_force_irreversible' => 'This action cannot be undone.',
    'bulk_select_all' => 'Select all rows',
    'bulk_select_row' => 'Select row :id',
    'modal_unsaved_title' => 'Discard changes?',
    'modal_unsaved_keep' => 'Keep editing',
    'modal_unsaved_discard' => 'Discard',
    'btn_save_and_new' => 'Save & add another',
    'sort_by_column' => 'Sort by :column',
    'per_page_label' => 'Rows per page',
    'shortcuts_title' => 'Keyboard shortcuts',
    'shortcuts_search' => 'Focus search',
    'shortcuts_new' => 'New record',
    'shortcuts_filters' => 'Toggle the filter panel',
    'shortcuts_view_mode' => 'Switch table / cards',
    'shortcuts_refresh' => 'Reload the listing',
    'shortcuts_row_actions' => 'Show / hide the row actions',
    'row_actions' => 'Row actions',
    'row_actions_hide' => 'Hide the row actions',
    'row_actions_show' => 'Show the row actions',
    'row_actions_more' => 'More actions',
    'shortcuts_sidebar' => 'Collapse / expand the menu',
    'shortcuts_help' => 'Show this list',

    // -------------------------------------------------------------------------
    // Cascading (dependent) search dropdowns
    // -------------------------------------------------------------------------
    'sd_select_parent_first' => 'Select :parent first…',
    'cfg_col_sd_cascade_title' => '🔗 Cascading dropdown (depends on another field)',
    'cfg_col_sd_cascade_hint' => 'Make this dropdown depend on another form field — e.g. City depends on State, State depends on Country. The child stays disabled until the parent has a value, and is cleared whenever the parent changes.',
    'cfg_col_sd_depends_on' => 'Depends on (parent field)',
    'cfg_col_sd_depends_on_hint' => 'Physical name of the parent form field (e.g. state_id).',
    'cfg_col_sd_filter_column' => 'Filter column on the child model',
    'cfg_col_sd_filter_column_hint' => 'Column used to filter the options. Default: same name as the parent field.',

    // -------------------------------------------------------------------------
    // Power features (duplicate, print, cards, group break, master/detail, formulas)
    // -------------------------------------------------------------------------
    'btn_duplicate_title' => 'Duplicate record',
    'row_action_confirm' => 'Are you sure?',
    'sd_value_not_allowed' => 'Choose an option from the list.',
    'dashboard_others' => 'Others',
    'dashboard_no_value' => 'No value',
    'ai_confirm_btn' => 'Confirm',
    'ai_cancel_btn' => 'Cancel',
    'ai_confirm_done' => 'Done — the confirmed action was executed.',
    'ai_confirm_cancelled' => 'Cancelled — nothing was written.',
    'ai_confirm_expired' => 'This preview has expired or was already used. Ask again for a new one.',
    'ai_confirm_denied' => 'This preview does not belong to this conversation or user.',
    'ai_confirm_status_confirmed' => 'Confirmed',
    'ai_confirm_status_cancelled' => 'Cancelled',
    'ai_confirm_status_expired' => 'Expired',
    'ai_confirm_status_failed' => 'Failed',
    'ai_confirm_more_rows' => 'Showing :shown of :total',
    'ai_command_unknown' => 'Unknown command :command (or you cannot use it).',
    'ai_commands_title' => 'Commands',
    'ai_empty_turn_after_tools' => 'The action was executed (:tools), but I could not write the answer. Check the result before repeating it.',
    'ai_empty_turn' => 'I could not finish this answer. Please try again.',
    'dashboard_widget_error' => 'This widget could not be loaded.',
    'btn_print' => 'Print',

    // Print screen (crud/print)
    'print_generated_at' => 'Generated at',
    'print_total_records' => 'Total records',
    'print_filters_applied' => 'Filters applied',
    'print_no_filters' => 'No filters (all records)',
    'print_truncated' => 'Showing the first :n records. Refine the filters for a complete result.',
    'print_totals_label' => 'TOTALS',
    'print_no_data' => 'No records to print.',
    'print_btn_print' => 'Print',
    'print_btn_copy' => 'Copy (Excel)',
    'print_btn_close' => 'Close',
    'print_copy_success' => 'Copied!',
    'print_copy_failed' => 'Failed',
    'toolbar_more' => 'More actions',
    'toolbar_more_hide' => 'Fewer actions',
    'btn_view_mode' => 'View mode',
    'view_mode_table' => 'Table view',
    'view_mode_cards' => 'Card view',
    'view_mode_kanban' => 'Board',
    'view_mode_calendar' => 'Calendar',
    'kanban_move_to' => 'Move to',
    'kanban_more' => ':count more — refine the filters to see them',
    'kanban_empty_column' => 'Nothing here',
    'kanban_other' => 'No valid value',
    'kanban_move_not_allowed' => 'This card cannot move to that column.',
    'kanban_other_hint' => 'Their value is not one of the options — move them to a column.',
    'calendar_prev' => 'Previous month',
    'calendar_next' => 'Next month',
    'calendar_today' => 'Today',
    'calendar_overflow' => 'Too many records this month to show them all — refine the filters.',
    'calendar_weekdays' => 'Sun,Mon,Tue,Wed,Thu,Fri,Sat',
    'view_mode_auto' => 'Automatic (table on desktop, cards on mobile)',
    'sort_by' => 'Sort by',
    'sort_group_label' => 'Card sorting',
    'sort_asc' => 'Ascending order — tap to reverse',
    'sort_desc' => 'Descending order — tap to reverse',
    'break_subtotal' => 'Subtotal (:n records)',
    'btn_detail_title' => 'Show details',
    'cfg_gen_group_break' => 'Group break (field)',
    'cfg_gen_group_break_hint' => 'Groups rows by this field with a header and per-group subtotals (uses the Totalizer columns). Different from GROUP BY: rows stay individual.',
    'cfg_gen_group_break_period' => 'Break a date by',
    'cfg_gen_group_break_period_value' => 'Exact value',
    'cfg_gen_group_break_period_day' => 'Day',
    'cfg_gen_group_break_period_month' => 'Month',
    'cfg_gen_group_break_period_year' => 'Year',
    'cfg_tip_gen_group_break_period' => 'For a date column: one group per day, month or year instead of per exact value',
    'cfg_gen_detail_title' => 'Master/Detail',
    'cfg_gen_detail_model' => 'Detail model',
    'cfg_gen_detail_fk' => 'Foreign key (on the detail)',
    'cfg_gen_detail_label' => 'Detail title',
    'cfg_gen_detail_hint' => 'Adds an expand arrow per row that opens a nested CRUD filtered by the foreign key (e.g. Order → OrderItems via order_id).',
    'cfg_col_on_change' => '⚡ onChange formula (calculated fields)',
    'cfg_col_on_change_hint' => 'Sandboxed expression run when this field changes. Variables: data, value. E.g.: merge(data, {\'total\': data[\'qty\'] * data[\'price\']})',
    'cfg_col_form_block' => 'Form block (section)',
    'cfg_col_form_block_hint' => 'Groups this field under a section heading in the create/edit modal. Adjacent fields with the same block share the section.',

    // -------------------------------------------------------------------------
    // Config modal — inert form preview
    // -------------------------------------------------------------------------
    'cfg_preview_btn' => 'Preview form',
    'cfg_preview_title' => 'Form preview',
    'cfg_preview_inert_notice' => 'Visual preview only — no saving, no data, no actions.',
    'cfg_preview_empty' => 'No savable columns configured yet. Mark columns as "Save" to see them here.',
    'cfg_preview_calc_badge' => 'calculated',
    'cfg_preview_depends' => 'Depends on :parent (cascading)',
    'cfg_preview_sd_lazy' => 'Loads the list only after typing a search term',
    'cfg_preview_footer_hint' => 'Buttons are illustrative — this is a preview.',

    // -------------------------------------------------------------------------
    // Notification bell (ptah-notification-bell)
    // -------------------------------------------------------------------------
    'notif_bell_title' => 'Notifications',
    'notif_empty' => 'No notifications.',
    'notif_action_default' => 'View details',
    'notif_mark_all_read' => 'Mark all as read',
    'notif_marked_read' => '{1} 1 notification marked as read.|[2,*] :count notifications marked as read.',
    'notif_none_unread' => 'No unread notifications.',
    'notif_view_all' => 'View all',
    'notif_dismiss' => 'Dismiss',
    'notif_unread_badge_label' => ':count unread notification(s)',

    // -------------------------------------------------------------------------
    // CrudConfig field tooltips (title attributes on every form input)
    // -------------------------------------------------------------------------
    // Columns > Basic
    'cfg_tip_cols_nome_fisico' => 'Physical column name in the table, or the JOIN alias. This is the key the Blade reads.',
    'cfg_tip_cols_nome_logico' => 'Label shown to the user in the table header and form. Purely cosmetic — has no effect on the query.',
    'cfg_tip_cols_fonte_sql' => 'Fully qualified SQL name (suppliers.name). Required for WHERE and ORDER BY — without it the query fails and the filter is dropped with an error notice.',
    'cfg_tip_cols_tipo' => 'Field type. Controls which widget renders in the form and how the value is validated/cast. Switching it only hides the previous type\'s options — their values stay stored until you clear them.',
    'cfg_tip_cols_align' => 'Horizontal text alignment applied to the table cell (start, center or end).',
    'cfg_tip_cols_gravar' => "Includes this field in the create/edit form and writes it back to the database. Turn off for JOIN/computed columns — writing to another table's column will fail or corrupt data.",
    'cfg_tip_cols_required' => 'Marks the field as mandatory in the form. Enforced client-side and by FormValidatorService on submit.',
    'cfg_tip_cols_is_filterable' => 'Shows this column in the filter panel so users can search/filter by it.',
    'cfg_tip_cols_filter_multiple' => 'Select or search-dropdown column: in the filter panel the user can pick several values, and the listing shows records with any of them.',
    'cfg_tip_cols_readonly' => 'Shows the value in the form as text: nobody edits it and it is never saved.',
    'cfg_tip_cols_permission' => 'Restricts this column to users granted this page_object key. Starts CLOSED: after marking, only masters see the column until you grant it per role.',
    'cfg_tip_cols_form_block' => 'Groups this field under a section heading in the create/edit form. Fields sharing the same text appear together, in the order they were added.',
    'cfg_tip_cols_on_change' => 'Sandboxed expression re-evaluated whenever this field changes (variables: data, value; helpers: merge/now/upper/lower/slug/uuid). Must return an array to replace the form data — errors are logged, never break the form.',
    'cfg_tip_cols_select' => "Fixed option list for the select input. Format: key;Label pairs separated by ;; — the key is what's stored, the label is what the user sees.",
    'cfg_tip_cols_metodo_custom' => "PHP static call evaluated at render time (Namespace\\Class\\method(%field%, 'literal')) — takes priority over Renderer/Mask. %field% is substituted with the record's value; the App\\Services\\ prefix is added automatically.",
    'cfg_tip_cols_metodo_raw' => 'When on, the Custom Method return is rendered as raw HTML, unescaped. Only enable this if the method output is trusted — it is an XSS vector otherwise.',
    'cfg_tip_cols_order_by' => "Alternative column (or relation.column) used for ORDER BY when the user sorts by this field — useful when the displayed value isn't directly sortable.",
    'cfg_tip_cols_cell_style' => 'Inline CSS (property:value; pairs) applied to the cell content wrapper — e.g. font-weight:700; color:#1a56db;.',
    'cfg_tip_cols_min_width' => 'Minimum column width (CSS length, e.g. 140px or 8rem). Prevents the column from collapsing on narrow screens.',
    'cfg_tip_cols_cell_icon' => 'CSS class of an icon (e.g. Boxicons bx bx-user-circle) prefixed to the cell value.',
    'cfg_tip_cols_cell_class' => 'Extra Tailwind/CSS classes applied to the cell wrapper — e.g. font-bold text-blue-600 uppercase.',

    // Columns > Renderer
    'cfg_tip_cols_renderer' => 'Visual formatter applied to the raw value at display time — does not change what is stored, only how it is shown.',
    'cfg_tip_renderer_badge_value' => "The raw database value this badge matches — must equal the column's stored value exactly (case-sensitive).",
    'cfg_tip_renderer_badge_label' => 'Text shown inside the badge instead of the raw value.',
    'cfg_tip_renderer_badge_color_custom' => 'Custom hex color for this badge, used instead of the preset swatches.',
    'cfg_tip_renderer_badge_icon' => 'Optional Boxicons class shown before the badge label (e.g. bx bx-check).',
    'cfg_tip_renderer_bool_true' => "Text shown when the value is truthy (true, 1, 'S').",
    'cfg_tip_renderer_bool_false' => 'Text shown when the value is falsy (false, 0, empty). Defaults to "No" when left blank.',
    'cfg_tip_renderer_currency' => 'Currency symbol and formatting locale used by the money renderer.',
    'cfg_tip_renderer_money_decimals' => 'Number of decimal places shown (0–4). Purely visual — does not round the stored value.',
    'cfg_col_renderer_cents' => 'Values stored in cents',
    'cfg_tip_renderer_money_cents' => 'The column stores cents (an integer): 12345 shows as 123.45 — also in totals, export and print',
    'cfg_tip_renderer_link_template' => 'URL pattern for the link renderer. Use %field% placeholders to substitute any column from the record, e.g. /orders/%id%/detail.',
    'cfg_tip_renderer_link_label' => "Fixed text shown for the link instead of the raw value. Leave blank to display the column's own value as the link text.",
    'cfg_tip_renderer_link_new_tab' => 'Opens the link in a new browser tab (target="_blank") instead of the current one.',
    'cfg_tip_renderer_image_width' => 'Thumbnail width in pixels rendered in the table cell.',
    'cfg_tip_renderer_image_height' => 'Thumbnail height in pixels. Leave blank to scale proportionally to the width.',
    'cfg_tip_renderer_max_chars' => 'Maximum characters shown before the text is truncated with an ellipsis (default 50). The full value stays available on hover.',
    'cfg_tip_renderer_number_decimals' => 'Number of decimal places shown by the number renderer (0–6, default 2). Visual only.',
    'cfg_tip_renderer_locale' => 'Locale code (BCP 47, e.g. pt-BR, en-US, de-DE) used to format thousands/decimal separators.',
    'cfg_tip_renderer_progress_max' => 'Value that represents 100% of the progress bar. The raw column value is divided by this to compute the fill percentage.',
    'cfg_tip_renderer_progress_color' => 'Fill color of the progress bar.',
    'cfg_tip_renderer_rating_max' => 'Maximum number of stars shown (1–10). The raw value is rendered as filled stars up to this count.',
    'cfg_tip_renderer_duration_unit' => 'Unit the raw stored number represents (minutes or seconds) — the renderer converts it into a human readable "1h 35min" format.',
    'cfg_tip_renderer_qr_size' => 'QR code side size in pixels (32–256). Requires qrcode.js loaded via CDN.',

    // Columns > Mask
    'cfg_tip_cols_mask' => 'Input mask applied while typing in the form (visual formatting only — the stored value depends on the Transform option below).',
    'cfg_tip_cols_mask_transform' => 'Converts the masked display value into the format actually saved to the database (e.g. "R$ 1.253,08" → 1253.08).',

    // Columns > Validation
    'cfg_tip_valid_email' => 'Rejects the value unless it is a syntactically valid e-mail address.',
    'cfg_tip_valid_url' => 'Rejects the value unless it is a syntactically valid URL (with scheme).',
    'cfg_tip_valid_integer' => 'Accepts only whole numbers, no decimal point.',
    'cfg_tip_valid_numeric' => 'Accepts integers and decimals; rejects any non-numeric character.',
    'cfg_tip_valid_cpf' => 'Validates the Brazilian CPF check digits — a well-formed but fake CPF is rejected.',
    'cfg_tip_valid_cnpj' => 'Validates the Brazilian CNPJ check digits — a well-formed but fake CNPJ is rejected.',
    'cfg_tip_valid_phone' => 'Accepts Brazilian phone numbers in (DD) DDDD-DDDD or (DD) 9DDDD-DDDD shape.',
    'cfg_tip_valid_alpha' => 'Accepts letters only — digits, spaces and punctuation are rejected.',
    'cfg_tip_valid_alphanum' => 'Accepts letters and digits only — spaces and punctuation are rejected.',
    'cfg_tip_valid_ncm' => 'Validates the Brazilian NCM tax code: exactly 8 digits.',
    'cfg_tip_valid_min' => 'Minimum numeric value accepted (validation rule min:X).',
    'cfg_tip_valid_max' => 'Maximum numeric value accepted (validation rule max:X).',
    'cfg_tip_valid_min_len' => 'Minimum string length accepted, in characters (validation rule minLength:X).',
    'cfg_tip_valid_max_len' => 'Maximum string length accepted, in characters (validation rule maxLength:X).',
    'cfg_tip_valid_regex' => 'Custom regular expression the value must fully match (validation rule regex:pattern).',
    'cfg_tip_valid_digits' => 'Requires exactly N digits, no more, no less (validation rule digits:N).',
    'cfg_tip_valid_digits_btw' => 'Requires a digit count between N and M, inclusive (validation rule digitsBetween:N,M).',
    'cfg_tip_valid_after' => 'Rejects dates on or before the given reference (validation rule after:date) — accepts today or an ISO date.',
    'cfg_tip_valid_before' => 'Rejects dates on or after the given reference (validation rule before:date) — accepts today or an ISO date.',
    'cfg_tip_valid_date_fmt' => 'Rejects the value unless it matches this exact date format (validation rule dateFormat:format, PHP date() tokens).',
    'cfg_tip_valid_confirmed' => 'Name of another form field that must hold the same value (validation rule confirmed:field) — e.g. a password confirmation input.',
    'cfg_tip_valid_unique' => 'Model,column pair the value must not repeat in (validation rule unique:Model,field). The record being edited is excluded automatically.',
    'cfg_tip_valid_in' => 'Comma-separated whitelist — the value must be one of these (validation rule in:a,b,c).',
    'cfg_tip_valid_not_in' => 'Comma-separated blacklist — the value must NOT be any of these (validation rule notIn:a,b,c).',

    // Columns > Relation
    'cfg_tip_cols_relacao' => 'Eloquent relation method name on the Model (camelCase, e.g. supplier) — used to eager-load and pre-fill the related label.',
    'cfg_tip_cols_relacao_exibe' => 'Attribute read from the related model to display, e.g. name — combined with the relation above as $record->relation->attribute.',
    'cfg_tip_cols_relacao_nested' => 'Dot-notation path across multiple relations (e.g. address.city.name). The last segment is the field; everything before it is eager-loaded automatically.',

    // Columns > SearchDropdown
    'cfg_tip_sd_init_with_data' => 'When off, the dropdown stays empty until the user types — lighter for very large tables.',
    'cfg_tip_sd_limit' => 'Maximum number of results returned per search (1–100, default 10).',
    'cfg_tip_sd_mode_model' => 'Searches directly on an Eloquent model — fastest option for simple lookups.',
    'cfg_tip_sd_mode_service' => "Delegates the search to a custom Service method — use for JOINs, scopes or business rules the model alone can't express.",
    'cfg_tip_sd_model' => 'Model class relative to App\\Models (e.g. Entrie/ShippingCompanies) queried for results.',
    'cfg_tip_sd_service' => 'Service class relative to App\\Services whose method performs the search.',
    'cfg_tip_sd_service_method' => 'Public method on the Service above — receives the typed query string and must return an array of {value, label} items.',
    'cfg_tip_sd_value_field' => 'Column whose value is stored in the form when an item is selected (usually the primary key).',
    'cfg_tip_sd_label_field' => 'Main column shown as the option label. Accepts dot-notation to read a related model column (e.g. supplier.name).',
    'cfg_tip_sd_label_two' => 'Optional second column shown as a smaller second line in the result item — leave blank to hide it.',
    'cfg_tip_sd_label_three' => 'Optional third column shown alongside Label Two — same rendering rules.',
    'cfg_tip_sd_order_by' => 'Raw ORDER BY clause for the results (e.g. id asc). A relation column here fails silently and falls back to ordering by the Value field.',
    'cfg_tip_sd_placeholder' => 'Placeholder text shown in the empty input. Falls back to a generic "Search :label..." message when left blank.',
    'cfg_tip_sd_start_list' => 'Whether the results list opens above or below the input.',
    'cfg_tip_sd_array_search' => 'Extra columns (comma-separated) also matched by the LIKE search besides Label — every column is validated as a safe SQL identifier, unsafe ones are silently dropped.',
    'cfg_tip_sd_mask_one' => 'Format mask applied to the main label in the results list (cnpj, cpf, money, phone, date). Unlike the standalone component, custom Class::method masks are not supported here.',
    'cfg_tip_sd_mask_two' => 'Same built-in masks, applied to Label Two.',
    'cfg_tip_sd_mask_three' => 'Same built-in masks, applied to Label Three.',
    'cfg_tip_sd_filters' => 'Static WHERE filters always applied in addition to the search term — JSON list of {field, value, op?} objects. Unsafe columns/operators are silently discarded.',
    'cfg_tip_sd_depends_on' => 'Physical name of a parent form field. This dropdown stays disabled until the parent has a value, and clears whenever the parent changes.',
    'cfg_tip_sd_filter_column' => "Column on this field's model used to filter by the parent's value — defaults to the same name as Depends On.",

    // Columns > Totalizer
    'cfg_tip_totalizador_enable' => 'Adds an aggregate row below the table for this column, computed over the current filtered result set.',
    'cfg_tip_totalizador_type' => 'Aggregate function applied to this column values (sum, average, count, min or max).',
    'cfg_tip_totalizador_format' => 'Display format of the computed result: currency, thousands-separated number, or plain integer.',
    'cfg_tip_totalizador_label' => 'Label shown next to the computed value in the totals row.',

    // Actions tab
    'cfg_tip_action_name' => 'Text shown on the row action button/link.',
    'cfg_tip_action_type' => 'How the action executes: link navigates to a URL, livewire calls a component method, javascript runs inline JS.',
    'cfg_tip_action_value' => 'Target of the action, following the type above: a URL for link, a method call for livewire, or a JS expression for javascript. Use %id% or %field% as row placeholders.',
    'cfg_tip_action_icon' => 'Boxicons CSS class shown on the action button (e.g. bx bx-edit).',
    'cfg_tip_action_color' => 'Color theme applied to the action button.',
    'cfg_tip_action_permission' => 'Who may see this action: a Gate name, or a ptah ACL key "object:action" (e.g. agenda:update) when the permissions module is on. Leave blank to show it to everyone.',

    // Filters tab
    'cfg_tip_filter_field' => 'Unique internal identifier for this filter. Does not need to exist as a database column.',
    'cfg_tip_filter_label' => 'Text shown for this filter in the side panel.',
    'cfg_tip_filter_type' => 'Input widget rendered in the filter panel for this filter.',
    'cfg_tip_filter_operator' => 'SQL comparison operator applied between the field and the typed value.',
    'cfg_tip_filter_where_has' => "Eloquent relation method name (e.g. supplier). Leave blank for a direct filter on the model's own table.",
    'cfg_tip_filter_field_relation' => 'Column inside the related table that is actually filtered — required whenever Relation above is set.',
    'cfg_tip_filter_aggregate' => 'SQL aggregate function combined with whereHas + HAVING to filter by a calculated value across the relation (e.g. total stock >= 100).',

    // Styles tab
    'cfg_tip_style_field' => 'Real Model attribute (database column) whose value is compared — not the display label.',
    'cfg_tip_style_operator' => "Comparison operator evaluated against the field's value. Only ==, !=, >, <, >=, <= are supported at render time — LIKE has no effect here.",
    'cfg_tip_style_value' => 'Value compared against the field, exactly as stored in the database (case-sensitive string match).',
    'cfg_tip_style_css' => 'Inline CSS (property:value; pairs) applied to the entire <tr> when the condition matches.',

    // JOINs tab
    'cfg_tip_join_type' => 'LEFT keeps rows without a match on the joined table (optional data); INNER drops them.',
    'cfg_tip_join_table' => 'Exact table name in the database to JOIN — not an Eloquent model name.',
    'cfg_tip_join_left_col' => 'Left side of the ON condition, format main_table.fk (e.g. products.supplier_id).',
    'cfg_tip_join_right_col' => 'Right side of the ON condition, format joined_table.pk (e.g. suppliers.id).',
    'cfg_tip_join_distinct' => 'Adds SELECT DISTINCT to avoid duplicate rows when the JOIN can match more than one record (1-to-many).',
    'cfg_tip_join_select_raw' => "One column per line, format table.column:alias. The alias becomes the Physical Name you'll use in the Columns tab — omit it and one is auto-generated.",

    // General tab
    'cfg_tip_gen_display_name' => "Name shown in the modal header and toolbar. Defaults to the model's own name when left blank.",
    'cfg_tip_gen_link_linha' => 'URL pattern for the row-click link, e.g. /route/%id% — %id% or %field% are replaced with the record values.',
    'cfg_tip_gen_table_class' => 'Extra CSS classes applied to the <table> element (e.g. table table-hover).',
    'cfg_tip_gen_thead_class' => 'Extra CSS classes applied to the <thead> element.',
    'cfg_tip_gen_compact' => 'Reduces row height and padding for denser tables.',
    'cfg_tip_gen_sticky' => 'Keeps the column header visible while scrolling long result lists.',
    'cfg_tip_gen_totalizer' => 'Shows the totals row at the bottom of the table when at least one column has a totalizer configured.',
    'cfg_tip_gen_group_break' => 'Column that triggers a visual group-break row whenever its value changes between consecutive rows (requires sorting by this column).',
    'cfg_tip_gen_detail_model' => 'Related Model class shown as a master-detail sub-table below each row (e.g. OrderItem).',
    'cfg_tip_gen_detail_fk' => "Foreign key column on the detail model that points back to this table's primary key.",
    'cfg_tip_gen_detail_label' => 'Heading shown above the detail sub-table.',
    'cfg_tip_gen_cache_enabled' => 'Caches the query result set for the TTL below, reducing database load for a listing that changes infrequently.',
    'cfg_tip_gen_ttl' => "Cache lifetime in seconds (e.g. 300 = 5 minutes, 3600 = 1 hour). A new record won't appear until this expires.",
    'cfg_tip_gen_export_async' => 'Row count above which export switches to an async queued job instead of a synchronous download.',
    'cfg_tip_gen_export_max' => 'Hard ceiling on rows exported in a single file, even asynchronously — protects against unbounded exports.',
    'cfg_tip_gen_export_orientation' => 'Page orientation used by the PDF export.',
    'cfg_tip_gen_broadcast_enabled' => 'Auto-refreshes the table in real time when the configured Echo channel/event fires — requires Laravel Echo already set up in the app.',
    'cfg_tip_broadcast_channel' => 'Echo channel name to listen on. Leave blank to use the auto-generated page-{model}-observer channel.',
    'cfg_tip_gen_event' => 'Event name dispatched on the channel above. Leave blank to use the auto-generated .page{Model}Observer event.',

    // Permissions tab
    'cfg_tip_perm_create' => 'Laravel gate/policy name required to create records — leave blank to allow every authenticated user.',
    'cfg_tip_perm_edit' => 'Laravel gate/policy name required to edit records — leave blank to allow every authenticated user.',
    'cfg_tip_perm_delete' => 'Laravel gate/policy name required to delete records — leave blank to allow every authenticated user.',
    'cfg_tip_perm_export' => 'Laravel gate/policy name required to export data — leave blank to allow every authenticated user.',
    'cfg_tip_perm_restore' => 'Laravel gate/policy name required to restore soft-deleted records — leave blank to allow every authenticated user.',
    'cfg_tip_perm_identifier' => 'Unique page_object key used by the column-level permission gate (colsPermission) and the notification placeholder allowlist to identify this screen.',
    'cfg_tip_perm_btn_create' => 'Shows the "New" button in the toolbar. Does not replace the Create gate above — both are enforced.',
    'cfg_tip_perm_btn_edit' => 'Shows the edit action on each row.',
    'cfg_tip_perm_btn_delete' => 'Shows the delete action on each row.',
    'cfg_tip_perm_btn_trash' => 'Shows the "Trash" (soft-deleted records) toolbar button.',

    // Hooks tab
    'cfg_tip_hooks_before_create' => 'Runs before a new record is saved. Sandboxed inline expression (merge/now/upper/lower/slug/uuid over data) or @Class::method / @Namespace\\Class syntax for a PHP class hook. Errors are logged and never break the save.',
    'cfg_tip_hooks_after_create' => 'Runs after a new record is saved, receiving the persisted record. Only the @Class::method / @Namespace\\Class syntax is supported here — no inline expressions.',
    'cfg_tip_hooks_before_update' => 'Runs before an existing record is updated, with access to both the incoming data and the original record. Same inline/class syntax as Before Create.',
    'cfg_tip_hooks_after_update' => 'Runs after an existing record is updated, receiving the fresh record. Only the @Class::method / @Namespace\\Class syntax is supported here.',

    // Notifications tab
    'cfg_tip_notif_event' => 'Model lifecycle event that triggers this rule — must match an event this model actually fires.',
    'cfg_tip_notif_type' => 'Visual severity of the notification (icon/color in the bell) — does not change who receives it.',
    'cfg_tip_notif_audience' => 'Who receives the notification: a specific user, everyone with a role, or every staff member.',
    'cfg_tip_notif_audience_value' => 'User ID or role name the notification is sent to — ignored (and disabled) when Audience is Staff.',
    'cfg_tip_notif_title' => 'Notification title, up to 180 characters. Supports %field% placeholders for public columns only — any column with colsPermission is stripped before sending.',
    'cfg_tip_notif_body' => 'Optional longer message shown below the title. Same %field% placeholder rules as Title.',
    'cfg_tip_notif_url' => 'Link opened when the user clicks the notification. Supports the same %field% placeholders as Title.',
    'cfg_tip_notif_action_label' => "Text shown on the notification's action button, next to the URL above.",
    'cfg_tip_notif_category' => 'Free-text tag used to group or filter notifications later — has no effect on delivery.',
    'cfg_tip_notif_icon' => 'CSS icon class shown on the notification (e.g. bx bx-bell).',
    'cfg_tip_notif_notify_self' => 'Also notifies the currently logged-in user when they are the one who triggered the event — off by default to avoid a user getting notified about their own action.',

    // -- 1.61.0 usabilidade --
    'delete_message_undoable' => 'The record goes to the deleted list: you can undo right after, or restore it from “View deleted”.',
    'bulk_delete_confirm_undoable' => 'Delete :n selected record(s)? They go to the deleted list and can be restored from “View deleted”.',
    'form_saving' => 'Saving…',
    'form_required_hint' => 'Fields with * are required',
    'form_draft_banner' => 'Unsaved draft restored.',
    'form_draft_clear_confirm' => 'Discard the draft and clear the form?',
    'form_draft_clear_confirm_yes' => 'Discard',
    'sd_clear' => 'Clear :label',
    'sd_loading' => 'Searching…',
    'shortcuts_save' => 'Save the form',
    'filters_applied' => 'Filters applied',
    'filters_remove' => 'Remove filter :label',
    'kanban_move_placeholder' => 'Move to…',
    'calendar_empty_month' => 'No records this month.',
    'calendar_go_nearest' => 'Go to :month',
    'bulk_select_all_matching' => 'Select all :n results',
    'bulk_all_matching_selected' => 'All :n results are selected.',
    'bulk_clear_selection' => 'Clear selection',
    'view_mode_auto_now' => 'Automatic — now :mode',

    /*
    | i18n audit 1.68.0: texto fixo das telas que virou chave
    */
    'no_items_found' => 'No items found.',
    'navbar_toggle_sidebar' => 'Toggle sidebar',
    'navbar_expand_menu' => 'Expand menu',
    'navbar_collapse_menu' => 'Collapse menu',
    'breadcrumb_label' => 'Breadcrumb',
    'mail_two_factor_title' => 'Verification code',
    'mail_hello' => 'Hello,',
    'mail_two_factor_intro' => 'You requested a verification code to sign in to your account. Use the code below to finish signing in:',
    'mail_two_factor_expires_html' => 'This code expires in <strong>10 minutes</strong>. If you did not request this code, ignore this e-mail — your account is still safe.',
    'mail_two_factor_never_share' => 'For your security, never share this code with anyone.',
    'mail_footer' => 'This e-mail was sent automatically by :app. Please do not reply to it.',
    'export_pdf_title' => 'Export - :model',
    'auth_rights_reserved' => 'All rights reserved.',
    'profile_2fa_method_totp' => 'Authenticator app (TOTP)',
    'profile_2fa_qr_alt' => 'Two-factor QR code',
    'profile_photo_preview_alt' => 'Photo preview',
    'profile_photo_alt' => 'Profile photo',
    'dashboard_title' => 'Dashboard',
    'empty_records_found' => 'No records found.',
    'company_col_tax' => 'Tax ID',
    'company_default_tag' => 'DEFAULT',
    'company_form_name_ph' => 'Company name',
    'company_form_doc_number' => 'Document number',
    'user_perm_form_role' => 'Role',
    'page_objects_count' => ':count objects',
    'page_form_icon_ph' => 'bx bx-home or fas fa-home',
    'page_obj_form_label_ph' => 'Create user',
    'crud_no_config_run' => 'Run :cmd to generate it.',
    'guide_ex_role_seller' => 'Seller',
    'guide_s2_page_name_value' => 'Sales module',
    'guide_code_read' => '// Check the read permission',
    'guide_code_create' => '// Check the create permission',
    'guide_code_company' => '// Check with an explicit company scope',
    'guide_code_qualified' => '// QUALIFIED key — use "page::obj_key" when the same obj_key exists in
// more than one Page (PermissionService::KEY_QUALIFIER = \'::\'). Without it a
// duplicated obj_key only resolves through the BARE map, which is global — not per page.',
    'guide_code_signature' => '// Full signature:',
    'guide_code_route_read' => '// Protect a single route — checks can_read',
    'guide_code_route_create' => '// Protect the create route — checks can_create',
    'guide_code_route_company' => '// OPTIONAL 3rd parameter: explicit companyId (without it, the session/auth one)',
    'guide_code_route_action' => '// action is OPTIONAL — when omitted, the middleware assumes \'read\'',
    'guide_code_route_qualified' => '// A qualified key works here too — the \'::\' never clashes with the
// \':\'/\',\' parsing of the middleware parameters',
    'guide_code_route_syntax' => '// Syntax:',
    'guide_code_contract' => '// Using the contract directly through dependency injection',
    'guide_code_check_sig' => '        // — it is NOT can(userId:, key:, action:); that method does not exist in the contract.',
    'guide_code_create_order' => '        // ... create the order',
    'guide_code_facade' => '// Or through the facade, outside a constructor:',
    'guide_code_no_trait' => '        // No dedicated trait in the package — check with the helper and abort
        // by hand.',
    'guide_code_in_blade' => '            // In Blade:',
    'guide_code_not_basecrud' => '// This is NOT a BaseCrud (Ptah\\Livewire\\BaseCrud\\BaseCrud): there, just
// set \'permissions.permissionIdentifier\' in the CrudConfig — the component
// itself gates create/update/delete and also \'read\': render() aborts with
// 403 before the listing queries the database. Without a permissionIdentifier
// set, the CRUD is open (grants are not checked).',
    'guide_code_env_modules' => '# Enable the Ptah modules',
    'guide_code_env_audit' => '# Permission audit — there is no "maximum number of records": the
# ptah_permission_audits table grows without a cap until you schedule the prune.',
    'guide_code_env_granted' => '# records GRANTED accesses (default: false)',
    'guide_code_env_denied' => '# also records DENIED ones (default: true)',
    'guide_code_env_master' => '# records MASTER accesses (default: false)',
    'guide_code_env_window' => '# window used by "ptah:audit-prune"',
    'guide_code_env_cache' => '# Cache of the permission map (recommended on)',
    'guide_code_env_prune' => '# Schedule the prune (DESTRUCTIVE command — review before running it in production):',
    'guide_code_cap_livewire' => 'Livewire component (outside the BaseCrud)',
    'guide_code_cap_env' => 'Ptah module settings',
    'cfg_ph_form_block' => 'e.g. Address',
    'cfg_ph_order_by' => 'db_field or relation.field',
    'cfg_ph_min_width' => '140px or 8rem',
    'cfg_ph_badge_value' => 'value',
    'cfg_ph_badge_icon' => 'bx bx-check (optional)',
    'cfg_col_bool_true_ph' => 'Yes',
    'cfg_ph_link_template' => '/orders/%id%/detail',
    'cfg_ph_link_label' => 'View details',
    'cfg_ph_regex' => 'e.g. ^[A-Z]{2,5}$ or /^\\d{5}$/',
    'cfg_ph_date_min' => 'today or 2020-01-01',
    'cfg_ph_date_max' => 'today or 2030-12-31',
    'cfg_ph_date_format' => 'd/m/Y or Y-m-d',
    'cfg_ph_in_list' => 'active,inactive,pending',
    'cfg_ph_not_in_list' => 'deleted,archived',
    'cfg_ph_rel_nested' => 'e.g. address.city.name or supplier.contact.email',
    'cfg_ph_action_name' => 'e.g. View Details',
    'cfg_ph_action_value' => 'link: /orders/%id%  |  livewire: approve(%id%)  |  js: confirm(%id%)',
    'cfg_ph_supplier' => 'e.g. Supplier',
    'cfg_ph_row_link' => '/route/%id%',
    'cfg_ph_detail_label' => 'e.g. Order items',
    'cfg_ph_gate' => 'e.g. admin or manage-:name',
    'cfg_ph_perm_identifier' => 'pageMyRoutine',
    'cfg_eg' => 'e.g.',
    'cfg_badge_color_title' => 'Badge color',
    'cfg_global_default' => 'global (default)',
    'cfg_syntax' => 'Syntax:',
    'cfg_or' => 'or',
    'cfg_col_method_guide_literal' => 'string passed as is',
    'cfg_col_method_guide_prefix_word' => 'The prefix',
    'cfg_examples' => 'Examples:',
    'cfg_col_method_guide_raw' => '+ turn on colsMetodoRaw for HTML',
    'cfg_renderer_link_hint' => 'Use :field to put in any field of the record. E.g. :id',
    'cfg_renderer_locale_hint' => 'E.g. pt-BR, en-US, de-DE',
    'cfg_duration_minutes' => 'minutes — input in minutes',
    'cfg_duration_seconds' => 'seconds — input in seconds',
    'cfg_qr_size_hint' => 'Size in pixels (square). Requires qrcode.js from a CDN.',
    'cfg_col_mask_grp_docs' => 'Documents',
    'cfg_col_mask_grp_contact' => 'Contact',
    'cfg_col_mask_grp_payment' => 'Payment',
    'cfg_col_mask_grp_datetime' => 'Date/Time',
    'cfg_col_mask_grp_text' => 'Text',
    'cfg_col_mask_integer_opt' => 'integer — Whole numbers only',
    'cfg_col_mask_transform_none' => '— None —',
    'cfg_col_mask_plate_mercosul' => 'plate — ABC-1234 / Mercosur ABC1A23',
    'cfg_col_mask_digits_preview' => '(remove non-digits)',
    'cfg_text_sample' => 'text',
    'cfg_text_sample_upper' => 'TEXT',
    'cfg_eager_loads' => 'Eager loads:',
    'cfg_sd_mode_model' => 'Eloquent model',
    'cfg_act_value_hint' => 'Use :id or :field as a placeholder of the record.',
    'cfg_eg_cap' => 'E.g.',
    'cfg_guide_field' => 'Field (field)',
    'cfg_guide_type' => 'Type',
    'cfg_guide_operator' => 'Operator',
    'cfg_guide_empty' => '— empty —',
    'cfg_guide_generates' => '→ Generates:',
    'cfg_guide_supplier' => 'Supplier',
    'cfg_guide_stock_qty' => 'Stock qty',
    'cfg_filter_fallback' => 'Filter #:n',
    'cfg_tag_field' => 'field:',
    'cfg_tag_type' => 'type:',
    'cfg_hint_identifier' => '(identifier)',
    'cfg_hint_shown_in_panel' => '(shown in the panel)',
    'cfg_hint_for_wherehas' => '(for whereHas + HAVING)',
    'cfg_style_guide_ex1_title' => '① Highlight by text status',
    'cfg_style_guide_ex3_title' => '③ Cancelled / inactive rows',
    'cfg_guide_field_short' => 'Field',
    'cfg_guide_value' => 'Value',
    'cfg_style_guide_ex1_sample' => 'Example — row with status Active',
    'cfg_style_guide_ex3_sample' => 'Example — type Supplier shows struck through',
    'cfg_style_guide_field_tip' => '<strong>Tip:</strong> The <em>Field</em> must be an attribute of the Model (a database column). Example: for the model :model use :fields etc.',
    'cfg_style_field_real_col' => 'A real column of the model (e.g. :examples).',
    'cfg_style_css_hint' => 'CSS properties separated by :sep — applied to the row :tr.',
    'cfg_style_preview_sample' => 'ID · Record name · Value · Status',
    'cfg_join_guide_ex1_desc' => 'Show the supplier name right in :table:',
    'cfg_guide_table' => 'Table',
    'cfg_guide_on_left' => 'ON left',
    'cfg_guide_on_right' => 'ON right',
    'cfg_guide_columns' => 'Columns',
    'cfg_guide_in_columns_tab' => 'In the Columns tab:',
    'cfg_guide_write' => 'Write',
    'cfg_guide_off' => '☐ off',
    'cfg_guide_leave_empty' => '— leave empty —',
    'cfg_join_guide_ex2_desc' => 'Show the product name in :table, where :chain. Set up <strong>two JOINs</strong> in the right order:',
    'cfg_join_guide_rules_title' => 'Important rules',
    'cfg_join_guide_rule_sql' => '<strong>SQL Source</strong> = qualified SQL name used in WHERE/ORDER BY (e.g. :example)',
    'cfg_join_guide_rule_write' => '<strong>Write</strong> must be <em>off</em> — never write to columns of another table',
    'cfg_join_with' => 'JOIN with',
    'cfg_join_table_hint_db' => '(name in the database)',
    'cfg_join_table_exact' => 'Exact name of the table in the database.',
    'cfg_format' => 'Format',
    'cfg_join_cols_format' => '(one per line — format :format)',
    'cfg_join_cols_format_value' => 'table.column:alias',
    'cfg_join_main_fk' => 'main_table.fk',
    'cfg_join_joined_pk' => 'joined_table.pk',
    'cfg_join_notice_each_alias' => 'For each alias set above, create a column with:',
    'cfg_join_notice_write' => '<strong>Write</strong> = off — never write to columns of other tables',
    'cfg_gen_ttl_hint' => '300 = 5 minutes · 3600 = 1 hour',
    'cfg_empty_eq' => 'Empty =',
    'cfg_broadcast_listener_comment' => '// Listener registered by the BaseCrud:',
    'cfg_broadcast_observer_hint' => 'In the Laravel Observer, emit:',
    'guide_code_qualified' => '// QUALIFIED key — use "page::obj_key" when the same obj_key exists in
// more than one Page (PermissionService::KEY_QUALIFIER = \'::\'). Without it a
// duplicated obj_key only resolves through the BARE map, which is global — not per page.',
    'guide_code_route_qualified' => '// A qualified key works here too — the \'::\' never clashes with the
// \':\'/\',\' parsing of the middleware parameters',
    'guide_code_no_trait' => '        // No dedicated trait in the package — check with the helper and abort
        // by hand.',
    'guide_code_not_basecrud' => '// This is NOT a BaseCrud (Ptah\\Livewire\\BaseCrud\\BaseCrud): there, just
// set \'permissions.permissionIdentifier\' in the CrudConfig — the component
// itself gates create/update/delete and also \'read\': render() aborts with
// 403 before the listing queries the database. Without a permissionIdentifier
// set, the CRUD is open (grants are not checked).',
    'guide_code_env_audit' => '# Permission audit — there is no "maximum number of records": the
# ptah_permission_audits table grows without a cap until you schedule the prune.',
    'ai_provider_local' => 'Local',
    'avatar_alt' => 'Avatar',
    'user_fallback' => 'User',
    'export_not_ready' => 'Export not ready.',
    'export_expired' => 'Export has expired.',
    'export_file_not_found' => 'Export file not found.',
    'export_model_not_found' => 'Model not found',
    'export_no_columns_for_user' => 'No exportable column is authorized for the current user.',
    'company_created' => 'Company created successfully!',
    'company_updated' => 'Company updated successfully!',
    'company_deleted' => 'Company deleted.',
    'company_default_cannot_delete' => 'The default company cannot be deleted.',
    'company_delete_error' => 'Error deleting: :message',
    'company_save_error' => 'Error saving: :message',
    'department_created' => 'Department created.',
    'department_updated' => 'Department updated.',
    'department_deleted' => 'Department deleted.',
    'acl_role_created' => 'Role created.',
    'acl_role_updated' => 'Role updated.',
    'acl_role_deleted' => 'Role deleted.',
    'acl_role_permissions_saved' => 'Permissions for \':role\' updated.',
    'acl_page_created' => 'Page created.',
    'acl_page_updated' => 'Page updated.',
    'acl_page_deleted' => 'Page deleted.',
    'acl_object_created' => 'Object created.',
    'acl_object_updated' => 'Object updated.',
    'acl_object_deleted' => 'Object deleted.',
    'acl_select_role' => 'Select a role.',
    'acl_role_added' => 'Role added.',
    'acl_role_removed' => 'Role removed.',
    'acl_master_cannot_remove' => 'Cannot remove the MASTER role from a user directly.',
    'acl_error' => 'Error: :message',
    'acl_validation_error' => 'Validation error.',
    'acl_error_generic' => 'Error.',
    'cfg_join_exists' => 'A JOIN for table \':table\' already exists.',
    'cfg_saved_success' => 'Configuration saved successfully!',
    'export_failed_no_columns' => 'No exportable column is authorized for the export owner.',
    'export_denied' => 'Export not allowed.',
    'export_denied_model' => 'Export not allowed for this model.',
    'export_denied_permission' => 'You are not allowed to export this data.',
    'menu_text_required' => 'The menu text is required.',
    'menu_parent_missing' => 'The selected parent group does not exist.',
    'auth_no_pending_code' => 'No sign-in is waiting for a code.',
    'auth_no_totp_setup' => 'No authenticator setup is in progress.',
    'menu_sort_invalid' => 'The sort column must be one of: :columns.',
    'menu_direction_invalid' => 'The direction must be asc or desc.',
    'menu_type_invalid' => 'The type must be menuLink or menuGroup.',
    'export_failed_model' => 'Ptah export: model [:model] could not be resolved.',
    'crud_screen_no_config' => 'Screen \':screen\' has no CRUD config.',
    // The sample field/method of the CrudConfig placeholder syntax (%field%).
    'cfg_ph_field_token' => 'field',
    'cfg_ph_method_sig' => 'Namespace\\Class\\method',
    // The visible strings inside the permission guide code samples.
    'guide_code_btn_export' => 'Export CSV',
    'guide_code_btn_new_order' => 'New Order',
    'guide_code_discount' => 'Discount',
    'guide_code_btn_export_page' => 'Export (only the "sales" Page)',
    'guide_code_abort_msg' => 'Not allowed to create orders',

];
