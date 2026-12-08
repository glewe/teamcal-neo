Feature release: approval workflow with requests, and separate permissions for the administration areas. Upgrading from 6.2.x comes with a small database update script (see doc/UPGRADEINFO.md). Absence types with "approval required" no longer write the days directly, and existing admin grants are copied to the new permissions.

**Bugfixes**
- Fix deleting an absence type failing with a database error while requests use it
- Fix the approval check of the calendar editor stopping after the first day that reached a threshold, so later days were written without approval
- Fix changes to absence types not being written to the log; the log type Absence now has its own settings on the Log page
- Fix the user list of the calendar editor missing the members of managed groups for users who may edit only those

**Features**
- Approval workflow: for absence types with "approval required" the calendar editor files a request per date range instead of writing the days. The days enter the calendar when a manager approves
- New Requests page with the tabs Pending, History and My requests, filters by group, user, type, status and period, approve and decline with reasons (mandatory when declining) and bulk actions
- Any manager of the groups of a user may decide a request, the first decision wins; users without a manager are decided by the administrators; a manager without a co-manager approves their own requests
- Cancelling an approved absence of an approval type is a cancellation request; a requester can withdraw an open request or withdraw it and file it again
- Open requests show hatched in the calendar and the calendar editor (open cancellations crossed out in the editor) and are counted as pending in the allowance (Remainder, profile, absence summary) and in the coverage checks
- New absence type option "Pending requests count toward coverage"
- Coverage warnings per request on the Pending tab (maximum absent, minimum present); they never block a decision
- Sidebar badge with the number of open requests, and a pending approvals tile on the home dashboard that reads the new requests
- Emails for a filed request (to the approvers), an approved request and a declined request (to the requester, with the reason) in English, German, Spanish and French
- Log entries (log type Absence) for requested, approved, declined and cancelled requests
- New permissions requestsview, requestsmanage and requestsall
- Split the Administration permission into Configuration, Users, Database, Log, Permissions, PHP Info and Allowances; Administration (All) remains as the umbrella

**Improvements**
- Copy every existing admin grant to the seven new administration permissions on upgrade, so no role loses access
- Grant least-privilege administration, for example user management without database maintenance, the log or permission editing
- Entries that managers make directly in a calendar of an approval type leave an approved request "entered directly" for the history
- Requests are deleted with their user and with "delete data before / all" of the database maintenance
- Ask for confirmation when an absence type is created or saved without any group

**Removals**
- The "not approved" daynote and the email to managers that asked them to edit the calendar of the user. Entries made before the upgrade are not converted and keep their daynote