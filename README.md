# TeamCal Neo 6.3.0

[![PHP](https://img.shields.io/badge/Language-PHP-8892BF.svg)](https://www.php.net/)
[![JS](https://img.shields.io/badge/Language-JavaScript-f1e05a.svg)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![HTML](https://img.shields.io/badge/Language-HTML5-e34c26.svg)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS](https://img.shields.io/badge/Language-CSS3-563d7c.svg)](https://developer.mozilla.org/en-US/docs/Web/CSS)

[![Framework](https://img.shields.io/badge/Framework-Bootstrap-563d7c.svg)](https://getbootstrap.com/)
[![Database](https://img.shields.io/badge/Database-MySQL-00758f.svg)](https://www.mysql.com/)

[![PHPStAn](https://img.shields.io/badge/phpstan-Level_8-029B02.svg)](https://phpstan.org/)

TeamCal Neo is a day-based online calendar that allows you to easily manage your team's events and absences and displays them in an intuitive interface. You can manage absence types, holidays, regional calendars and much more.

![TeamCal Neo calendar in light mode with the Subtle color scheme](doc/calendar.png)
![TeamCal Neo home dashboard in dark mode](doc/dashboard.png)

## New in Version 6.3.0

TeamCal Neo 6.3.0 is a feature release with an approval workflow for absences and separate permissions for the administration areas. Upgrading from 6.2.x comes with a small database update. Existing calendar data is not changed.

### Absence requests and approvals

- For absence types with **Approval required**, the calendar editor files a request per date range instead of writing the days. The days enter the calendar when a manager approves.
- Any manager of the groups of a user may decide a request; the first decision wins. Users without a manager are decided by the administrators. A manager without a co-manager approves their own requests.
- New **Requests** page with the tabs Pending, History and My requests, filters by group, user, type, status and period, approve and decline with reasons (mandatory when declining), and bulk actions.
- Cancelling an approved absence of an approval type is a cancellation request. A requester can withdraw an open request or withdraw it and file it again.
- Open requests show hatched in the calendar and the calendar editor and count as pending in the allowance (Remainder, profile, absence summary) and in the coverage checks.
- New absence type option **Pending requests count toward coverage**, and coverage warnings per request on the Pending tab. Warnings never block a decision.
- Sidebar badge with the number of open requests and a pending approvals tile on the home dashboard.
- Emails for filed, approved and declined requests in English, German, Spanish and French, plus log entries (log type Absence) for requested, approved, declined and cancelled requests.
- New permissions `requestsview`, `requestsmanage` and `requestsall`.

### Administration permissions

- The Administration permission is split into **Configuration**, **Users**, **Database**, **Log**, **Permissions**, **PHP Info** and **Allowances**. **Administration (All)** remains as the umbrella.
- On upgrade every existing admin grant is copied to the seven new permissions, so no role loses access.
- Grant least-privilege administration, for example user management without database maintenance, the log or permission editing.

### Bugfixes

- Fix deleting an absence type failing with a database error while requests use it.
- Fix the approval check of the calendar editor stopping after the first day that reached a threshold, so later days were written without approval.
- Fix changes to absence types not being written to the log; the log type Absence now has its own settings on the Log page.
- Fix the user list of the calendar editor missing the members of managed groups for users who may edit only those.

### Improvements

- Entries that managers make directly in a calendar of an approval type leave an approved request marked "entered directly" for the history.
- Requests are deleted with their user and with "delete data before / all" of the database maintenance.
- Ask for confirmation when an absence type is created or saved without any group.

### Removals

- The "not approved" daynote and the email to managers that asked them to edit the calendar of the user. Entries made before the upgrade are not converted and keep their daynote.

### Upgrading from 6.2.x

You can upgrade from any 6.2.x version. Back up your files and database, replace the files but keep `.env` and `public/upload`, delete `installation.php`, and run the database update: `sql/update_6.2.x_to_6.3.0.sql` via phpMyAdmin, or `php sql/migrate_6.2.x_to_6.3.0.php --confirm-backup` on the command line (`--dry-run` shows what will be done first). The update adds the `absence_requests` table, the `pending_coverage` column and the new permissions; existing absences are not changed. Then check that the footer shows 6.3.0 and review the new permissions under **Administration → Permissions**. Older versions must first upgrade to 6.2.0. See the [Upgrade Information](doc/UPGRADEINFO.md) for the complete procedure.

## Requirements

- PHP 8.2 or newer
- MariaDB 10.4 or newer, or MySQL 8.0 or newer
- PHP extensions: `ctype`, `curl`, `json`, `mbstring`, `pdo`, `pdo_mysql`
- A web server that runs PHP. Apache is recommended, with `AllowOverride All` (or at least `AuthConfig FileInfo Options`) so that the included `.htaccess` files take effect.

The release contains all required PHP libraries in the `vendor` folder. No command line access and no Composer are needed.

See the [Installation Guide](doc/INSTALL.md) for details.

## Installation

1. Create a new, empty database and a database user with full rights on it.
2. Download the release and unzip all files into the installation directory. Make sure the `.htaccess` files are uploaded too.
3. Make `cache`, `temp`, `temp/twig` and `public/upload` writable for PHP.
4. Open the installation directory in your browser and follow the installation script. Choose **Basic data** for a productive installation or **Sample data** to try TeamCal Neo out.
5. Delete `installation.php` from the installation directory.
6. Log in as `admin` with the password `Qwer!1234` and change this password immediately.
7. Open **Administration → System Settings** and adjust TeamCal Neo to your needs.

Do not run the installation script on an existing installation. Use the [Upgrade Information](doc/UPGRADEINFO.md) instead.

After the installation, open `https://your-domain.com/tcneo/.env` in your browser: you must get **403 Forbidden**, not the file content. nginx and other servers ignore `.htaccess` files; deny access to everything except `index.php` and `public/` in the server configuration instead.

## Resources

[TeamCal Neo Demo](https://tcneo.lewe.com/)

[TeamCal Neo Product Page](https://teamcalneo.lewe.com/)

[TeamCal Neo User Manual](https://book.lewe.com/teamcalneo/)

## Support

[Lewe Service Desk](https://georgelewe.atlassian.net/servicedesk/customer/portal/5) (e.g. license requests, support requests)

[GitHub Issues](https://github.com/glewe/teamcal-neo/issues) (e.g. bug reports, feature and improvement requests)

## Releases

[TeamCal Neo Releases](https://github.com/glewe/teamcal-neo/releases)

## License

TeamCal Neo is released under the GNU General Public License v3.0 or later. See [LICENSE](LICENSE) for details.

<br/>

I hope you enjoy TeamCal Neo!  
George Lewe
