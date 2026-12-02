# TeamCal Neo 6.1.0

[![PHP](https://img.shields.io/badge/Language-PHP-8892BF.svg)](https://www.php.net/)
[![JS](https://img.shields.io/badge/Language-JavaScript-f1e05a.svg)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![HTML](https://img.shields.io/badge/Language-HTML5-e34c26.svg)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS](https://img.shields.io/badge/Language-CSS3-563d7c.svg)](https://developer.mozilla.org/en-US/docs/Web/CSS)

[![Framework](https://img.shields.io/badge/Framework-Bootstrap-563d7c.svg)](https://getbootstrap.com/)
[![Database](https://img.shields.io/badge/Database-MySQL-00758f.svg)](https://www.mysql.com/)

[![PHPStAn](https://img.shields.io/badge/phpstan-Level_8-029B02.svg)](https://phpstan.org/)

TeamCal Neo is a day-based online calendar that allows you to easily manage your team's events and absences and displays them in an intuitive interface. You can manage absence types, holidays, regional calendars and much more.

![TeamCal Neo](https://github.com/glewe/teamcal-neo/blob/master/doc/calendar.png)

## New in Version 6.1.0

TeamCal Neo 6.1.0 is a performance and security release. It keeps the layout, options and data model of 6.0, with a few small additions, and loads large calendars many times faster. Upgrading from 6.0.x adds one database index and requires no other data changes.

### Performance

- Calendar views load their data with a small, fixed number of queries per page, independent of the number of users. With 200 users, the month view drops from 2.2 s to 0.13 s and the year view from 188 ms to 21 ms.
- Statistics, absence summary and remainder use aggregate queries. The statistics trends view drops from 4.7 s to 0.13 s.
- The log page loads events page by page from the server instead of rendering all events at once (50,000 events: 2.1 s to 0.06 s).
- Configuration, permissions, users, groups, memberships and user options are cached per request. The license server answer is cached for 24 hours, so admin pages no longer wait for it.
- A new covering index on `absence_days` speeds up the calendar, statistics and remainder queries.
- Compiled templates are kept per version and build, so templates of an older version are never used after an upgrade. Static files are sent with cache headers, and the application CSS and JS links are versioned.

### Security

- Constant-time CSRF token checks on every form.
- Hardened login cookie (locked accounts are rejected, the cookie is bound to the password, `SameSite`) and a new session ID at login.
- `nosniff`, `Referrer-Policy` and `Content-Security-Policy` headers.
- Password reset mails are limited to one per account every 5 minutes and are sent only for the matching e-mail address.
- Scripts are never executed from the upload folder. User text is escaped in form fields and in the day notes of the calendar editor.

### Bugfixes

- Fix the user and event search of the log filter having no effect.
- Fix "All (by group)" showing a flat list when the default group filter is "All".
- Fix "Hide Managers in All-by-Group and Group Display" having no effect for a single group.
- Fix HTTP 500 on the Attachments page when a file in the upload folder has no database record.
- Fix missing styles on the error pages for a missing PHP extension or a missing installation.
- Fix the log statistics loading Chart.js from a fixed version folder.
- Fix the absence and presence statistics for a single group showing an empty bar.
- Fix upgrade instructions deleting the upload folder with avatars and attachments.

### Other changes

- Add a **Print PDF** button to the Year and Month calendar pages.
- Use a light gray sidebar and navbar in the light theme.
- Rename the sidebar menu with the calendar options from "Administration" to "Configuration".
- Update Bootstrap 5.3.9, Bootstrap Icons 1.13.2, Chart.js 4.6.2, Coloris 0.26.0, Font Awesome 7.3.1, jQuery 4.1.0 and all Composer packages.
- Remove unused library files. The distribution shrinks from about 16,000 to about 3,000 files.
- Use the new user manual URL <https://book.lewe.com/teamcalneo/>.

### Upgrading from 6.0.x

You can upgrade from any 6.0.x version. Back up your files and database, replace the files but keep `.env` and `public/upload`, delete `installation.php`, add the `idx_day_user_absence` index, and check the result. See the [Upgrade Information](doc/UPGRADEINFO.md) for the complete procedure. Older versions must first upgrade to 6.0.x.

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
