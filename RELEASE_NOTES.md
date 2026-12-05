Feature release: new page layout and new email design. Upgrading from 6.1.x comes with a small database update script (see doc/UPGRADEINFO.md).

**Bugfixes**
- Fix the calendar view keeping the last stored calendar width in wide mode
- Fix the hint of the Year calendar on phones showing HTML tags
- Fix the Message Editor menu entry showing in the sidebar while messages are deactivated
- Fix the sidebar View menu being missing for users who may only see the statistics
- Fix wide lists (users, groups, roles, log, absences, holidays, regions, patterns, absence summary) running over their space or being cut off in print
- Fix the absence approval email showing unfilled placeholders and no icon, and ignoring the language of the manager
- Fix names and descriptions being inserted into emails without escaping
- Fix emails in a second language getting the subject of another language
- Fix links in emails containing a double slash
- Fix emails from the Message Editor losing their line breaks
- Fix errors in the English and German email texts
- Fix emails from the Message Editor being rejected by mail servers because they used the address of the author as sender

**Features**
- New page layout with one sidebar and one navbar for all users, replacing the top menu and sidebar layouts
- Hide the sidebar or shrink it to icons, remembered by the browser; on phones it opens as an overlay
- Notifications bell in the navbar with the number of messages
- Language menu with flags in the navbar (replaces the sidebar language menu of 6.1.1)
- New Classic and Subtle color schemes with a live preview, a per-user override in the profile and a selector in the navbar
- New email design with buttons for the main action, an embedded icon and a plain text version
- New accounts get a link to set their password, valid for 7 days, instead of the password in the email

**Improvements**
- New three-column footer with copyright, page links and version
- Rename the footer link to "Privacy Policy" and show it only if the data privacy page is enabled
- Apply the wide screen mode to the page content only
- Do not print the sidebar and navbar
- Reload the calendar for a new width without adding a browser history entry
- Update PHPMailer to 7.4.1, which fixes several security advisories
- Greet email recipients by name, in their own language
- List only the days with an absence in the email about a changed user calendar
- Send emails from the Message Editor in the email layout, with the name of the sender
- Show the footer copyright name and URL of the System Settings in emails
- Cancel an unused "set password" link when the password is changed
- Send no notification to subscribers without an email address
- Use the formal "Sie" in the German emails
- Rename the mail settings to 'Mail Sender Name' and 'Mail Sender Address' and explain what they are used for

**Removals**
- Remove the menu position setting from the configuration and the user profile
- Remove the social media icons from the footer and their field from the System Settings (the stored value is kept)