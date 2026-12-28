<?php
$releases = [
  //---------------------------------------------------------------------------
  [
    'version' => '6.3.1',
    'date' => '2026-12-28',
    'info' => 'Bigfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix uploaded files being accessible to anyone who knew their address, without logging in', 'issue' => '' ],
      [ 'summary' => "Fix an upload with the name of another user's file replacing that file and giving the uploader access to it", 'issue' => '' ],
      [ 'summary' => 'Fix the Update and Clear buttons of the attachment shares ending in an error', 'issue' => '' ],
      [ 'summary' => 'Fix the server not checking that only the uploader or the administrator changes the shares of an attachment', 'issue' => '' ],
      [ 'summary' => 'Fix an error on every page for a logged-in user without a stored language option', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.3.0',
    'date' => '2026-12-08',
    'info' => 'Feature release: approval workflow with requests, and separate permissions for the administration areas. Upgrading from 6.2.x comes with a small database update script (see doc/UPGRADEINFO.md). Absence types with "approval required" no longer write the days directly, and existing admin grants are copied to the new permissions.',
    'bugfixes' => [
      [ 'summary' => 'Fix deleting an absence type failing with a database error while requests use it', 'issue' => '' ],
      [ 'summary' => 'Fix the approval check of the calendar editor stopping after the first day that reached a threshold, so later days were written without approval', 'issue' => '' ],
      [ 'summary' => 'Fix changes to absence types not being written to the log; the log type Absence now has its own settings on the Log page', 'issue' => '' ],
      [ 'summary' => 'Fix the user list of the calendar editor missing the members of managed groups for users who may edit only those', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Approval workflow: for absence types with "approval required" the calendar editor files a request per date range instead of writing the days. The days enter the calendar when a manager approves', 'issue' => '' ],
      [ 'summary' => 'New Requests page with the tabs Pending, History and My requests, filters by group, user, type, status and period, approve and decline with reasons (mandatory when declining) and bulk actions', 'issue' => '' ],
      [ 'summary' => 'Any manager of the groups of a user may decide a request, the first decision wins; users without a manager are decided by the administrators; a manager without a co-manager approves their own requests', 'issue' => '' ],
      [ 'summary' => 'Cancelling an approved absence of an approval type is a cancellation request; a requester can withdraw an open request or withdraw it and file it again', 'issue' => '' ],
      [ 'summary' => 'Open requests show hatched in the calendar and the calendar editor (open cancellations crossed out in the editor) and are counted as pending in the allowance (Remainder, profile, absence summary) and in the coverage checks', 'issue' => '' ],
      [ 'summary' => 'New absence type option "Pending requests count toward coverage"', 'issue' => '' ],
      [ 'summary' => 'Coverage warnings per request on the Pending tab (maximum absent, minimum present); they never block a decision', 'issue' => '' ],
      [ 'summary' => 'Sidebar badge with the number of open requests, and a pending approvals tile on the home dashboard that reads the new requests', 'issue' => '' ],
      [ 'summary' => 'Emails for a filed request (to the approvers), an approved request and a declined request (to the requester, with the reason) in English, German, Spanish and French', 'issue' => '' ],
      [ 'summary' => 'Log entries (log type Absence) for requested, approved, declined and cancelled requests', 'issue' => '' ],
      [ 'summary' => 'New permissions requestsview, requestsmanage and requestsall', 'issue' => '' ],
      [ 'summary' => 'Split the Administration permission into Configuration, Users, Database, Log, Permissions, PHP Info and Allowances; Administration (All) remains as the umbrella', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Copy every existing admin grant to the seven new administration permissions on upgrade, so no role loses access', 'issue' => '' ],
      [ 'summary' => 'Grant least-privilege administration, for example user management without database maintenance, the log or permission editing', 'issue' => '' ],
      [ 'summary' => 'Entries that managers make directly in a calendar of an approval type leave an approved request "entered directly" for the history', 'issue' => '' ],
      [ 'summary' => 'Requests are deleted with their user and with "delete data before / all" of the database maintenance', 'issue' => '' ],
      [ 'summary' => 'Ask for confirmation when an absence type is created or saved without any group', 'issue' => '' ],
    ],
    'removals' => [
      [ 'summary' => 'The "not approved" daynote and the email to managers that asked them to edit the calendar of the user. Entries made before the upgrade are not converted and keep their daynote', 'issue' => '' ],
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.2.1',
    'date' => '2026-12-06',
    'info' => 'Feature release: new home dashboard. Upgrading from 6.2.0 requires no database changes.',
    'bugfixes' => [
    ],
    'features' => [
      [ 'summary' => "New home dashboard with Who's out, pending approvals, upcoming holidays, allowances, monthly absence trends and KPI tiles", 'issue' => '' ],
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.2.0',
    'date' => '2026-12-05',
    'info' => 'Feature release: new page layout and new email design. Upgrading from 6.1.x comes with a small database update script (see doc/UPGRADEINFO.md).',
    'bugfixes' => [
      [ 'summary' => 'Fix the calendar view keeping the last stored calendar width in wide mode', 'issue' => '' ],
      [ 'summary' => 'Fix the hint of the Year calendar on phones showing HTML tags', 'issue' => '' ],
      [ 'summary' => 'Fix the Message Editor menu entry showing in the sidebar while messages are deactivated', 'issue' => '' ],
      [ 'summary' => 'Fix the sidebar View menu being missing for users who may only see the statistics', 'issue' => '' ],
      [ 'summary' => 'Fix wide lists (users, groups, roles, log, absences, holidays, regions, patterns, absence summary) running over their space or being cut off in print', 'issue' => '' ],
      [ 'summary' => 'Fix the absence approval email showing unfilled placeholders and no icon, and ignoring the language of the manager', 'issue' => '' ],
      [ 'summary' => 'Fix names and descriptions being inserted into emails without escaping', 'issue' => '' ],
      [ 'summary' => 'Fix emails in a second language getting the subject of another language', 'issue' => '' ],
      [ 'summary' => 'Fix links in emails containing a double slash', 'issue' => '' ],
      [ 'summary' => 'Fix emails from the Message Editor losing their line breaks', 'issue' => '' ],
      [ 'summary' => 'Fix errors in the English and German email texts', 'issue' => '' ],
      [ 'summary' => 'Fix emails from the Message Editor being rejected by mail servers because they used the address of the author as sender', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'New page layout with one sidebar and one navbar for all users, replacing the top menu and sidebar layouts', 'issue' => '' ],
      [ 'summary' => 'Hide the sidebar or shrink it to icons, remembered by the browser; on phones it opens as an overlay', 'issue' => '' ],
      [ 'summary' => 'Notifications bell in the navbar with the number of messages', 'issue' => '' ],
      [ 'summary' => 'Language menu with flags in the navbar (replaces the sidebar language menu of 6.1.1)', 'issue' => '' ],
      [ 'summary' => 'New Classic and Subtle color schemes with a live preview, a per-user override in the profile and a selector in the navbar', 'issue' => '' ],
      [ 'summary' => 'New email design with buttons for the main action, an embedded icon and a plain text version', 'issue' => '' ],
      [ 'summary' => 'New accounts get a link to set their password, valid for 7 days, instead of the password in the email', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'New three-column footer with copyright, page links and version', 'issue' => '' ],
      [ 'summary' => 'Rename the footer link to "Privacy Policy" and show it only if the data privacy page is enabled', 'issue' => '' ],
      [ 'summary' => 'Apply the wide screen mode to the page content only', 'issue' => '' ],
      [ 'summary' => 'Do not print the sidebar and navbar', 'issue' => '' ],
      [ 'summary' => 'Reload the calendar for a new width without adding a browser history entry', 'issue' => '' ],
      [ 'summary' => 'Update PHPMailer to 7.4.1, which fixes several security advisories', 'issue' => '' ],
      [ 'summary' => 'Greet email recipients by name, in their own language', 'issue' => '' ],
      [ 'summary' => 'List only the days with an absence in the email about a changed user calendar', 'issue' => '' ],
      [ 'summary' => 'Send emails from the Message Editor in the email layout, with the name of the sender', 'issue' => '' ],
      [ 'summary' => 'Show the footer copyright name and URL of the System Settings in emails', 'issue' => '' ],
      [ 'summary' => 'Cancel an unused "set password" link when the password is changed', 'issue' => '' ],
      [ 'summary' => 'Send no notification to subscribers without an email address', 'issue' => '' ],
      [ 'summary' => 'Use the formal "Sie" in the German emails', 'issue' => '' ],
      [ 'summary' => 'Rename the mail settings to \'Mail Sender Name\' and \'Mail Sender Address\' and explain what they are used for', 'issue' => '' ],
    ],
    'removals' => [
      [ 'summary' => 'Remove the menu position setting from the configuration and the user profile', 'issue' => '' ],
      [ 'summary' => 'Remove the social media icons from the footer and their field from the System Settings (the stored value is kept)', 'issue' => '' ],
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.1.1',
    'date' => '2026-12-03',
    'info' => 'Bugfix release. Upgrading from 6.1.0 requires no database changes.',
    'bugfixes' => [
      [ 'summary' => 'Fix `Undefined array key "absum_unlimited"` warnings on the Year and Month calendar pages by loading the absence language file for the calendar views', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Move the language selection from the Home menu to its own sidebar menu item below the theme selector', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Center the login, two-factor and password reset dialogs vertically', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.1.0',
    'date' => '2026-12-02',
    'info' => 'Performance and security release. Same look and features as 6.0, much faster on large calendars. One new database index (see doc/UPGRADEINFO.md). Requires 6.0.x, PHP 8.2+ and MariaDB 10.4+ / MySQL 8.0+',
    'bugfixes' => [
      [ 'summary' => 'Fix the user and event search of the log filter having no effect', 'issue' => '' ],
      [ 'summary' => 'Fix "All (by group)" group filter showing a flat list when the default group filter is "All"', 'issue' => '' ],
      [ 'summary' => 'Fix "Hide Managers in All-by-Group and Group Display" having no effect in the display of a single group', 'issue' => '' ],
      [ 'summary' => 'Fix HTTP 500 on the Attachments page when a file in the upload folder has no database record', 'issue' => '' ],
      [ 'summary' => 'Fix missing styles on the error pages for a missing PHP extension or a missing installation', 'issue' => '' ],
      [ 'summary' => 'Fix the log statistics loading Chart.js from a fixed version folder', 'issue' => '' ],
      [ 'summary' => 'Fix the absence and presence statistics for a single group showing an empty bar', 'issue' => '' ],
      [ 'summary' => 'Fix upgrade instructions deleting the upload folder with avatars and attachments', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Add a "Print PDF" button to the Year and Month calendar pages', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Load calendar data with a small, fixed number of queries per page, independent of the number of users (month view with 200 users: 2.2 s -> 0.13 s, year view: 188 ms -> 21 ms)', 'issue' => '' ],
      [ 'summary' => 'Cache configuration, permissions, users, groups, memberships and options per request instead of querying them for every check', 'issue' => '' ],
      [ 'summary' => 'Compute statistics, remainder and absence counts with aggregate queries (statistics trends: 4.7 s -> 0.13 s)', 'issue' => '' ],
      [ 'summary' => 'Load the log page by page from the server instead of rendering all events at once (50,000 events: 2.1 s -> 0.06 s)', 'issue' => '' ],
      [ 'summary' => 'Cache the license server answer for 24 hours, so admin pages no longer wait for it', 'issue' => '' ],
      [ 'summary' => 'Add a covering index on the absence days for the calendar, statistics and remainder queries', 'issue' => '' ],
      [ 'summary' => 'Keep compiled templates per version and build, so templates of an older version are never used after an upgrade', 'issue' => '' ],
      [ 'summary' => 'Send cache headers for static files and versioned links for the application CSS and JS', 'issue' => '' ],
      [ 'summary' => 'Escape user text in form fields and in the day notes of the calendar editor', 'issue' => '' ],
      [ 'summary' => 'Harden the login cookie (rejected for locked accounts, bound to the password, SameSite) and renew the session id at login', 'issue' => '' ],
      [ 'summary' => 'Use constant-time CSRF token checks on every form', 'issue' => '' ],
      [ 'summary' => 'Send nosniff, Referrer-Policy and Content-Security-Policy headers', 'issue' => '' ],
      [ 'summary' => 'Limit password reset mails to one per account every 5 minutes, and only for the matching e-mail address', 'issue' => '' ],
      [ 'summary' => 'Never execute scripts in the upload folder', 'issue' => '' ],
      [ 'summary' => 'Update Bootstrap 5.3.9, Bootstrap Icons 1.13.2, Chart.js 4.6.2, Coloris 0.26.0, Font Awesome 7.3.1, jQuery 4.1.0 and all Composer packages', 'issue' => '' ],
      [ 'summary' => 'Use a light gray sidebar and navbar in the light theme instead of dark', 'issue' => '' ],
      [ 'summary' => 'Rename the sidebar menu with the calendar options from "Administration" to "Configuration"', 'issue' => '' ],
      [ 'summary' => 'Change the user manual link to the new base URL https://book.lewe.com/teamcalneo/', 'issue' => '' ],
    ],
    'removals' => [
      [ 'summary' => 'Remove unused library files (single icon SVGs, sources, source maps, demo files, html5shiv, respond.js, Popper)', 'issue' => '' ],
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.0.2',
    'date' => '2026-11-30',
    'info' => 'Bugfix and improvement release',
    'bugfixes' => [
      [ 'summary' => 'Fix browser Back button asking to resubmit the form after saving in the calendar editor (Post/Redirect/Get)', 'issue' => '' ],
      [ 'summary' => 'Fix error on saving region calendar', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Keep calendar view filters (month, region, group, absence type, search) for anonymous visitors during the browser session', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.0.1',
    'date' => '2026-10-18',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix jQuery 4.0.0 now() bug', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '6.0.0',
    'date' => '2026-10-01',
    'info' => 'New major release. Must be on 5.3.7 before upgrading. Requires PHP 8.2+ and MariaDB 10.4+ / MySQL 8.0+',
    'bugfixes' => [
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Refactor the database to a modern, secure and performing structure', 'issue' => '' ],
      [ 'summary' => 'Improve performance in calendar loading', 'issue' => '' ],
      [ 'summary' => 'Add return code 97 for LDAP anonymous bind failed', 'issue' => '' ],
      [ 'summary' => 'Update dependencies', 'issue' => '' ],
      [ 'summary' => 'Enhance LDAP configuration documentation and improve connection handling in LdapService', 'issue' => '#112' ],
      [ 'summary' => 'Enhance security in dispatchLegacy by validating action names to prevent local file inclusion', 'issue' => '#111' ],
    ],
    'removals' => [
      [ 'summary' => 'Remove obsolete Chart.js 4.4.7 folder (new version installed)', 'issue' => '' ],
      [ 'summary' => 'Remove Syntaxhighlighter addon (not used anymore)', 'issue' => '' ],
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.7',
    'date' => '2026-09-14',
    'info' => 'Security release. Updating is strongly recommended.',
    'bugfixes' => [
      [ 'summary' => 'Fix forgeable login cookie that allowed an authentication bypass', 'issue' => '' ],
      [ 'summary' => 'Fix bad login counter not being persisted, leaving brute force protection ineffective', 'issue' => '' ],
      [ 'summary' => 'Fix bad login lock never expiring and being confused with an administrative account lock', 'issue' => '' ],
      [ 'summary' => 'Fix login grace period being compared against an unparsed date string', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Add license reetrieval error to TCN log', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.6',
    'date' => '2026-07-22',
    'info' => 'Improvement release.',
    'bugfixes' => [
      [ 'summary' => 'Fix overflow rule for mobile devices', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Move APPLICATION_URL to .env file', 'issue' => '' ],
      [ 'summary' => 'Refactor redirect logic in calendar-responsive.js to prevent infinite reloads', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.5',
    'date' => '2026-07-22',
    'info' => 'Improvement release.',
    'bugfixes' => [
      [ 'summary' => 'Fix uncaught type error bug', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Move APPLICATION_URL to .env file', 'issue' => '' ],
      [ 'summary' => 'Refactor redirect logic in calendar-responsive.js to prevent infinite reloads', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.4',
    'date' => '2026-07-17',
    'info' => 'Bugfix release.',
    'bugfixes' => [
      [ 'summary' => 'Fix repeat header row bug', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.3',
    'date' => '2026-07-07',
    'info' => 'Bugfix release.',
    'bugfixes' => [
      [ 'summary' => 'Fix All-by-group display bug', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.2',
    'date' => '2026-06-30',
    'info' => 'Improvement release.',
    'bugfixes' => [
      [ 'summary' => 'Fix array_slice() error in CalendarViewController', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.1',
    'date' => '2026-06-26',
    'info' => 'Improvement release.',
    'bugfixes' => [
      [ 'summary' => 'Fix sample.sql script (add missing id field to group table)', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Each month table is lazy loaded one by one (improved performance when loading multiple months)', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.3.0',
    'date' => '2026-06-12',
    'info' => 'Improvement release. Check the manual for the newly introduced OIDC feature.',
    'bugfixes' => [
    ],
    'features' => [
      [ 'summary' => 'New OIDC authentication feature', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/23' ],
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.2.0',
    'date' => '2026-06-09',
    'info' => 'Improvement and Bugfix release. ATTENTION: The installation procedure has changed. Please check the updated doc/UPGRADEINFO.md file.',
    'bugfixes' => [
      [ 'summary' => 'Fix edit group calendar bug', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/19' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Improve group memebership edit behavior', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/20' ],
      [ 'summary' => 'Improved installation and upgrade procedure', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/21' ],
      [ 'summary' => 'Update dependency modules', 'issue' => '' ],
      [ 'summary' => 'Update summernote addon to 0.9.1', 'issue' => '' ],
      [ 'summary' => 'Update datatables addon to 2.3.8', 'issue' => '' ],
      [ 'summary' => 'Update Font Awesome to 7.2.0', 'issue' => '' ],
      [ 'summary' => 'Update jQuery to 4.0.0', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.1.4',
    'date' => '2026-06-05',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix bug in basic.sql', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/18' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.1.3',
    'date' => '2026-06-04',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix env variables in installation script', 'issue' => '' ],
      [ 'summary' => 'Fix GitHub release workflow', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/17' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Add proper error message when PHP curl module is missing', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/16' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.1.2',
    'date' => '2026-05-23',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix update_4_to_5.0.0.sql script', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Improve database repair process to find key case mismatches', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.1.1',
    'date' => '2026-05-19',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix security alerts for twig module', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.1.0',
    'date' => '2026-05-14',
    'info' => 'Feature release',
    'bugfixes' => [
    ],
    'features' => [
      [ 'summary' => 'Database structure repair feature', 'issue' => '' ],
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.9',
    'date' => '2026-04-23',
    'info' => 'Improvement release',
    'bugfixes' => [
      [ 'summary' => 'Fix Absence Type statistics', 'issue' => '' ],
      [ 'summary' => 'Fix Presence Type statistics', 'issue' => '' ],
      [ 'summary' => 'Fix Remainder statistics', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Mobile devices (different screen widths) are now automatically supported', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.8',
    'date' => '2026-04-20',
    'info' => 'Improvement release',
    'bugfixes' => [
      [ 'summary' => 'Security update phpunit', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.7',
    'date' => '2026-04-15',
    'info' => 'Improvement release',
    'bugfixes' => [
      [ 'summary' => 'Security update phpseclib to latest version', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.6',
    'date' => '2026-04-04',
    'info' => 'Improvement release',
    'bugfixes' => [
      [ 'summary' => 'Fix some default passwords in sample.sql', 'issue' => '' ],
      [ 'summary' => 'Fix calendar view settings for logged in users', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Improved symbol and icon alignment in calendar cells', 'issue' => '' ],
      [ 'summary' => 'Refactor data retrieval in several controllers for improved efficiency', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.5',
    'date' => '2026-03-24',
    'info' => 'Bugfix release',
    'bugfixes' => [
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Absence page now honors icon or character ID setting from calendar options', 'issue' => '' ],
      [ 'summary' => 'Allow # plus 6 character color codes in color picker fields on manual entry', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.4',
    'date' => '2026-03-22',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fix faulty sql files in sql folder', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.3',
    'date' => '2026-03-13',
    'info' => 'Feature release',
    'bugfixes' => [
      [ 'summary' => 'Fix missing noCaching block in head tag', 'issue' => '' ],
      [ 'summary' => 'Fix maintenance page layout', 'issue' => '' ],
      [ 'summary' => 'Remove old colorpicker due to vulnerability in jQuery 1.3.2', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Allow to configure database server port and socket', 'issue' => '' ],
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.2',
    'date' => '2026-02-10',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fixed bugs on password reset page', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.1',
    'date' => '2026-02-10',
    'info' => 'Bugfix release',
    'bugfixes' => [
      [ 'summary' => 'Fixed navbar/sidebar permission bug', 'issue' => '' ],
      [ 'summary' => 'Fixed missing group table update in sql/update_4_to_5.0.0.sql', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '5.0.0',
    'date' => '2026-02-09',
    'info' => 'New major release with complete code refactoring.',
    'bugfixes' => [
      [ 'summary' => 'Fixed admin users not seeing all group on Notification tab', 'issue' => '' ],
      [ 'summary' => 'Fixed missing language keys in calendar view', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Added new languages Spanish and French (via AI translators so forgive any mistakes)', 'issue' => '' ],
      [ 'summary' => 'Added new demo groups and users', 'issue' => '' ],
      [ 'summary' => 'Added three new statistics: Trends, Day of Week, Duration', 'issue' => '' ],
      [ 'summary' => 'Added Summernote WYSIWYG editor', 'issue' => '' ],
      [ 'summary' => 'Added Log Statistics', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Updated sample database (split in core and demo data)', 'issue' => '' ],
      [ 'summary' => 'Updated Bootstrap Icons 1.11.3 to 1.13.1', 'issue' => '' ],
      [ 'summary' => 'Updated Datatables 2.2.0 to 2.3.6', 'issue' => '' ],
      [ 'summary' => 'Updated ChartJs 4.4.7 to 4.5.1', 'issue' => '' ],
      [ 'summary' => 'Updated jQuery 3.7.1 to 4.0.0', 'issue' => '' ],
      [ 'summary' => 'Updated jQuery UI 1.14.1 to 1.14.2', 'issue' => '' ],
      [ 'summary' => 'Replaced Securimage CAPTCHA with new internal CaptchaService (Math + Honeypot)', 'issue' => '' ],
      [ 'summary' => 'Set focus on search input in calendar user search dialog', 'issue' => '' ],
      [ 'summary' => 'Allow multiple absence types in absence monitoring', 'issue' => '' ],
      [ 'summary' => 'Implemented a much nicer email template for notifications', 'issue' => '' ],
      [ 'summary' => 'Added "default" to the user profile option "Menu Position" (global setting)', 'issue' => '' ],
      [ 'summary' => 'Tooltip Counter for absences in the calendar now shows (taken current month/taken current year)', 'issue' => '' ],
      [ 'summary' => 'Some pages have been pimped a bit. Check out the Under Maintenance page...', 'issue' => '' ],
    ],
    'removals' => [
      [ 'summary' => 'Removed obsolete Securimage module', 'issue' => '' ],
      [ 'summary' => 'Removed option to display viewport info in the footer', 'issue' => '' ],
      [ 'summary' => 'Removed Google+ and Skype fields from user profile (added Instagram, TikTok and Xing)', 'issue' => '' ],
      [ 'summary' => 'Removed the old demo groups and users', 'issue' => '' ],
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.3.4',
    'date' => '2026-01-29',
    'info' => 'Bugfix and improvement release',
    'bugfixes' => [
      [ 'summary' => 'Fixed missing Registration tab on system settings page', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Increased size of daynote indicator', 'issue' => '' ],
      [ 'summary' => 'Set focus on search input in calendar user search dialog', 'issue' => '' ],
      [ 'summary' => 'Allow multiple absence types in absence monitoring underneath username', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.3.3',
    'date' => '2026-01-22',
    'info' => 'Bugfix, feature and improvement release',
    'bugfixes' => [
      [ 'summary' => 'Fixed back-to-top icon', 'issue' => '' ],
      [ 'summary' => 'Fixed calendar search bug', 'issue' => '' ],
      [ 'summary' => 'Fixed search and filter on users page', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Made captcha image optional on Message Editor page (via System Settings)', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Added option to disable search bind for LDAP', 'issue' => '' ],
      [ 'summary' => 'Renamed "Framework Configuration" to "System Settings"', 'issue' => '' ],
      [ 'summary' => 'Removed duplicate search form from groups, roles and log page', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.3.2',
    'date' => '2026-01-15',
    'info' => 'Bugfix, feature and improvement release',
    'bugfixes' => [
      [ 'summary' => 'Fixed calendarview bug when no month record exists', 'issue' => '' ],
      [ 'summary' => 'Fixed catching PHP mail() error when no SMTP is set up and PHP mail function not enabled', 'issue' => '' ],
      [ 'summary' => 'Fixed SMTP mail bug', 'issue' => '' ],
      [ 'summary' => 'Fixed reloading config values after save', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Added new optional font "Poppins"', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Updated sample database', 'issue' => '' ],
      [ 'summary' => 'Added SMTP Debug option to Framework configuration', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.3.1',
    'date' => '2025-10-24',
    'info' => 'Feature and improvement release',
    'bugfixes' => [
    ],
    'features' => [
      [ 'summary' => 'Split month view mode. Allows to show the last and first half of two consecutive months in one table', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'New language architecture based on controller specific language files', 'issue' => '' ],
      [ 'summary' => 'New color picker Coloris 0.25.0', 'issue' => '' ],
      [ 'summary' => 'Update to Bootstrap 5.3.8', 'issue' => '' ],
      [ 'summary' => 'Update to Font Awesome 7.1.0', 'issue' => '' ],
      [ 'summary' => 'Updated sample character avatars', 'issue' => '' ],
      [ 'summary' => 'Added PHPMailer module to make TeamCal Neo independent of external email services, e.g. PEAR/MAIL', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.2.0',
    'date' => '2025-03-13',
    'info' => '',
    'bugfixes' => [
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Update Securimage 3.6.4 => 3.6.8 (including PHP 8.4 patches)', 'issue' => '' ],
      [ 'summary' => 'Production mode flag in index.php for easier debugging', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.1.5',
    'date' => '2025-01-07',
    'info' => '',
    'bugfixes' => [
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Added parameter to disable LDAP anonymous bind check', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/12' ],
      [ 'summary' => 'Update Chart.js 4.4.3 => 4.4.7', 'issue' => '' ],
      [ 'summary' => 'Update Datatables 2.1.2 => 2.2.0', 'issue' => '' ],
      [ 'summary' => 'Update FontAwesome 6.5.1 => 6.7.2', 'issue' => '' ],
      [ 'summary' => 'Update jQuery 3.6.1 => 3.7.1', 'issue' => '' ],
      [ 'summary' => 'Update jQuery UI 1.13.2 => 1.14.1', 'issue' => '' ],
      [ 'summary' => 'Update Magnific Popup 1.1.0 => 1.2.0', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.1.4',
    'date' => '2024-12-10',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Installation script bugfix', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.1.3',
    'date' => '2024-12-10',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed missing CSRF token for iCal import', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.1.2',
    'date' => '2024-11-29',
    'info' => '',
    'bugfixes' => [
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Allow cookies over HTTP', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.1.1',
    'date' => '2024-11-22',
    'info' => '',
    'bugfixes' => [
    ],
    'features' => [
      [ 'summary' => 'Added switch form control', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Added option to disable 2FA all together', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/10' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.1.0',
    'date' => '2024-11-10',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed horizontal scroll on mobile devices', 'issue' => '' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Added form security with CSRF tokens', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.0.1',
    'date' => '2024-09-xx',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed global font option not working', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/9' ],
    ],
    'features' => [
    ],
    'improvements' => [
      [ 'summary' => 'Updated Google Analytics script', 'issue' => '' ],
    ],
    'removals' => [
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '4.0.0',
    'date' => '2024-09-20',
    'info' => 'This is a new major release of TeamCal Neo. It comes with several interface changes and retires the custom themes that needed too much effort to maintain compared to their benefit.',
    'bugfixes' => [
      [ 'summary' => 'Fixed Bootstrap 5 class bugs', 'issue' => '' ],
      [ 'summary' => 'Fixed missing user in sample SQL', 'issue' => '' ],
      [ 'summary' => 'Fixed reset password on users page', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/5' ],
    ],
    'features' => [
      [ 'summary' => 'Added content narrow and wide mode toggle', 'issue' => '' ],
      [ 'summary' => 'Vertical sidebar menu for wide screens', 'issue' => '' ],
      [ 'summary' => 'Absence patterns', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/6' ],
      [ 'summary' => 'Added LDAP test configuration', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/3' ],
      [ 'summary' => 'Added Bootstrap Dark and Light mode toggle', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/2' ],
      [ 'summary' => 'Added Bootstrap Icons', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Added RobotoMono font for monospaced texts', 'issue' => '' ],
      [ 'summary' => 'New TeamCal Neo icon', 'issue' => '' ],
      [ 'summary' => 'Faster permission check', 'issue' => '' ],
      [ 'summary' => 'Cleaner form button layout', 'issue' => '' ],
      [ 'summary' => 'Reduced footer links to Imprint and Data Privacy Policy', 'issue' => '' ],
      [ 'summary' => 'Added client IP address to log entries', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/4' ],
      [ 'summary' => 'Added autoclose option to alert messages', 'issue' => 'https://github.com/glewe/teamcal-neo/issues/1' ],
      [ 'summary' => 'Database optimizations', 'issue' => '' ],
    ],
    'removals' => [
      [ 'summary' => 'Removed CKEditor (outdated, faulty)', 'issue' => '' ],
      [ 'summary' => 'Removed Banner option (outdated feature)', 'issue' => '' ],
      [ 'summary' => 'Removed Bootswatch user themes (unnecessary maintenance)', 'issue' => '' ],
      [ 'summary' => 'Removed X-editable addon (unused)', 'issue' => '' ],
      [ 'summary' => 'Removed Select2 addon (unused)', 'issue' => '' ],
      [ 'summary' => 'Removed google-code-prettify addon (unused)', 'issue' => '' ],
      [ 'summary' => 'Removed TeamCal Pro import feature (use 3.9.3 first if you still need it)', 'issue' => '' ],
    ],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.9.3',
    'date' => '2024-08-28',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed license server request error', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Group managers can now edit settings, members and managers of their groups', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.9.2',
    'date' => '2024-08-14',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed datatable error on users page', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Adjusted absence icon position on calendar page', 'issue' => '' ],
      [ 'summary' => 'Adjusted Boostrap 5 styles', 'issue' => '' ],
      [ 'summary' => 'Code quality fixes', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.9.1',
    'date' => '2024-08-02',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'HTML 5 no caching fix', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Datatables module on pages with tables', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Update to Bootstrap 5.3.3 (incl. Bootswatch themes)', 'issue' => '' ],
      [ 'summary' => 'Update to Chart.js 4.4.3', 'issue' => '' ],
      [ 'summary' => 'Current language now marked in TeamCal Neo menu', 'issue' => '' ],
      [ 'summary' => 'Disabled PHP error reporting in production build', 'issue' => '' ],
      [ 'summary' => 'Page tabs redesign', 'issue' => '' ],
      [ 'summary' => 'Code quality fixes', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.9.0',
    'date' => '2024-07-31',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed Bootstrap 5.2 CSS class bugs', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Upgraded from legacy Google Analytics to GA4', 'issue' => '' ],
      [ 'summary' => 'SonarQube code analysis and quality fixes', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.8.2',
    'date' => '2024-03-12',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed tooltip positioning', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Allow all printable characters for absence type symbols', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.8.1',
    'date' => '2024-02-29',
    'info' => '',
    'bugfixes' => [],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Users can select to get own calendar notifications only', 'issue' => '' ],
      [ 'summary' => 'Hidden feature to display the calendar only (e.g in iFrames)', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.8.0',
    'date' => '2024-02-23',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed hide group managers bug', 'issue' => '' ],
      [ 'summary' => 'Fixed button style on role edit page', 'issue' => '' ],
      [ 'summary' => 'Fixed typos in the language files', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Added a filter option to absence type icon selection', 'issue' => '' ],
      [ 'summary' => 'Update to Font Awesome 6.5.1', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.7.8',
    'date' => '2023-09-11',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed custom sort accounts bug', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.7.4',
    'date' => '2023-06-29',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed delete absence type bug', 'issue' => '' ],
      [ 'summary' => 'Fixed add user account bug', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.7.3',
    'date' => '2023-06-27',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed login page redirect bug', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.7.2',
    'date' => '2023-06-11',
    'info' => '',
    'bugfixes' => [],
    'features' => [
      [ 'summary' => 'Sort accounts by custom order key', 'issue' => '' ],
    ],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.7.1',
    'date' => '2023-05-23',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed bug in cleanup database feature', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.7.0',
    'date' => '2023-03-25',
    'info' => '',
    'bugfixes' => [],
    'features' => [
      [ 'summary' => '2-factor authentication', 'issue' => '' ],
    ],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.6.0',
    'date' => '2022-11-25',
    'info' => '',
    'bugfixes' => [],
    'features' => [
      [ 'summary' => 'Custom font selection', 'issue' => '' ],
      [ 'summary' => 'Six new themes', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Enhanced logging of calendar events', 'issue' => '' ],
      [ 'summary' => 'Update to Bootstrap 5.2.3', 'issue' => '' ],
      [ 'summary' => 'Update to CKEditor 4.20.0', 'issue' => '' ],
      [ 'summary' => 'Update to CookieConsent2 3.1.1', 'issue' => '' ],
      [ 'summary' => 'Update to Font Awesome 6.2.1', 'issue' => '' ],
      [ 'summary' => 'Update to jQuery 3.6.1', 'issue' => '' ],
      [ 'summary' => 'Update to jQuery UI 1.13.2', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.5.2',
    'date' => '2022-11-05',
    'info' => '',
    'bugfixes' => [],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Show Calendar caching workaround', 'issue' => '' ],
      [ 'summary' => 'New documentation on Gitbook.io (help links updated)', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.5.1',
    'date' => '2022-10-14',
    'info' => '',
    'bugfixes' => [],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Minimized license server connections', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.5.0',
    'date' => '2022-10-12',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Permission save bug fixes', 'issue' => '' ],
    ],
    'features' => [
      [ 'summary' => 'Allowance bulk edit', 'issue' => '' ],
    ],
    'improvements' => [
      [ 'summary' => 'Reduced license checks', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.4.1',
    'date' => '2022-07-28',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Minor bug fixes', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.4.0',
    'date' => '2022-02-01',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed bug on user list page', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Update to Font Awesome 5.15.4', 'issue' => '' ],
      [ 'summary' => 'Update to Bootstrap 4.6.1', 'issue' => '' ],
      [ 'summary' => 'Sample database update', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.3.0',
    'date' => '2022-01-15',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed bug on user profile save', 'issue' => '' ],
      [ 'summary' => 'Fixed bug on user search', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Cookie Consent local load', 'issue' => '' ],
      [ 'summary' => 'PSR12 Code Maintenance', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.8',
    'date' => '2021-08-05',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Public cannot edit calendar when given permission', 'issue' => 'https://georgelewe.atlassian.net/browse/TCN-296' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.7',
    'date' => '2021-02-15',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'User absence counted more than once', 'issue' => 'https://georgelewe.atlassian.net/browse/TCN-294' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.6',
    'date' => '2021-01-29',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Calendar view error', 'issue' => 'https://georgelewe.atlassian.net/browse/TCN-293' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.5',
    'date' => '2021-01-25',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'MySQL single quotes', 'issue' => 'https://georgelewe.atlassian.net/browse/TCN-292' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.4',
    'date' => '2021-01-09',
    'info' => '',
    'bugfixes' => [],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Allow year selection on Remainder page', 'issue' => 'https://georgelewe.atlassian.net/browse/TCN-291' ],
      [ 'summary' => 'Cookie consent update', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.3',
    'date' => '2020-12-11',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed German absence approval mail body', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.2',
    'date' => '2020-07-17',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed calendar save bug if license expiry warning', 'issue' => '' ],
    ],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Updated obsolete sample DB entries', 'issue' => '' ],
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.1',
    'date' => '2020-06-11',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed default icon for new absence types', 'issue' => '' ],
      [ 'summary' => 'Fixed missing allowance attribute in absence suummary', 'issue' => '' ]
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.2.0',
    'date' => '2020-03-03',
    'info' => '',
    'bugfixes' => [],
    'features' => [],
    'improvements' => [
      [ 'summary' => 'Separate presence/absence group thresholds for weekdays and weeekends', 'issue' => '' ]
    ],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.1.0',
    'date' => '2020-02-23',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed styling of option titles', 'issue' => '' ]
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.0.1',
    'date' => '2020-01-06',
    'info' => '',
    'bugfixes' => [
      [ 'summary' => 'Fixed opening menu in responsive mode', 'issue' => '' ]
    ],
    'features' => [],
    'improvements' => [],
    'removals' => [],
  ],
  //---------------------------------------------------------------------------
  [
    'version' => '3.0.0',
    'date' => '2020-01-01',
    'info' => 'This is the third major - and now commercial - release of TeamCal Neo. It requires a subscription (license key) to run.
    Bootstrap and Font Awesome were update to their newest releases. Also, 22 user selectable themes are now included.',
    'bugfixes' => [],
    'features' => [
      [ 'summary' => '22 updated/new themes', 'issue' => '' ],
      [ 'summary' => 'License Management', 'issue' => '' ]
    ],
    'improvements' => [
      [ 'summary' => 'Update to Bootstrap 4.4.1', 'issue' => '' ],
      [ 'summary' => 'Update to Font Awesome 5.12.0', 'issue' => '' ]
    ],
    'removals' => [],
  ],
];
?>
<?php
if (!isset($LANG) || !is_array($LANG)) {
  $LANG = [];
}
$LANG += [
  'about_bugfixes' => 'Bugfixes',
  'about_improvements' => 'Improvements',
  'about_features_new' => 'New features',
  'about_features_retired' => 'Retired features',
];
?>
<!-- Release Info -->
<ul class="timeline">
  <?php foreach ($releases as $release) { ?>
    <li>
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-box bi-lg me-3"></i>Release <?= $release['version'] ?><span class="float-end"><i class="bi bi-calendar bi-lg me-3"></i><?= $release['date'] ?></span></div>
        <div class="card-body">

          <?php if (strlen($release['info'])) { ?>
            <p><?= $release['info'] ?></p>
          <?php } ?>

          <?php if (count($release['bugfixes'])) { ?>
            <h6><?= $LANG['about_bugfixes'] ?></h6>
            <ul>
              <?php foreach ($release['bugfixes'] as $bugfix) { ?>
                <li><?= $bugfix['summary'] ?><?= (strlen($bugfix['issue']) ? ' ( <a href="' . $bugfix['issue'] . '" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i>Issue</a> )' : '') ?></li>
              <?php } ?>
            </ul>
          <?php } ?>

          <?php if (count($release['improvements'])) { ?>
            <h6><?= $LANG['about_improvements'] ?></h6>
            <ul>
              <?php foreach ($release['improvements'] as $improvement) { ?>
                <li><?= $improvement['summary'] ?><?= (strlen($improvement['issue']) ? ' ( <a href="' . $improvement['issue'] . '" target="_blank"><i class="bi-box-arrow-up-right me-1"></i>Issue</a> )' : '') ?></li>
              <?php } ?>
            </ul>
          <?php } ?>

          <?php if (count($release['features'])) { ?>
            <h6><?= $LANG['about_features_new'] ?></h6>
            <ul>
              <?php foreach ($release['features'] as $feature) { ?>
                <li><?= $feature['summary'] ?><?= (strlen($feature['issue']) ? ' ( <a href="' . $feature['issue'] . '" target="_blank"><i class="bi-box-arrow-up-right me-1"></i>Issue</a> )' : '') ?></li>
              <?php } ?>
            </ul>
          <?php } ?>

          <?php if (count($release['removals'])) { ?>
            <h6><?= $LANG['about_features_retired'] ?></h6>
            <ul>
              <?php foreach ($release['removals'] as $removal) { ?>
                <li><?= $removal['summary'] ?><?= (strlen($removal['issue']) ? ' ( <a href="' . $removal['issue'] . '" target="_blank"><i class="bi-box-arrow-up-right me-1"></i>Issue</a> )' : '') ?></li>
              <?php } ?>
            </ul>
          <?php } ?>

        </div>
      </div>
    </li>
  <?php } ?>
</ul>
<!-- End Release Info -->
