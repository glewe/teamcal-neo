# TeamCal Neo 6

[![PHP](https://img.shields.io/badge/Language-PHP-8892BF.svg)](https://www.php.net/)
[![JS](https://img.shields.io/badge/Language-JavaScript-f1e05a.svg)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![HTML](https://img.shields.io/badge/Language-HTML5-e34c26.svg)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS](https://img.shields.io/badge/Language-CSS3-563d7c.svg)](https://developer.mozilla.org/en-US/docs/Web/CSS)

[![Framework](https://img.shields.io/badge/Framework-Bootstrap-563d7c.svg)](https://getbootstrap.com/)
[![Database](https://img.shields.io/badge/Database-MySQL-00758f.svg)](https://www.mysql.com/)

[![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=glewe_teamcal-neo&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=glewe_teamcal-neo)
[![Dependency Status](https://img.shields.io/librariesio/github/glewe/teamcal-neo)](https://libraries.io/github/glewe/teamcal-neo)
[![PHPStAn](https://img.shields.io/badge/phpstan-Level_6-029B02.svg)](https://phpstan.org/)

TeamCal Neo is a day-based online calendar that allows to easily manage your team's events and absences and displays them in an intuitive interface. You can manage absence types, holidays, regional calendars and much more.

![TeamCal Neo](https://github.com/glewe/teamcal-neo/blob/master/doc/calendar.png)

## New in Version 6

TeamCal Neo 6.0.0 is a new major release. The database has been completely restructured to make it faster, more reliable and more secure:

- InnoDB tables with foreign keys, so the database itself keeps the data consistent
- Numeric user IDs instead of usernames as references between tables
- One row per absence day instead of one row per user and month
- One row per regional holiday instead of one row per region and month
- Much faster calendar loading

> **Upgrading from 5.x:** 6.0.0 is not compatible with a 5.x database. You must be on 5.3.7 first.
> Your data is carried over by the new **Import from 5.3.7** function in Database Administration
> (no command line needed) or, alternatively, by a migration script on the command line.
> See the [Update Guide](https://github.com/glewe/teamcal-neo/blob/master/doc/UPGRADEINFO.md) for details.

### Bugfixes

- Fixed error on saving a regional calendar (6.0.2)
- Fixed the browser Back button asking to resubmit the form after saving in the calendar editor (6.0.2)
- Fixed jQuery 4.0.0 `now()` bug (6.0.1)

### Features

- Added import of a 5.3.7 installation (data, avatars, attachments and settings) from within Database Administration
- Added command line migration script for an in-place upgrade from 5.3.7

### Improvements

- Refactored the database to a modern, secure and performing structure
- Improved performance of calendar loading
- Protected non-public files and folders (e.g. `.env`) from web access on Apache via `.htaccess` (6.0.2)
- Calendar view filters are kept for anonymous visitors during the browser session (6.0.2)
- Enhanced LDAP configuration documentation and connection handling, added return code 97 for failed anonymous bind
- Enhanced security by validating action names in the legacy dispatcher
- Updated dependencies

### Removals

- Removed obsolete Chart.js 4.4.7 folder
- Removed Syntaxhighlighter addon (not used anymore)

## Resources

[TeamCal Neo Demo](https://tcneo.lewe.com/)

[TeamCal Neo Product Page](https://teamcalneo.lewe.com/)

[TeamCal Neo User Manual](https://lewe.gitbook.io/teamcal-neo/)

## Support

[Lewe Service Desk](https://georgelewe.atlassian.net/servicedesk/customer/portal/5) (e.g. License requests, support requests)

[GitHub Issues](https://github.com/glewe/teamcal-neo/issues) (e.g. Bug reports, feature and improvement requests)

## Releases

[TeamCal Neo Releases](https://github.com/glewe/teamcal-neo/releases)

## Requirements

- PHP 8.2 or later
- MariaDB 10.4 or later, or MySQL 8.0 or later
- PHP extensions: `curl`, `pdo`, `pdo_mysql`, `mbstring`, `json`

See the [Installation Guide](https://github.com/glewe/teamcal-neo/blob/master/doc/INSTALL.md) for details.

## Installation and Update Guide

[TeamCal Neo Installation Guide](https://github.com/glewe/teamcal-neo/blob/master/doc/INSTALL.md)  

[TeamCal Neo Update Guide](https://github.com/glewe/teamcal-neo/blob/master/doc/UPGRADEINFO.md)  
  
<br/>

I hope you enjoy TeamCal Neo!  
George Lewe
