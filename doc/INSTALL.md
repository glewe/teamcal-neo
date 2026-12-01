# TeamCal Neo Installation Guide

This guide describes a **new installation** of TeamCal Neo 6.
To update an existing installation, follow the [Upgrade Information](UPGRADEINFO.md) instead.
Do not run the installation script on an existing installation.

## Requirements

- **PHP 8.2** or newer
- **MariaDB 10.4** or newer, or **MySQL 8.0** or newer
- The following PHP extensions. They are bundled with most PHP distributions, but on minimal
  installs (for example Debian's `libapache2-mod-php`) some may need to be installed separately:
  - `pdo` and `pdo_mysql` — database access
  - `mbstring` — multi-byte string handling
  - `curl` (e.g. `apt install php-curl`) — license server communication
  - `json` — license server communication and configuration
  - `ctype` — character checks
- A web server that runs PHP. **Apache** is recommended, with `AllowOverride All` (or at least
  `AuthConfig FileInfo Options`) for the TeamCal Neo directory, so that the included
  `.htaccess` files take effect.

If a required extension is missing, TeamCal Neo shows an error page with installation
instructions on startup instead of an HTTP 500.

No command line access and no Composer are needed. The release contains all required
libraries in the `vendor` folder.

## Installation

1. **Create a new, empty database** for TeamCal Neo, and a database user with full rights on
   it. If you must share a database with other applications, use a table prefix (step 7).
2. **Download** the release from [GitHub Releases](https://github.com/glewe/teamcal-neo/releases).
3. **Unzip all files** into the installation directory on your web server
   (for example `tcneo`).
   **Make sure the `.htaccess` files are uploaded too.** Many FTP clients hide files starting
   with a dot. Besides the one in the root directory, the folders `cache`, `config`, `doc`,
   `resources`, `sql`, `src`, `temp`, `vendor`, `views` and `public/upload` each have one.
4. **Check the write permissions.** PHP must be able to write to:
   - the installation directory itself, during the installation only (the installation
     script creates the `.env` file there; alternatively copy `.env.example` to `.env`
     yourself and make that file writable),
   - the folders `cache`, `temp` and `temp/twig`,
   - the folder `public/upload` and its subfolders (avatars and attachments).

   On most shared hosting (for example IONOS) PHP runs as your FTP user and nothing needs to
   be done. If PHP runs as another user (for example on a NAS or your own server), make these
   folders writable for it (in your FTP client, for example permissions 775 or 777).
   Otherwise the pages show "Unable to create the cache directory".
5. **Open the installation directory in your browser**
   (for example `https://your-domain.com/tcneo/`). You are redirected to the installation
   script `installation.php`.
6. **Accept the license agreement.**
7. **Enter the database connection:** server, port (default 3306) or Unix socket, database
   name, user, password and table prefix (for example `tcneo_`, or empty for none).
8. **Choose the data to load:**
   - **Basic data** — the core data only. Choose this for a productive installation, and
     also when you want to import the data of a 5.3.7 installation afterwards (see
     [Upgrade Information](UPGRADEINFO.md)).
   - **Sample data** — the core data plus sample users, groups and absences to try
     TeamCal Neo out.
9. Click **Install**. The script creates the tables, writes your settings to the `.env`
   file and sets `APP_INSTALLED=1` in it.
10. **Delete `installation.php`** from the installation directory. As long as it exists,
    TeamCal Neo redirects to it instead of starting.
11. **Log in** as `admin` with the password `Qwer!1234`, and **change this password
    immediately** (User menu -> Edit Profile).
12. Open **Administration -> System Settings** and adjust TeamCal Neo to your needs.

## After the installation

### Check the protection of your files

Only `index.php` and the `public` folder are meant to be reached from a browser. The `.env`
file contains your database password. Open `https://your-domain.com/tcneo/.env` in your
browser: you must get **403 Forbidden**, not the file content.

**nginx and other servers** ignore `.htaccess` files. Deny access to everything except
`index.php` and `public/` in the server configuration instead.

### The `.env` file

The `.env` file in the installation directory holds the settings that are not stored in the
database. Keep a copy of it; it is needed for every upgrade. The file `.env.example`
describes all available settings. Optional settings include:

- `APPLICATION_URL` — set this if the URL auto-detection fails, for example behind a reverse
  proxy.
- `APP_SECRET` — the secret used to sign the login cookie (at least 32 random characters).
  If not set, TeamCal Neo generates one and stores it in the database.
- `LDAP_*` — LDAP authentication.
- `OIDC_*` — OpenID Connect authentication (for example Keycloak).

### Running the installation again

The installation script refuses to run when `.env` contains `APP_INSTALLED=1`. To run it
again, upload `installation.php` and set `APP_INSTALLED=0` in `.env` (or remove the line).
**Caution:** this overwrites the tables of the given database and table prefix.

## Older versions

### Version 5.x

1. Create a new database for TeamCal Neo.
2. Download the release files from [GitHub Releases](https://github.com/glewe/teamcal-neo/releases).
3. Unzip the files into the installation directory on your web server.
4. Direct your browser to the installation directory.
5. Follow the installation script instructions on the screen (e.g. providing the credentials for the new database).
6. Click the "Install" button to start the installation.
7. Delete file installation.php from your installation directory.

### Version 4.x and older

As for version 5.x, but in step 3 copy only the content of the `src` folder of the release
into the installation directory.
