<?php
if (!defined('VALID_ROOT')) {
  exit('');
}
/**
 * Language strings German: Log page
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
$LANG['log_abs_created'] = 'Abwesenheitstyp angelegt: ';
$LANG['log_abs_deleted'] = 'Abwesenheitstyp gelöscht: ';
$LANG['log_request_requested'] = 'Abwesenheitsantrag gestellt: ';
$LANG['log_request_approved'] = 'Abwesenheitsantrag genehmigt: ';
$LANG['log_request_declined'] = 'Abwesenheitsantrag abgelehnt: ';
$LANG['log_request_cancelled'] = 'Abwesenheitsantrag zurückgezogen: ';
$LANG['log_abs_updated'] = 'Abwesenheitstyp aktualisiert: ';
$LANG['log_cal_grp_tpl_chg'] = 'Gruppenkalender geändert: ';
$LANG['log_cal_tplusr_def_tpl'] = 'Template-Benutzerkalender erstellt: ';
$LANG['log_cal_usr_def_tpl'] = 'Benutzerkalender erstellt: ';
$LANG['log_cal_usr_tpl_chg'] = 'Benutzerkalender geändert: ';
$LANG['log_cal_usr_tpl_clr'] = 'Benutzerkalender geleert: ';
$LANG['log_calopt'] = 'Kalenderoptionen geändert';
$LANG['log_clear'] = 'Periode löschen';
$LANG['log_clear_confirm'] = 'Bist du sicher, dass du alle Ereignisse in der angezeigten Periode löschen willst?<br>
      Es werden alle Ereignisse jedes Ereignistyps in dieser Periode gelöscht, auch wenn sie in den Logbuch-Einstellungen verborgen wurden.';
$LANG['log_config'] = 'Systemkonfiguration geändert';
$LANG['log_csv_import'] = 'CSV Benutzerimport: ';
$LANG['log_db_cleanup_before'] = 'Datenbank Löschung bevor ';
$LANG['log_db_delete_archive'] = 'Datenbank Löschung: Alle archivierten Datensätze';
$LANG['log_db_delete_groups'] = 'Datenbank Löschung: Alle Gruppen';
$LANG['log_db_delete_log'] = 'Datenbank Löschung: Logbuch gelöscht';
$LANG['log_db_delete_msg'] = 'Datenbank Löschung: Alle Benachrichtigungen';
$LANG['log_db_delete_msg_orph'] = 'Datenbank Löschung: Alle verwaisten Benachrichtigungen';
$LANG['log_db_delete_perm'] = 'Datenbank Löschung: Alle individuellen Berechtigungsschemata';
$LANG['log_db_delete_users'] = 'Datenbank Löschung: Alle Benutzer';
$LANG['log_db_export'] = 'Datenbank Export: ';
$LANG['log_db_import'] = 'Datenbank-Import aus 5.3.7: ';
$LANG['log_db_optimized'] = 'Datenbank optimiert';
$LANG['log_db_reset'] = 'Datenbank zurückgesetzt';
$LANG['log_db_restore'] = 'Datenbank wiederhergestellt von ';
$LANG['log_decl_updated'] = 'Ablehnungseinstellungen aktualisiert';
$LANG['log_dn_created'] = 'Tagesnotiz angelegt: ';
$LANG['log_dn_deleted'] = 'Tagesnotiz gelöscht: ';
$LANG['log_dn_updated'] = 'Tagesnotiz aktualisiert: ';
$LANG['log_filterCalopt'] = 'Kalenderoptionen';
$LANG['log_filterConfig'] = 'Konfiguration';
$LANG['log_filterDatabase'] = 'Datenbank';
$LANG['log_filterGroup'] = 'Gruppe';
$LANG['log_filterLogin'] = 'Login';
$LANG['log_filterLoglevel'] = 'Login';
$LANG['log_filterNews'] = 'Nachrichten';
$LANG['log_filterPatterns'] = 'Abwesenheitsmuster';
$LANG['log_filterPermission'] = 'Berechtigung';
$LANG['log_filterRegistration'] = 'Registrierung';
$LANG['log_filterRole'] = 'Rolle';
$LANG['log_filterUser'] = 'Nutzer';
$LANG['log_group_created'] = 'Gruppe angelegt: ';
$LANG['log_group_deleted'] = 'Gruppe gelöscht: ';
$LANG['log_group_updated'] = 'Gruppe aktualisiert: ';
$LANG['log_header_event'] = 'Ereignis';
$LANG['log_header_ip'] = 'IP';
$LANG['log_header_type'] = 'Ereignistyp';
$LANG['log_header_user'] = 'Nutzer';
$LANG['log_header_when'] = 'Zeitstempel (UTC)';
$LANG['log_hol_created'] = 'Feiertag angelegt: ';
$LANG['log_hol_deleted'] = 'Feiertag gelöscht: ';
$LANG['log_hol_updated'] = 'Feiertag aktualisiert: ';
$LANG['log_imp_success'] = 'CSV Import: ';
$LANG['log_license_unavailable'] = 'Lizenzinformationen konnten nicht abgerufen werden: ';
$LANG['log_log_cleared'] = 'Logbuch geleert';
$LANG['log_log_updated'] = 'Logbucheinstellungen aktualisiert';
$LANG['log_log_reset'] = 'Logbucheinstellungen zurückgesetzt';
$LANG['log_login_2fa'] = 'Falscher Authentifizierungscode';
$LANG['log_login_attempts'] = 'Zu viele fehlgeschlagene Loginversuche';
$LANG['log_login_ldap_bind_failed'] = 'LDAP Bind fehlgeschlagen';
$LANG['log_login_ldap_connect_failed'] = 'LDAP Verbindung fehlgeschlagen';
$LANG['log_login_ldap_pwd_missing'] = 'LDAP Passwort nicht angegeben';
$LANG['log_login_ldap_search_bind_failed'] = 'LDAP Suche-Bind fehlgeschlagen';
$LANG['log_login_ldap_anonymous_bind_failed'] = 'Anonyme LDAP Bindung fehlgeschlagen';
$LANG['log_login_oidc_no_account'] = 'OIDC: Kein lokales Konto gefunden';
$LANG['log_login_oidc_admin_local_only'] = 'OIDC: Admin-Konto ist nur lokal';
$LANG['log_login_oidc_error'] = 'OIDC: Authentifizierungsfehler';
$LANG['log_login_ldap_tls_failed'] = 'LDAP Start TLS fehlgeschlagen';
$LANG['log_login_ldap_username'] = 'LDAP Benutzername unbekannt';
$LANG['log_login_locked'] = 'Konto geblockt';
$LANG['log_login_missing'] = 'Benutzername oder Passwort nicht angegeben';
$LANG['log_login_not_verified'] = 'Benutzerkonto nicht verifiziert';
$LANG['log_login_pwd'] = 'Passwort falsch';
$LANG['log_login_success'] = 'Login erfolgreich';
$LANG['log_login_unknown'] = 'Benutzername unbekannt';
$LANG['log_logout'] = 'Logout';
$LANG['log_month_tpl_created'] = 'Monats-Template angelegt: ';
$LANG['log_month_tpl_updated'] = 'Monats-Template aktualisiert: ';
$LANG['log_msg_all_confirmed_by'] = 'Alle Nachrichten bestätigt durch ';
$LANG['log_msg_all_deleted_by'] = 'Alle Nachrichten gelöscht durch ';
$LANG['log_msg_confirmed'] = 'Benachrichtigung bestätigt: ';
$LANG['log_msg_deleted'] = 'Benachrichtigung gelöscht: ';
$LANG['log_msg_email'] = 'E-Mail gesendet an ';
$LANG['log_msg_message'] = 'Benachrichtigung gesendet: ';
$LANG['log_email_error'] = 'E-Mail Sende-Fehler: ';
$LANG['log_pattern_created'] = 'Abwesenheitsmuster angelegt: ';
$LANG['log_pattern_deleted'] = 'Abwesenheitsmuster gelöscht: ';
$LANG['log_pattern_updated'] = 'Abwesenheitsmuster aktualisiert: ';
$LANG['log_perm_activated'] = 'Benachrichtigungsschema aktiviert: ';
$LANG['log_perm_changed'] = 'Benachrichtigungsschema geändert: ';
$LANG['log_perm_created'] = 'Benachrichtigungsschema angelegt: ';
$LANG['log_perm_deleted'] = 'Benachrichtigungsschema gelöscht: ';
$LANG['log_perm_reset'] = 'Benachrichtigungsschema zurückgesetzt: ';
$LANG['log_perm_repaired'] = 'Berechtigungsschema repariert: ';
$LANG['log_perm_conflicts'] = 'Konflikte im Berechtigungsschema behoben: ';
$LANG['log_region_created'] = 'Region angelegt: ';
$LANG['log_region_deleted'] = 'Region gelöscht: ';
$LANG['log_region_ical'] = 'iCal Datei "';
$LANG['log_region_transferred'] = 'Region übertragen: ';
$LANG['log_region_updated'] = 'Region aktualisiert: ';
$LANG['log_role_created'] = 'Rolle angelegt: ';
$LANG['log_role_deleted'] = 'Rolle gelöscht: ';
$LANG['log_role_updated'] = 'Rolle aktualisiert: ';
$LANG['log_settings'] = 'Logbuch-Einstellungen';
$LANG['log_settings_event'] = 'Ereignistyp';
$LANG['log_settings_log'] = 'Ereignistyp loggen';
$LANG['log_settings_show'] = 'Ereignistyp anzeigen';
$LANG['log_sort_asc'] = 'Aufsteigend sortieren...';
$LANG['log_sort_desc'] = 'Absteigend sortieren...';
$LANG['log_statistics'] = 'Statistiken';
$LANG['log_statistics_timeframe'] = 'Zeitraum';
$LANG['log_statistics_last_day'] = 'Heute';
$LANG['log_statistics_last_week'] = 'Diese Woche';
$LANG['log_statistics_last_month'] = 'Dieser Monat';
$LANG['log_statistics_last_quarter'] = 'Dieses Quartal';
$LANG['log_statistics_last_year'] = 'Dieses Jahr';
$LANG['log_statistics_overall'] = 'Insgesamt';
$LANG['log_statistics_event_types'] = 'Ereignistypen';
$LANG['log_statistics_select_all'] = 'Alle auswählen';
$LANG['log_statistics_unselect_all'] = 'Alle abwählen';
$LANG['log_statistics_select_types'] = 'Wählen Sie Ereignistypen für die Anzeige im Diagramm';
$LANG['log_statistics_chart_title'] = 'Ereignisstatistiken';
$LANG['log_statistics_no_data'] = 'Keine Daten verfügbar. Bitte wählen Sie mindestens einen Ereignistyp.';
$LANG['log_tcpimp_abs'] = 'TeamCal Pro Abwesenheitstypen importiert';
$LANG['log_tcpimp_allo'] = 'TeamCal Pro Erlaubte Abwesenheiten importiert';
$LANG['log_tcpimp_dayn'] = 'TeamCal Pro Tagesnotizen importiert';
$LANG['log_tcpimp_groups'] = 'TeamCal Pro Gruppen importiert';
$LANG['log_tcpimp_hols'] = 'TeamCal Pro Feiertage importiert';
$LANG['log_tcpimp_mtpl'] = 'TeamCal Pro Regionenkalender importiert';
$LANG['log_tcpimp_regs'] = 'TeamCal Pro Regionen importiert';
$LANG['log_tcpimp_roles'] = 'TeamCal Pro Rollen importiert';
$LANG['log_tcpimp_ugr'] = 'TeamCal Pro Gruppenmitgliedschaften importiert';
$LANG['log_tcpimp_users'] = 'TeamCal Pro Benutzerkonten importiert';
$LANG['log_tcpimp_utpl'] = 'TeamCal Pro Nutzerkalender importiert';
$LANG['log_title'] = 'System Logbuch';
$LANG['log_title_events'] = 'Ereignisse';
$LANG['log_user_2fa_removed'] = '2FA Secret entfernt für: ';
$LANG['log_user_added'] = 'Benutzer angelegt: ';
$LANG['log_user_archived'] = 'Benutzer archiviert: ';
$LANG['log_user_archived_deleted'] = 'Archivierter Benutzer gelöscht: ';
$LANG['log_user_avatar_uploaded'] = 'Benutzer-Avatar hochgeladen: ';
$LANG['log_user_deleted'] = 'Benutzer gelöscht: ';
$LANG['log_user_group_updated'] = 'Benutzertyp oder -mitgliedschaft aktualisiert';
$LANG['log_user_pwd_request'] = 'Passwort Token an: ';
$LANG['log_user_pwd_reset'] = 'Passwort zurückgesetzt: ';
$LANG['log_user_registered'] = 'Benutzer Registrierung: ';
$LANG['log_user_restored'] = 'Benutzer reaktiviert: ';
$LANG['log_user_updated'] = 'Benutzerprofil aktualisiert: ';
$LANG['log_user_verify_approval'] = 'Benutzer verifiziert, Bestätigung erforderlich: ';
$LANG['log_user_verify_code_notexist'] = 'Verifizierungscode nicht gefunden: ';
$LANG['log_user_verify_mismatch'] = 'Verifizierungscode stimmt nicht überein: ';
$LANG['log_user_verify_unlocked'] = 'Benutzer verifiziert, und freigeschaltet: ';
$LANG['log_user_verify_usr_notexist'] = 'Benutzer nicht gefunden: ';
