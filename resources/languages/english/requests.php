<?php
if (!defined('VALID_ROOT')) {
  exit('');
}
/**
 * Language strings English: Requests
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 6.3.0
 */
$LANG['req_title'] = 'Absence Requests';
$LANG['req_tab_pending'] = 'Pending';
$LANG['req_tab_history'] = 'History';
$LANG['req_tab_mine'] = 'My Requests';
$LANG['req_col_user'] = 'User';
$LANG['req_col_type'] = 'Absence';
$LANG['req_col_period'] = 'Period';
$LANG['req_col_days'] = 'Days';
$LANG['req_col_kind'] = 'Request';
$LANG['req_col_status'] = 'Status';
$LANG['req_col_requested'] = 'Requested';
$LANG['req_col_decision'] = 'Decision';
$LANG['req_col_actions'] = 'Actions';
$LANG['req_kind_add'] = 'Absence';
$LANG['req_kind_cancel'] = 'Cancellation';
$LANG['req_status_requested'] = 'Pending';
$LANG['req_status_approved'] = 'Approved';
$LANG['req_status_declined'] = 'Declined';
$LANG['req_status_cancelled'] = 'Withdrawn';
$LANG['req_all_groups'] = 'All groups';
$LANG['req_all_users'] = 'All users';
$LANG['req_all_types'] = 'All absence types';
$LANG['req_all_statuses'] = 'All status';
$LANG['req_btn_approve'] = 'Approve';
$LANG['req_btn_decline'] = 'Decline';
$LANG['req_btn_approve_selected'] = 'Approve selected';
$LANG['req_btn_decline_selected'] = 'Decline selected';
$LANG['req_btn_withdraw'] = 'Withdraw';
$LANG['req_btn_withdraw_edit'] = 'Withdraw and change';
$LANG['req_btn_again'] = 'Request again';
$LANG['req_select_all'] = 'Select all';
$LANG['req_reason'] = 'Reason';
$LANG['req_reason_optional'] = 'Reason (optional)';
$LANG['req_reason_required'] = 'Reason (required)';
$LANG['req_modal_approve'] = 'Approve request';
$LANG['req_modal_decline'] = 'Decline request';
$LANG['req_modal_bulk_approve'] = 'Approve the selected requests';
$LANG['req_modal_bulk_decline'] = 'Decline the selected requests';
$LANG['req_modal_decline_help'] = 'The reason is shown to the requester.';
$LANG['req_modal_bulk_help'] = 'The reason applies to all selected requests.';
$LANG['req_none_pending'] = 'No requests are waiting for a decision.';
$LANG['req_none'] = 'No requests found.';
$LANG['req_entered_directly'] = 'Entered directly';
$LANG['req_self_approved'] = 'Approved by the requester (no other approver)';
$LANG['req_requested_by'] = 'by %1%';
$LANG['req_decided_by'] = '%1%';
$LANG['req_warning_title'] = 'Coverage warning';
$LANG['req_warn_max'] = '%1%, %2%: %3% absent, at most %4% allowed';
$LANG['req_warn_min'] = '%1%, %2%: only %3% present, at least %4% required';
$LANG['req_cancel_of'] = 'Cancels approved absence';
$LANG['req_alert_approved'] = 'The request was approved.';
$LANG['req_alert_declined'] = 'The request was declined.';
$LANG['req_alert_withdrawn'] = 'The request was withdrawn.';
$LANG['req_alert_bulk_approved'] = '%1% request(s) approved, %2% skipped.';
$LANG['req_alert_bulk_declined'] = '%1% request(s) declined, %2% skipped.';
$LANG['req_alert_none_selected'] = 'Select at least one request.';
$LANG['req_alert_not_found'] = 'The request does not exist.';
$LANG['req_alert_not_pending'] = 'The request has already been decided or withdrawn.';
$LANG['req_alert_not_allowed'] = 'You are not allowed to do this with the request.';
$LANG['req_alert_reason_required'] = 'A reason is required to decline a request.';
$LANG['req_alert_failed'] = 'The request could not be changed. Nothing was saved.';
$LANG['req_alert_filter_invalid'] = 'The filter was not valid and has been ignored.';
$LANG['req_absent'] = 'Absent';
