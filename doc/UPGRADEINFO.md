# TeamCal Neo Upgrade Information

## [6.3.0] -> [6.3.1]

> **Security improvement.** This version protects your attachments. Until now, anyone who
> knew the name of an uploaded file could open it without logging in, and a user with the
> upload permission could replace another user's file by uploading one with the same name.
> Updating is recommended for every installation.

**Requirements:** unchanged (PHP 8.2 or newer, MariaDB 10.4+ or MySQL 8.0+). For Apache,
see "Server configuration" below. You can upgrade from 6.3.0. Older versions: upgrade to
6.3.0 first.

> **No database changes** — no SQL upgrade script needs to be run.

### Replace the files

1. Back up your files and your database.
2. Delete all files and folders from your TeamCal Neo installation directory, **except** the
   `.env` file and the folder `public/upload`.
3. Download the new release and unzip all files into the same directory. If your FTP client
   asks whether to overwrite files in `public/upload`, choose **skip**.
4. **Make sure the new file `public/upload/files/.htaccess` is uploaded.** It is in the
   folder you kept, and many FTP clients hide files starting with a dot. Without it your
   attachments are **not** protected.
5. Delete `installation.php` from the root directory.
6. If PHP runs as another user than your FTP user, make the folders `cache`, `temp` and
   `temp/twig` writable for it again.

### Server configuration

- **Apache:** the new rule needs `AllowOverride All` (or at least
  `AuthConfig FileInfo Options`) for the TeamCal Neo directory, and `mod_rewrite`. Without
  `mod_rewrite`, direct links to files in `public/upload/files` are refused (403), so images
  embedded with such a link no longer show.
- **nginx** ignores `.htaccess` files. Add this to the `server` block, then reload nginx.
  Without it, your attachments are **not** protected:

  ```nginx
  rewrite "(?i)^(.*)/public/upload/files/(.+)$" $1/index.php?action=download&file=$2? last;
  ```

- **Other servers:** send every request for `/public/upload/files/<name>` to
  `/index.php?action=download&file=<name>`.

### Check

7. Log in as administrator and check that the footer shows version 6.3.1.
8. On the **Attachments** page, upload a test file and share it with one user. Copy the
   address `https://your-domain.com/tcneo/public/upload/files/<name of your file>` and open
   it in a private browser window, where you are not logged in. You should get "404 Not
   Found", not the file. Delete the test file afterwards.
9. Open your home page without being logged in and check that its images still show.

### What changes for your users

- **Attachments** can only be opened by the users they are shared with and by the
  administrator, who must be logged in. This also applies to old direct links.
- **Files used in the welcome text** (images and links) stay **public**, whatever their
  share list says, because everyone sees the home page.
- **Images in messages** that were uploaded on the Attachments page are only visible to the
  users they are shared with.
- **Files you copied into `public/upload/files` by hand** have no share list and stay
  **public**. Do not put confidential documents
  there this way, upload them on the Attachments page instead.
- **File types:** from that folder only the allowed upload types and `jpeg` and `webp` are
  delivered. Other files, for example `svg` images copied in by hand, no longer load.
- **Uploading a file whose name is already used** by someone else's file is refused. Rename
  the file and upload it again. Only the administrator can replace such a file.
- **Share list:** only the uploader of a file and the administrator can change it. The
  buttons *Update* and *Clear*, which ended in an error, work again.

## [6.2.x] -> [6.3.0]

6.3.0 brings the absence request and approval workflow and a more fine-grained permission
management.

Absence types that have **Approval required** switched on, no longer write the days into
the calendar when a user enters them. The user files a request instead, and the days
appear when a manager approves it.

A database update script adds the table for the requests, one option for the absence types,
three request permissions and seven administration permissions. The `admin` permission
stays as an umbrella, and every existing `admin` grant is copied to the new permissions
so no role loses access.

**Requirements:** unchanged (PHP 8.2 or newer, MariaDB 10.4+ or MySQL 8.0+). You can upgrade
from any 6.2.x version. Older versions: upgrade to 6.2.0 first.

### Before you start

1. **Back up your files and your database.** In phpMyAdmin: select your database, click
   **Export**, choose **Custom** and save the `.sql` file. Download the whole TeamCal Neo
   folder with your FTP client.
2. Optional: switch on *Under Maintenance* (Administration -> System Settings) while you
   upgrade.
3. Check which absence types have *Approval required* (Administration -> Absence Types).
   They change their behaviour with this release, see "What changes" below.

### Replace the files

4. Delete all files and folders from your TeamCal Neo installation directory, **except** the
   `.env` file and the folder `public/upload`.
5. Download the new release and unzip all files into the same directory. Make sure the
   `.htaccess` files are uploaded too. If your FTP client asks whether to overwrite files in
   `public/upload`, choose **skip**.
6. Delete `installation.php` from the root directory.
7. If PHP runs as another user than your FTP user, make the folders `cache`, `temp` and
   `temp/twig` writable for it again.

### Update the database

8. Use **one** of these ways:
   - **phpMyAdmin (most hosting packages):** run the statements in
     `sql/update_6.2.x_to_6.3.0.sql`. Replace the table prefix `tcneo_` first if your
     `DB_PREFIX` in `.env` is different.
   - **Command line (SSH):** in the TeamCal Neo folder run
     `php sql/migrate_6.2.x_to_6.3.0.php --dry-run` to see what will be done, then
     `php sql/migrate_6.2.x_to_6.3.0.php --confirm-backup`. The script lists the absence types
     that use approval, adds the new permissions and can be run again safely.

   The update creates the table `absence_requests`, adds the column `pending_coverage` to the
   absence types and adds the permissions `requestsview`, `requestsmanage`, `requestsall`,
   `adminconfig`, `adminusers`, `admindatabase`, `adminlog`, `adminpermissions`, `admininfo`
   and `adminallowances`. Existing data is not changed.

### Check

9. Log in as administrator and check that the footer shows version 6.3.0. Open the new
   **Requests** page in the sidebar.
10. If any page looks broken or shows old content, open **Administration -> System
    Settings**, tab **System**, click **Clear Cache** and reload the page in your browser.
11. Check **Administration -> Permissions**: *Absence Requests (View Own)* is on for all roles except
    Public, *Absence Requests (Decide Managed Groups)* for the Administrator and for roles that may edit the
    calendars of their groups, *Absence Requests (Decide All)* for the Administrator only. Adjust it to your
    organization.
12. In the same **Administration** group, the seven specific administration permissions were
    added. For every role that had *Administration (All)* on, they are on as well. Turn the
    umbrella off and grant only the areas a role needs if you want least-privilege
    administration.
13. Switch *Under Maintenance* off again, if you switched it on.

### What changes for your users

- **Absence types with Approval required:** users who are not managers of the person file a
  request (one per range of consecutive days of one type, per month). The calendar does not
  change until the request is approved. Open requests show hatched in the calendar and are
  counted as pending in the allowance and, unless the absence type opts out, in the
  coverage checks.
- **Who decides:** any manager of one of the groups of the user, the first decision wins. A
  user without a manager is decided by the administrators. A manager without a co-manager
  approves their own requests at once.
- **Managers and administrators** who edit the calendar of a user in their scope keep
  writing directly; an approved request marked "entered directly" is kept for the history.
- **Requests page:** tabs Pending, History and My requests. A reason is required to decline
  a request. Requesters see the reason and can withdraw an open request, or withdraw it and
  enter it again.
- **Emails:** managers get an email for every request filed for them, requesters get one for
  every decision. If emails are switched off in the System Settings, nobody is mailed, but
  all events are written to the log.
- **Administration permissions:** *Administration (All)* is split into *Configuration*,
  *Users*, *Database*, *Log*, *Permissions*, *PHP Info* and *Allowances*. Existing `admin`
  grants are copied to all seven, so no role loses access. The umbrella stays and still
  grants every area; turn it off to grant only the parts a role needs.
- **Old entries are not converted.** Absences that were entered before the upgrade and carry
  the "not approved" daynote stay as they are. The daynote and the email that asked the
  manager to edit the calendar are gone.
- **Imports and BulkEdit** are not changed and write no requests.
- Requests are deleted together with their user. Restoring an archived user brings back the
  calendar days but not the requests.

## [6.1.x] -> [6.2.0]

6.2.0 brings a new page layout: one sidebar and one navbar for everyone. Your data stays
as it is. The menu position setting is gone and there is a new color scheme setting; an
upgrade script updates the database accordingly.

**Requirements:** unchanged from 6.1 (PHP 8.2 or newer, MariaDB 10.4+ or MySQL 8.0+).
You can upgrade from any 6.1.x version. Older versions: upgrade to 6.1.0 first.

### Before you start

1. **Back up your files and your database.** In phpMyAdmin: select your database, click
   **Export**, choose **Custom** and save the `.sql` file. Download the whole TeamCal Neo
   folder with your FTP client.
2. Optional: switch on *Under Maintenance* (Administration -> System Settings) so that
   nobody works in the calendar while you upgrade.

### Replace the files

3. Delete all files and folders from your TeamCal Neo installation directory, **except**:
   - the `.env` file (your database connection and secrets), and
   - the folder `public/upload` (your users' avatars and attachments).

   If your FTP client cannot delete some files in `temp` or `cache` (on some servers PHP
   owns them), leave them; step 9 takes care of it.
4. Download the new release and unzip all files into the same directory.
   **Make sure the `.htaccess` files are uploaded too.** Many FTP clients hide files
   starting with a dot.
   If your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
5. Delete `installation.php` from the root directory.
6. If PHP runs as another user than your FTP user (for example on a NAS or your own
   server), make the folders `cache`, `temp` and `temp/twig` writable for it again, as
   after the installation. Otherwise the pages show "Unable to create the cache directory".

### Update the database

7. Remove the stored values of the menu position setting and add the color scheme
   setting. TeamCal Neo 6.2.0 also runs without this step (it ignores rows that are left
   behind and uses the *Classic* color scheme), but the database structure check reports
   the missing setting until it is added. Use **one** of these ways:
   - **phpMyAdmin (most hosting packages):** run the four statements in
     `sql/update_6.1.x_to_6.2.0.sql`. Replace the table prefix `tcneo_` first if your
     `DB_PREFIX` in `.env` is different.
   - **Command line (SSH):** in the TeamCal Neo folder run
     `php sql/migrate_6.1.x_to_6.2.0.php --dry-run` to see what will be done, then
     `php sql/migrate_6.1.x_to_6.2.0.php --confirm-backup`. The script can be run again
     safely.

     The script expects the database index added in 6.1.0. That index was optional for
     running 6.1. If the script reports that it is missing, add it first, with
     `php sql/migrate_6.0.x_to_6.1.0.php --confirm-backup` or on
     **Administration -> Database Maintenance**, tab **Repair** (see step 7 of the 6.1.0
     instructions below), and run the 6.2.0 script again.

### Check

8. Open TeamCal Neo, log in as administrator and check that the footer shows version
   6.2.0. Open the calendar and a few pages from the sidebar.
9. If any page looks broken or shows old content, open
   **Administration -> System Settings**, tab **System**, and click **Clear Cache**, and
   reload the page in your browser.
10. Switch *Under Maintenance* off again, if you switched it on.

### What changes for your users

- **One layout:** a sidebar with the sections View, Edit and Administration, and a navbar
  with Help, Language, Theme, Screen width, Notifications and the user menu. The menu
  position setting is gone from the System Settings and from the user profile.
- **Sidebar:** it can be hidden completely (button in the navbar) or shrunk to icons
  (button at its bottom). The browser remembers the choice. On phones it opens as an
  overlay.
- **Notifications:** a bell in the navbar shows how many messages you have.
- **Language:** logged-in users switch the language in the navbar.
- **Screen width:** *Wide Mode* widens the page content only.
- **Footer:** copyright, About, Privacy Policy and Imprint, and the version. The Privacy
  Policy link appears only if the data privacy page is enabled. The social media icons are
  no longer shown, and their field is gone from the System Settings; the stored value is
  kept.
- **Printing:** the sidebar and navbar are not printed.
- **Emails:** all emails have a new, dark design and greet the recipient by name. The
  email about a new account contains a link to set the password (valid for 7 days)
  instead of the password. Links sent before the upgrade keep working. Subscribers
  without an email address get no notifications.
- **Mail settings:** "Mail Reply-To" is now called "Mail Sender Address", because all
  emails are sent from it. This includes emails from the Message Editor, which used the
  address of the author before; replies to them still go to the author.

### If you customized the emails

The upgrade overwrites the files in `resources/templates` and the language files. Do not
copy old templates back: they do not fit the new layout. Make your changes again in the
new files:

- The layout is `resources/templates/email_html.html`. The icon is attached to the email
  and shown with `cid:%icon_cid%`. The copyright bar between `%copyright_start%` and
  `%copyright_end%` shows the name and URL of the footer tab in System Settings.
- The texts are in `resources/templates/<language>/`. `%name%` is the name of the
  recipient. In a body file, `%box_start%` and `%box_end%` enclose a highlighted box, and
  `%button%` marks the place of the button. `intro.html` and `footer.html` are placed
  inside a paragraph, so they must not contain `<p>`.
- Subjects, headings and button labels are the `email_...` texts in
  `resources/languages/<language>/core.php`.
- `body_user_account_activated.html` and `body_month_created.html` are gone; nothing used
  them.

Links in emails use the address under which TeamCal Neo is opened. We recommend to set it
in `.env`, for example `APPLICATION_URL=https://your-domain.com/tcneo/`.

### Going back to 6.1

Put back the files you downloaded in step 1. If you ran the cleanup, also import the
`.sql` file of step 1, because 6.1 expects the removed setting (data entered after the
upgrade is then lost).

## [6.0.x] -> [6.1.0]

6.1.0 keeps the look, the features and the data of 6.0. Under the hood the pages load
their data with far fewer database queries, so large calendars open many times faster.
The database gets one new index; there are no other database changes.

**Requirements:** unchanged from 6.0 (PHP 8.2 or newer, MariaDB 10.4+ or MySQL 8.0+).
You can upgrade from any 6.0.x version. Older versions: upgrade to 6.0.x first.

### Before you start

1. **Back up your files and your database.** In phpMyAdmin: select your database, click
   **Export**, choose **Custom** and save the `.sql` file. Download the whole TeamCal Neo
   folder with your FTP client. This backup is also your way back (see below).
2. Optional: switch on *Under maintenance* (Administration -> System Settings) so that
   nobody works in the calendar while you upgrade.

### Replace the files

3. Delete all files and folders from your TeamCal Neo installation directory, **except**:
   - the `.env` file (your database connection and secrets), and
   - the folder `public/upload` (your users' avatars and attachments).

   This also removes the folders `temp` and `cache`. They hold the compiled page templates
   and cached data of 6.0, which must not be used by 6.1. If your FTP client cannot delete
   some files in them (on some servers PHP owns them), leave them; step 9 takes care of it.
4. Download the new release and unzip all files into the same directory.
   **Make sure the `.htaccess` files are uploaded too.** Many FTP clients hide files
   starting with a dot.
   If your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
   Your own files stay as they are. The release only adds a new `public/upload/.htaccess`,
   which stops the server from running scripts in the upload folder.
5. Delete `installation.php` from the root directory.
6. TeamCal Neo writes to the folders `cache`, `temp` and `temp/twig`. On most shared
   hosting (for example IONOS) PHP runs as your FTP user, and nothing needs to be done.
   If PHP runs as another user (for example on a NAS or your own server), make these three
   folders writable for it again, as after the installation (in your FTP client, for
   example permissions 775 or 777). Otherwise the pages show
   "Unable to create the cache directory".

### Update the database

7. Add the new index. Use **one** of these ways:
   - **No command line (most hosting packages):** log in as administrator, open
     **Administration -> Database Maintenance**, tab **Repair**, tick
     **Database Structure** and click **Repair**. The check reports the missing index
     `idx_day_user_absence` in the table `absence_days`. Click **Fix** to add it.
   - **Command line (SSH):** in the TeamCal Neo folder run
     `php sql/migrate_6.0.x_to_6.1.0.php --dry-run` to see what will be done, then
     `php sql/migrate_6.0.x_to_6.1.0.php --confirm-backup`. The script checks that the
     database is a 6.0 database, and it can be run again safely.
   - **phpMyAdmin:** run the two statements in `sql/update_6.0.x_to_6.1.0.sql`. Replace the
     table prefix `tcneo_` first if your `DB_PREFIX` in `.env` is different.

   TeamCal Neo also works without the index, only slower on large calendars.

### Check

8. Open TeamCal Neo, log in as administrator and check that **About** shows version 6.1.0.
   Open the calendar, the year view, the statistics and the log.
9. If any page looks broken or shows old content, open
   **Administration -> System Settings**, tab **System**, and click **Clear Cache**.
   (6.1 keeps its compiled templates in a folder of its own, `temp/twig/6.1.0-<build>`,
   so templates left over from 6.0 are not used even if they could not be deleted.
   You may delete the other folders in `temp/twig` at any time.)
10. Switch *Under maintenance* off again, if you switched it on.

### What changes for your users

- Nothing visible. Pages show the same content and look as in 6.0, only faster.
- **Log page:** the events are now loaded page by page from the server. The `#` column
  numbers the events in the current sort order, and the table search finds the search term
  as one phrase (in date, type, user, IP address and event text).

### Going back to 6.0

Restore the backup from step 1: put back the files you downloaded, and import the `.sql`
file in phpMyAdmin (this replaces the tables, including the new index). The new index
alone does not stop 6.0 from working, so a 6.0 file set also runs on the upgraded
database. Data entered in 6.1 after the upgrade is kept that way, but is lost when you
import the backup.

## [6.0.1] -> [6.0.2]

> **Security improvement.** This version adds `.htaccess` files that stop Apache from
> serving files outside `public/`, most importantly the `.env` file with your database
> password. Updating is recommended for every installation on Apache.

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
   **Make sure the `.htaccess` files are uploaded too.** Many FTP clients hide files
   starting with a dot. Besides the one in the root directory, the folders `cache`,
   `config`, `doc`, `resources`, `sql`, `src`, `temp`, `vendor` and `views` each have one.
5. Delete `installation.php` from the root directory.
6. Check that the protection works: open `https://your-domain.com/tcneo/.env` in your
   browser. You should get "403 Forbidden", not the file content.

> **Apache:** the rules need `AllowOverride All` (or at least `AuthConfig FileInfo Options`)
> for the TeamCal Neo directory. **nginx and other servers** ignore `.htaccess` files; deny
> access to everything except `index.php` and `public/` in the server configuration instead.

> **No database changes** — no SQL upgrade script needs to be run.

## [6.0.0] -> [6.0.1]

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. Delete `installation.php` from the root directory.

> **No database changes** — no SQL upgrade script needs to be run.

## [5.3.7] -> [6.0.0]

> **!! Major release with breaking changes. !!**
>
> The database was restructured (InnoDB with
> foreign keys, numeric user ids, one row per absence day instead of one row per month).
> 6.0.0 is **not compatible with a 5.x database**, and the database cannot be upgraded with
> an SQL script in phpMyAdmin. Your data is carried over by an import instead.
> You must be on **5.3.7** first. Older installations: upgrade to 5.3.7, then to 6.0.0.

**Requirements:** MariaDB 10.4 or newer, or MySQL 8.0 or newer, for the new database.
No command line access is needed.

### Upgrade by import (recommended)

#### Basic steps

1. Install a fresh 6.0.0 instance with Basic data next to your existing 5.3.7 one
2. Login as admin in 6.0.0 and go to Database Administration, tab "Import from 5.3.7"
3. Enter the information from 5.3.7 and start the import
4. That's it. Check functionality

#### Detailed steps

You install 6.0.0 **next to** your old installation, in its own folder and with its own
database, and then import the data of the old installation from within the new one.
Your old installation and its database are only read, never changed, so you can go back
to it at any time.

1. **Backup your current files and database.** The import does not change them, but a
   backup is always good practice. In phpMyAdmin: select your database, click **Export**,
   choose **Custom** and save the `.sql` file.
2. Download the new release and unzip all files into a **new folder** on your server,
   next to the old one (for example `tcneo6` next to `tcneo5`).
3. Create a **new, empty database** for it (or use another table prefix in the same database).
4. Open the new folder in your browser. The installation script starts. Enter the
   connection settings of the **new** database and choose **Basic data**.
5. Log in to the new installation as `admin` and open **Administration -> Database**.
6. Open the **Import from 5.3.7** tab:
   - Enter the folder of your old installation, either the full path or relative to the
     new installation (for example `../tcneo5`). The database connection is read from the
     old `.env` file. If the old installation has no `.env` file, open *Database connection
     of the old installation* and fill in the old database settings.
   - Click **Check old installation**. It reports whether the old database can be imported
     and shows what it contains. If it finds a problem, it tells you how to fix it in the
     old installation; then check again.
   - Type `IMPORT` and click **Start import**. Keep the page open until it is finished.
     Large calendars can take a few minutes.
7. When it is finished, check your calendar, users, groups and reports. The report shows
   how many rows were carried over and lists anything that could not be, because it
   referenced data that no longer exists.
8. Delete `installation.php` from the root directory of the new installation.
9. Copy the settings that live in the `.env` file (LDAP, OIDC, `APP_SECRET`,
   `APPLICATION_URL`) from the old `.env` file, if you use them. They are not part of the
   database. Point your users to the new address, or swap the folders.
10. When you are satisfied, you can remove the old installation and its database.

**What the import carries over**

- All data: users, groups, absences, calendar, patterns, permissions, announcements,
  the log and the archive.
- **Avatars and attachments**, copied from `public/upload/avatars` and
  `public/upload/files` of the old folder. Files that already exist in the new
  installation are not overwritten, and script files (for example `.php`) are not copied.
  If the server does not allow the new installation to read the old folder, leave the
  folder field empty, import the database only, and copy the contents of those two folders
  yourself (for example with FTP).
- **Settings** (Framework Configuration, Calendar Options and so on) wherever they still
  exist in 6.0.0. Settings that no longer exist are listed in the report. Two settings
  belong to the installation itself and are not carried over: *Application URL* and
  *Under maintenance*.

The administrator password of the new installation becomes the one from your old
installation. Other passwords and all user options are carried over as they are.

If the import fails, the new installation is set back to its fresh state automatically and
you can start again. You can also cancel an interrupted import on the same tab.

The new installation has to be fresh (installed with **Basic data**, nothing added yet).
Otherwise use the **Reset database** tab with the basic data set first.

### Upgrade in place via command line (alternative)

If you have command line access (`php` on the server, for example via SSH), you can also
migrate the old database in place. This keeps the old tables as `<prefix>v537_*` until you
remove them.

1. **Backup your current files and database!** Do not skip this. The script keeps your
   old tables, but a full backup is the only complete safety net.
2. Make sure nobody is using TeamCal Neo while you upgrade.
3. Keep a copy of your `.env` file.
4. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
5. Download the new release and unzip all files into the same directory.
6. From the installation directory, check whether your database can be migrated. This changes nothing:
   ```
   php sql/migrate_5.3.7_to_6.0.0.php --dry-run
   ```
   If it reports problems, fix them as described and run it again.
7. Migrate the database:
   ```
   php sql/migrate_5.3.7_to_6.0.0.php --confirm-backup
   ```
   The flag confirms that you made the backup from step 1. The script renames your old tables
   to `<prefix>v537_*`, creates the new ones and copies your data across. If anything goes
   wrong it undoes its changes and leaves your database as it was.
   It ends with a table of row counts and a list of any rows that could not be carried over
   because they referenced data that no longer exists.
8. Log in and check your calendar, users, groups and reports.
9. When you are satisfied, remove the old tables:
   ```
   php sql/migrate_5.3.7_to_6.0.0.php --drop-backup --confirm-drop
   ```
10. Delete `installation.php` from the root directory.

**What changed for you**

- **Direct database access.** Anything that reads the database directly (reports, exports,
  other tools) must be updated. The main changes: `tcneo_templates` is now `tcneo_absence_days`
  (one row per user and day), `tcneo_months` is now `tcneo_calendar_days` (one row per region
  and holiday override), `tcneo_patterns.abs1..abs7` moved to `tcneo_pattern_days`, and tables
  that referenced users by `username` now use `user_id` (see `tcneo_users.id`).
- **Group calendar edit** no longer pre-fills the form with the last applied pattern.
- **"Business Day" overrides** on calendar days are now the default state and are no longer stored.
- The system account (`admin`) and the built-in holiday types are now flagged in the database
  (`is_system`) instead of being recognised by name or id.

## [5.3.6] -> [5.3.7]

> **Security release.** This version fixes an authentication bypass and restores
> brute force protection on the login form. Updating is strongly recommended for
> every installation.

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. Run the database upgrade script using phpMyAdmin or any other database management tool:
   ```
   sql/update_5.3.6_to_5.3.7.sql
   ```
   This adds the `bad_logins_start` column to `tcneo_users` and `tcneo_archive_users`.
   Existing rows are unaffected (the column defaults to `0`).
6. **(Optional)** Add an application secret to your `.env` file (see `.env.example`):
   ```
   APP_SECRET=<at least 32 characters of random data>
   ```
   This key signs the login cookie. If you leave it unset, TeamCal Neo generates one
   automatically and stores it in the database, so no action is required. Setting it in
   `.env` keeps the same key across reinstalls and keeps it out of database backups.
7. Delete `installation.php` from the root directory.

> **Everyone has to log in again.** Login cookies issued by earlier versions are no
> longer accepted, so all active sessions end when you upgrade. This is intentional.

> **Check your locked accounts.** Earlier versions could lock an account permanently
> after repeated failed logins, using the same flag an administrator uses to disable
> an account. The upgrade cannot tell the two apart, so any affected account stays
> locked. Review them in **Admin -> Users**, or with:
> ```sql
> SELECT username, locked, bad_logins FROM `tcneo_users` WHERE locked = 1;
> ```
> From this version on, too many failed logins only throttles an account for the
> configured grace period and then clears by itself. The `locked` flag is reserved
> for administrators.

## [5.3.5] -> [5.3.6]

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. Delete `installation.php` from the root directory.

> **No database changes** — no SQL upgrade script needs to be run.

## [5.3.4] -> [5.3.5]

> **Architecture change:** `APPLICATION_URL` has moved from
> `config/config.app.php` into `.env`. You no longer need to edit
> `config/config.app.php` after an upgrade to set this value.

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. **(Only if you previously set `APPLICATION_URL` in `config/config.app.php`)** Add it to your `.env` file instead (see `.env.example` for reference):
   ```
   APPLICATION_URL=http://your-domain.com/tcneo/
   ```
   Leave it unset (or empty) to keep using auto-detection, as before.
6. Delete `installation.php` from the root directory.

> **No database changes** — no SQL upgrade script needs to be run.

## [5.3.x] -> [5.3.4]

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. Delete `installation.php` from the root directory.

> **No database changes** — no SQL upgrade script needs to be run.

## [5.2.x] -> [5.3.0]

> **New feature:** OIDC / Single Sign-On authentication via OpenID Connect.
> See the [OIDC Authentication admin guide](https://book.lewe.com/teamcalneo/administration/oidc-authentication) for full configuration instructions.

1. Backup your current files and database!
2. Keep a copy of your `.env` file.
3. Delete all files and folders from your TeamCal Neo installation directory, **except the `.env` file and the folder `public/upload`** (your avatars and attachments). When you upload the new release and your FTP client asks whether to overwrite files in `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. Run the database upgrade script using phpMyAdmin or any other database management tool:
   ```
   sql/update_5.2.0_to_5.3.0.sql
   ```
   This adds the `oidc_sub` column to `tcneo_users` and `tcneo_archive_users`. Existing rows are unaffected (`oidc_sub` defaults to `NULL`).
6. **(OIDC users only)** If you want to enable SSO login, add the following keys to your `.env` file (see `.env.example` for descriptions):
   ```
   OIDC_YES=1
   OIDC_PROVIDER_URL=https://your-idp.example.com/realms/your-realm
   OIDC_CLIENT_ID=teamcal-neo
   OIDC_CLIENT_SECRET=your-client-secret
   OIDC_REDIRECT_URI=https://your-teamcal-server.com/index.php?action=oidccallback
   ```
   Leave `OIDC_YES=0` (or omit the variable) to keep the existing login behaviour unchanged.
7. Delete `installation.php` from the root directory.

## [5.1.x] -> [5.2.x]

> **Architecture change:** `APP_INSTALLED` and LDAP settings have moved from
> `config/config.app.php` into `.env`. You no longer need to edit
> `config/config.app.php` after an upgrade.

1. Backup your current files and database!
2. Keep a copy of your `.env` file (it holds your database credentials and will
   be preserved, but a backup is always good practice).
3. Delete all files and folders from your TeamCal Neo installation directory,
   **except the `.env` file and the folder `public/upload`** (your avatars and attachments).
   When you upload the new release and your FTP client asks whether to overwrite files in
   `public/upload`, choose **skip**.
4. Download the new release and unzip all files into the same directory.
5. **(LDAP users only)** If you use LDAP authentication, migrate your settings
   from the old `config/config.app.php` backup into `.env`. Add the following
   keys (see `.env.example` for reference and descriptions):
   ```
   LDAP_YES=1
   LDAP_ADS=0
   LDAP_HOST=your-ldap-host
   LDAP_PORT=389
   LDAP_PASS=your-ldap-password
   LDAP_DIT=cn=admin,dc=example,dc=com
   LDAP_SBASE=dc=example,dc=com
   LDAP_TLS=0
   LDAP_CHECK_ANONYMOUS_BIND=0
   LDAP_SEARCH_BIND=0
   ```
   Once in `.env`, these settings survive all future upgrades automatically.
6. Your database configuration remains in `.env` — no changes needed there.
7. `APP_INSTALLED` is now detected automatically from the presence of your
   `.env` file. No manual edit of `config/config.app.php` is required.
8. Delete `installation.php` from the root directory.

## [5.1.0] -> [5.1.x]

1. Backup your current files and database!
2. Delete all files and folders from your current TeamCal Neo 5 installation directory
3. Download the new release and unzip all files into the same directory
4. Edit `config/config.app.php` and set `APP_INSTALLED` to "1"
5. Adjust your database configuration either in `.env` or `config/config.db.php` (depending on what you use).
6. Delete file installation.php in the root directory.

## [5.0.9] -> [5.1.0]

1. Backup your current files and database!
2. Delete all files and folders from your current TeamCal Neo 5 installation directory
3. Download the new release and unzip all files into the same directory
4. Edit `config/config.app.php` and set `APP_INSTALLED` to "1"
5. Adjust your database configuration either in `.env` or `config/config.db.php` (depending on what you use).
6. Delete file installation.php in the root directory.

## [5.0.x] -> [5.0.9]

1. Backup your current files and database!
2. Delete all files and folders from your current TeamCal Neo 5 installation directory
3. Download the new release and unzip all files into the same directory
4. Edit `config/config.app.php` and set `APP_INSTALLED` to "1"
5. Adjust your database configuration either in `.env` or `config/config.db.php` (depending on what you use).
6. Delete file installation.php in the root directory.

## [4.3.x] -> [5.1.x]

> **Upgrading directly to 5.3.7 or later?** Continue through the 5.1.x -> 5.2.x,
> 5.2.x -> 5.3.0 and 5.3.6 -> 5.3.7 sections after this one. In particular, run
> `sql/update_5.2.0_to_5.3.0.sql` (adds `oidc_sub`) and
> `sql/update_5.3.6_to_5.3.7.sql` (adds `bad_logins_start`) before you log in.
> Otherwise the login fails with `Unknown column 'oidc_sub'` or
> `Unknown column 'bad_logins_start'`.

1. Backup your current files and database!
2. Delete all files and folders from your current TeamCal Neo 4 installation directory
3. Download the new release and unzip all files into the same directory
4. Edit `config/config.app.php` and set `APP_INSTALLED` to "1"
5. **Configuration:**
   - **Option A (Recommended):** Rename `.env.example` in the root directory to `.env` and enter your database credentials there.
   - **Option B (Legacy):** Edit `config/config.db.php` and enter your database credentials directly.
6. Run the database upgrade script using phpMyAdmin or any other database management tool:
   ```
   sql/update_4_to_5.0.0.sql
   ```
   This adds `productionMode` and the statistics color defaults, the `tcneo_groups.avatar` and `tcneo_log.ip` columns, and removes obsolete config keys. If a statement reports that a column already exists, skip that statement.
7. Delete file installation.php in the root directory.
8. Login as admin and open the Database Management page
9. Check the 'Database Structure' box and click 'Repair'. Confirm the dialog with the findings.

## [4.3.x] -> [5.0.x]

1. Backup your current files and database!
2. Delete all files and folders from your current TeamCal Neo 4 installation directory
3. Download the new release and unzip all files into the same directory
4. Edit `config/config.app.php` and set `APP_INSTALLED` to "1"
5. **Configuration:**
   - **Option A (Recommended):** Rename `.env.example` in the root directory to `.env` and enter your database credentials there.
   - **Option B (Legacy):** Edit `config/config.db.php` and enter your database credentials directly.
6. Run the database upgrade script `sql/update_4_to_5.0.0.sql` using phpMyAdmin or any other database management tool
7. Delete file installation.php in the root directory.

## [4.3.3] -> [4.3.4]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.3.2] -> [4.3.3]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.3.1] -> [4.3.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.2.0] -> [4.3.1]

1. Backup your current files and database!
2. From your 4.2.0 installation directory, delete the following folders:
   - fonts/font-awesome/6.7.2
   - themes/bootstrap
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: ``define('APP_INSTALLED',"1");``
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.
6. Login as admin,
   - open the Framework Configuration page and click Save (to add new settings to your database)
   - open the Calendar Options page and click Apply (to add new settings to your database)
7. A new language architecture is active when you install the new files. If you have
   created your own language files based on the old architecture, you can switch to
   the old architecture by editing config/config.app.php and set: `define('USE_SPLIT_LANGUAGE_FILES', false);`

## [4.1.5] -> [4.2.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.1.4] -> [4.1.5]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.1.3] -> [4.1.4]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.1.3] -> [4.1.3]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.1.1] -> [4.1.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.1.0] -> [4.1.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [4.0.0] -> [4.1.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.9.3] -> [4.0.0]

1. Backup your current files and database!
2. Delete the following folders:
   - /addons/google-code-prettify
   - /addons/select2
   - /addons/x-editable
   - /themes/(all folders but 'bootstrap')
   - /images/icons/logo-*.png
3. Download the new release and overwrite all files.
4. Change in your database:
   Run the SQL statements from the file:
   - /sql/upgrade_3.9.3_to_4.0.0.sql
5. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
6. Edit config/config.db.php and update your database settings from your backup.
7. Delete file installation.php in the root directory.

## [3.9.2] -> [3.9.3]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.9.1] -> [3.9.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

##[ 3.9.0] -> [3.9.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.8.2] -> [3.9.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.8.1] -> [3.8.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.8.0] -> [3.8.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.7.5] -> [3.8.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.
6. Delete obsolete folders:
   - /fonts/font-awesome/6.2.1

## [3.7.4] -> [3.7.5]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Change in your database:
   ```ALTER TABLE `tcneo_archive_users` ADD `order_key` VARCHAR(80) NOT NULL DEFAULT '0' AFTER `email`;```
4. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
5. Edit config/config.db.php and update your database settings from your backup.
6. Delete file installation.php in the root directory.

## [3.7.3] -> [3.7.4]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.7.2] -> [3.7.3]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.7.1] -> [3.7.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Change in your database:
   ```ALTER TABLE `tcneo_users` ADD `order_key` VARCHAR(80) NOT NULL DEFAULT '0' AFTER `email`;```
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.7.0] -> [3.7.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.6.0] -> [3.7.0]

0. Recommended PHP version: 8.1
1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.5.2] -> [3.6.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory.

## [3.5.1] -> [3.5.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.5.0] -> [3.5.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.4.1] -> [3.5.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.4.0] -> [3.4.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.3.0] -> [3.4.0]

1. Backup your current files and database!
2. From your 3.3.0 installation directory, delete the following folders:
   - fonts/font-awesome/5.12.0
   - themes/bootstrap
3. Download the new release and overwrite all files.
4. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
5. Edit config/config.db.php and update your database settings from your backup.
6. Delete file installation.php in the root directory

## [3.2.8] -> [3.3.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.7] -> [3.2.8]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

# [3.2.6] -> [3.2.7]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.5] -> [3.2.6]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.4] -> [3.2.5]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.3] -> [3.2.4]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.2] -> [3.2.3]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.1] -> [3.2.2]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.2.0] -> [3.2.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.1.0] -> [3.2.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory
6. Database Changes:
```
ALTER TABLE `tcneo_groups` ADD `minpresentwe` SMALLINT(6) NOT NULL DEFAULT '0' AFTER `maxabsent`, ADD `maxabsentwe` SMALLINT(6) NOT NULL DEFAULT '9999' AFTER `minpresentwe`;
```

## [3.0.1] -> [3.1.0]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [3.0.0] -> [3.0.1]

1. Backup your current files and database!
2. Download the new release and overwrite all files.
3. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
4. Edit config/config.db.php and update your database settings from your backup.
5. Delete file installation.php in the root directory

## [2.2.3] -> [3.0.0]

ATTENTION !
TeamCal Neo 3 now requires a proper license and is not free anymore.
However, a separate free version with restricted features, TeamCal Neo Basic,
is available too. Read all about it here:
https://www.lewe.com/teamcal-neo

Only update to TeamCal Neo 3 after you obtained a valid license. You can then
activate and register your license from within your installation.
This process is documented here:
https://book.lewe.com/teamcalneo/readme/teamcal-neo-license

1. Go to Administration -> Framework Configuration -> Theme
   - Select the 'bootstrap' theme
   - Uncheck 'Allow User Theme'
     This is a precautionary measure because the following themes are not
     available anymore in TeamCal Neo 3+:
     - paper
     - readable
     Make sure that no user has selected this theme before you switch it
     back on.
2. Backup your current files and database!
3. Download the new release and overwrite all files.
4. Edit config/config.app.php and change line 39 to: `define('APP_INSTALLED',"1");`
5. Edit config/config.db.php and update your database settings from your backup.
6. Delete file installation.php in the root directory
7. Go to Administration -> Framework Configuration -> License tab
   - Activate and register your license
