<?php
if (!defined('VALID_ROOT')) {
  exit('');
}
/**
 * Language strings English: Log page
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 4.3.0
 */
//
// Log Page
//
$LANG['log_title'] = 'System Log';
$LANG['log_title_events'] = 'Events';
$LANG['log_clear'] = 'Delete period';
$LANG['log_clear_confirm'] = 'Are you sure you want to delete all events of the currently selected period?<br>Note, that all events of all event types in the selected period will be deleted, even though you might have hidden them in the Log Settings.';
$LANG['log_filterCalopt'] = 'Calendar Options';
$LANG['log_filterPatterns'] = 'Absence Patterns';
$LANG['log_filterConfig'] = 'Config';
$LANG['log_filterDatabase'] = 'Database';
$LANG['log_filterGroup'] = 'Groups';
$LANG['log_filterLogin'] = 'Login';
$LANG['log_filterLoglevel'] = 'Login';
$LANG['log_filterNews'] = 'News';
$LANG['log_filterPermission'] = 'Permissions';
$LANG['log_filterRegistration'] = 'Registration';
$LANG['log_filterRole'] = 'Roles';
$LANG['log_filterUser'] = 'User';
$LANG['log_header_event'] = 'Event';
$LANG['log_header_ip'] = 'IP';
$LANG['log_header_type'] = 'Event Type';
$LANG['log_header_user'] = 'User';
$LANG['log_header_when'] = 'Timestamp (UTC)';
$LANG['log_settings'] = 'Log Settings';
$LANG['log_settings_event'] = 'Event type';
$LANG['log_settings_log'] = 'Log this event type';
$LANG['log_settings_show'] = 'Show this event type';
$LANG['log_sort_asc'] = 'Sort ascending...';
$LANG['log_sort_desc'] = 'Sort descending...';
$LANG['log_statistics'] = 'Statistics';
$LANG['log_statistics_timeframe'] = 'Time Frame';
$LANG['log_statistics_last_day'] = 'Today';
$LANG['log_statistics_last_week'] = 'This Week';
$LANG['log_statistics_last_month'] = 'This Month';
$LANG['log_statistics_last_quarter'] = 'This Quarter';
$LANG['log_statistics_last_year'] = 'This Year';
$LANG['log_statistics_overall'] = 'Overall';
$LANG['log_statistics_event_types'] = 'Event Types';
$LANG['log_statistics_select_all'] = 'Select all';
$LANG['log_statistics_unselect_all'] = 'Unselect all';
$LANG['log_statistics_select_types'] = 'Select event types to display in the chart';
$LANG['log_statistics_chart_title'] = 'Event Statistics';
$LANG['log_statistics_no_data'] = 'No data available. Please select at least one event type.';
//
// Log Messages
//
$LANG['log_abs_created'] = 'Absence type created: ';
$LANG['log_abs_updated'] = 'Absence type updated: ';
$LANG['log_abs_deleted'] = 'Absence type deleted: ';
$LANG['log_request_requested'] = 'Absence request filed: ';
$LANG['log_request_approved'] = 'Absence request approved: ';
$LANG['log_request_declined'] = 'Absence request declined: ';
$LANG['log_request_cancelled'] = 'Absence request withdrawn: ';
$LANG['log_cal_grp_tpl_chg'] = 'Group calendar changed: ';
$LANG['log_cal_tplusr_def_tpl'] = 'Template user calendar created: ';
$LANG['log_cal_usr_def_tpl'] = 'User calendar created: ';
$LANG['log_cal_usr_tpl_chg'] = 'User calendar changed: ';
$LANG['log_cal_usr_tpl_clr'] = 'User calendar cleared: ';
$LANG['log_calopt'] = 'Calendar options changed';
$LANG['log_config'] = 'System configuration changed';
$LANG['log_csv_import'] = 'CSV user import: ';
$LANG['log_db_cleanup_before'] = 'Database cleanup before ';
$LANG['log_db_delete_archive'] = 'Database delete: Archive records cleared';
$LANG['log_db_delete_groups'] = 'Database delete: All Groups';
$LANG['log_db_delete_log'] = 'Database delete: Log records cleared';
$LANG['log_db_delete_msg'] = 'Database delete: All Messages';
$LANG['log_db_delete_msg_orph'] = 'Database delete: All Orphaned Messages';
$LANG['log_db_delete_perm'] = 'Database delete: All custom permission schemes';
$LANG['log_db_delete_users'] = 'Database delete: All Users';
$LANG['log_db_export'] = 'Database export: ';
$LANG['log_db_import'] = 'Database import from 5.3.7: ';
$LANG['log_db_optimized'] = 'Database optimized';
$LANG['log_db_reset'] = 'Database reset';
$LANG['log_db_restore'] = 'Database restored from ';
$LANG['log_decl_updated'] = 'Declination settings updated';
$LANG['log_dn_updated'] = 'Daynote updated: ';
$LANG['log_dn_created'] = 'Daynote created: ';
$LANG['log_dn_deleted'] = 'Daynote deleted: ';
$LANG['log_group_created'] = 'Group created: ';
$LANG['log_group_updated'] = 'Group updated: ';
$LANG['log_group_deleted'] = 'Group deleted: ';
$LANG['log_hol_created'] = 'Holiday created: ';
$LANG['log_hol_updated'] = 'Holiday updated: ';
$LANG['log_hol_deleted'] = 'Holiday deleted: ';
$LANG['log_imp_success'] = 'CSV Import: ';
$LANG['log_license_unavailable'] = 'License information could not be retrieved: ';
$LANG['log_log_updated'] = 'Log settings updated';
$LANG['log_log_cleared'] = 'Log cleared';
$LANG['log_log_reset'] = 'Log settings reset';
$LANG['log_login_2fa'] = 'Incorrect authentication code';
$LANG['log_login_success'] = 'Login successful';
$LANG['log_login_missing'] = 'Username or password missing';
$LANG['log_login_unknown'] = 'Username unknown';
$LANG['log_login_locked'] = 'Account locked';
$LANG['log_login_pwd'] = 'Password incorrect';
$LANG['log_login_attempts'] = 'Too many failed login attempts';
$LANG['log_login_not_verified'] = 'User account not verified';
$LANG['log_login_ldap_pwd_missing'] = 'LDAP password missing';
$LANG['log_login_ldap_bind_failed'] = 'LDAP bind failed';
$LANG['log_login_ldap_connect_failed'] = 'LDAP connect failed';
$LANG['log_login_ldap_tls_failed'] = 'LDAP start TLS failed';
$LANG['log_login_ldap_username'] = 'LDAP username not found';
$LANG['log_login_ldap_search_bind_failed'] = 'LDAP search bind failed';
$LANG['log_login_ldap_anonymous_bind_failed'] = 'LDAP anonymous bind failed';
$LANG['log_login_oidc_no_account'] = 'OIDC: No local account found';
$LANG['log_login_oidc_admin_local_only'] = 'OIDC: Admin account is local-only';
$LANG['log_login_oidc_error'] = 'OIDC: Authentication error';
$LANG['log_logout'] = 'Logout';
$LANG['log_month_tpl_created'] = 'Month template created: ';
$LANG['log_month_tpl_updated'] = 'Month template updated: ';
$LANG['log_msg_all_confirmed_by'] = 'All news confirmed by ';
$LANG['log_msg_all_deleted_by'] = 'All news deleted by ';
$LANG['log_msg_confirmed'] = 'Message confirmed: ';
$LANG['log_msg_deleted'] = 'Message deleted: ';
$LANG['log_msg_email'] = 'E-mail sent by ';
$LANG['log_msg_message'] = 'Message sent: ';
$LANG['log_email_error'] = 'Email sending error: ';
$LANG['log_pattern_created'] = 'Absence Pattern created: ';
$LANG['log_pattern_updated'] = 'Absence Pattern updated: ';
$LANG['log_pattern_deleted'] = 'Absence Pattern deleted: ';
$LANG['log_perm_activated'] = 'Permission scheme activated: ';
$LANG['log_perm_deleted'] = 'Permission scheme deleted: ';
$LANG['log_perm_created'] = 'Permission scheme created: ';
$LANG['log_perm_reset'] = 'Permission scheme reset: ';
$LANG['log_perm_changed'] = 'Permission scheme changed: ';
$LANG['log_perm_repaired'] = 'Permission scheme repaired: ';
$LANG['log_perm_conflicts'] = 'Permission scheme conflicts resolved: ';
$LANG['log_region_created'] = 'Region created: ';
$LANG['log_region_deleted'] = 'Region deleted: ';
$LANG['log_region_ical'] = 'iCal file "';
$LANG['log_region_transferred'] = 'Region transfer: ';
$LANG['log_region_updated'] = 'Region updated: ';
$LANG['log_role_created'] = 'Role created: ';
$LANG['log_role_updated'] = 'Role updated: ';
$LANG['log_role_deleted'] = 'Role deleted: ';
$LANG['log_tcpimp_abs'] = 'TeamCal Pro absence types imported';
$LANG['log_tcpimp_allo'] = 'TeamCal Pro allowances imported';
$LANG['log_tcpimp_dayn'] = 'TeamCal Pro daynotes imported';
$LANG['log_tcpimp_groups'] = 'TeamCal Pro groups imported';
$LANG['log_tcpimp_hols'] = 'TeamCal Pro holidays imported';
$LANG['log_tcpimp_mtpl'] = 'TeamCal Pro region calendars imported';
$LANG['log_tcpimp_regs'] = 'TeamCal Pro regions imported';
$LANG['log_tcpimp_roles'] = 'TeamCal Pro roles imported';
$LANG['log_tcpimp_ugr'] = 'TeamCal Pro group memberships imported';
$LANG['log_tcpimp_users'] = 'TeamCal Pro user accounts imported';
$LANG['log_tcpimp_utpl'] = 'TeamCal Pro user calendars imported';
$LANG['log_user_2fa_removed'] = '2FA secret removed for: ';
$LANG['log_user_added'] = 'User added: ';
$LANG['log_user_updated'] = 'User profile updated: ';
$LANG['log_user_deleted'] = 'User deleted: ';
$LANG['log_user_archived_deleted'] = 'Archived user deleted: ';
$LANG['log_user_archived'] = 'User archived: ';
$LANG['log_user_restored'] = 'User restored: ';
$LANG['log_user_registered'] = 'User registration: ';
$LANG['log_user_pwd_request'] = 'Password token to: ';
$LANG['log_user_pwd_reset'] = 'User password reset: ';
$LANG['log_user_avatar_uploaded'] = 'User avatar uploaded: ';
$LANG['log_user_group_updated'] = 'User type and/or group assignment updated';
$LANG['log_user_verify_approval'] = 'User verified, approval needed: ';
$LANG['log_user_verify_unlocked'] = 'User verified, unlocked and unhidden: ';
$LANG['log_user_verify_mismatch'] = 'User verification code does not match: ';
$LANG['log_user_verify_usr_notexist'] = 'User does not exist: ';
$LANG['log_user_verify_code_notexist'] = 'Verification code does not exist: ';
