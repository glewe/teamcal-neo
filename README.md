# TeamCal Neo 6.2.0

[![PHP](https://img.shields.io/badge/Language-PHP-8892BF.svg)](https://www.php.net/)
[![JS](https://img.shields.io/badge/Language-JavaScript-f1e05a.svg)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![HTML](https://img.shields.io/badge/Language-HTML5-e34c26.svg)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS](https://img.shields.io/badge/Language-CSS3-563d7c.svg)](https://developer.mozilla.org/en-US/docs/Web/CSS)

[![Framework](https://img.shields.io/badge/Framework-Bootstrap-563d7c.svg)](https://getbootstrap.com/)
[![Database](https://img.shields.io/badge/Database-MySQL-00758f.svg)](https://www.mysql.com/)

[![PHPStAn](https://img.shields.io/badge/phpstan-Level_8-029B02.svg)](https://phpstan.org/)

TeamCal Neo is a day-based online calendar that allows you to easily manage your team's events and absences and displays them in an intuitive interface. You can manage absence types, holidays, regional calendars and much more.

![TeamCal Neo](https://github.com/glewe/teamcal-neo/blob/master/doc/calendar.png)

## New in Version 6.2.0

TeamCal Neo 6.2.0 is a feature release with a new page layout and a new email design. Your data stays as it is. Upgrading from 6.1.x adds the new color-scheme setting and removes the menu-position setting with a small database update.

### New page layout

- One sidebar and one navbar for all users, replacing the separate top-menu and sidebar layouts.
- Hide the sidebar completely or shrink it to icons; the browser remembers the choice. On phones the sidebar opens as an overlay.
- Notifications bell in the navbar with the number of messages.
- Language menu with flags in the navbar.
- New **Classic** and **Subtle** color schemes with a live preview, a per-user override in the profile and a selector in the navbar.
- Three-column footer with copyright, page links and version.
- Wide screen mode widens the page content only.
- The sidebar and navbar are not printed.

### New email design

- New email layout with a button for the main action, an embedded icon and a plain text version.
- Emails greet recipients by name and in their own language.
- New accounts get a link to set their password, valid for 7 days, instead of the password in the email. Changing the password cancels an unused link.
- Emails from the Message Editor are sent in the email layout with the name of the sender.
- The mail settings are now called **Mail Sender Name** and **Mail Sender Address**.

### Bugfixes

- Fix the calendar view keeping the last stored calendar width in wide mode.
- Fix the hint of the Year calendar on phones showing HTML tags.
- Fix the Message Editor menu entry showing in the sidebar while messages are deactivated.
- Fix the sidebar View menu being missing for users who may only see the statistics.
- Fix wide lists (users, groups, roles, log, absences, holidays, regions, patterns, absence summary) running over their space or being cut off in print.
- Fix the absence approval email showing unfilled placeholders and no icon, and ignoring the language of the manager.
- Fix names and descriptions being inserted into emails without escaping.
- Fix emails in a second language getting the subject of another language.
- Fix links in emails containing a double slash.
- Fix emails from the Message Editor losing their line breaks.
- Fix errors in the English and German email texts.
- Fix emails from the Message Editor being rejected by mail servers because they used the address of the author as sender.

### Improvements

- Show the Privacy Policy footer link only if the data privacy page is enabled.
- Reload the calendar for a new width without adding a browser history entry.
- Update PHPMailer to 7.4.1, which fixes several security advisories.
- List only the days with an absence in the email about a changed user calendar.
- Show the footer copyright name and URL of the System Settings in emails.
- Send no notification to subscribers without an email address.
- Use the formal "Sie" in the German emails.

### Removals

- Remove the menu position setting from the configuration and the user profile.
- Remove the social media icons from the footer and their field from the System Settings (the stored value is kept).

### Upgrading from 6.1.x

You can upgrade from any 6.1.x version. Back up your files and database, replace the files but keep `.env` and `public/upload`, delete `installation.php`, and update the database so the menu-position setting is removed and the color-scheme setting is added. Then check that the footer shows 6.2.0. TeamCal Neo 6.2.0 also runs without the database step (it ignores rows that are left behind and uses the Classic color scheme), but the database structure check reports the missing setting until it is applied. The upgrade script expects the index added in 6.1.0; if it is missing, add it first. Older versions must first upgrade to 6.1.x. See the [Upgrade Information](doc/UPGRADEINFO.md) for the complete procedure.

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
