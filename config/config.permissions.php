<?php
if (!defined('VALID_ROOT')) {
  exit('');
}
/**
 * Permission Registry
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */

/**
 * ----------------------------------------------------------------------------
 * PERMISSION REGISTRY
 * ----------------------------------------------------------------------------
 *
 * This is the single source of truth for the permissions shown on the
 * Permissions page and for the order in which they are displayed. It replaces
 * the former split between page permissions (read from the controllers) and
 * feature permissions (a hardcoded list in the controller).
 *
 * Each entry defines one domain group:
 *
 * - title       Language key for the group heading.
 * - description Language key for the group help text (optional).
 * - permissions Permission keys (the values in tcneo_permissions.permission)
 *               in the order they should be shown, from broad to narrow.
 *
 * A permission key may appear only once in the whole registry. Every
 * permission that a controller references in config.controller.php must be
 * present here; tests/Unit/PermissionRegistryTest.php enforces both rules.
 *
 * The language strings follow the existing convention:
 *   $LANG['perm_<permission>_title'] and $LANG['perm_<permission>_desc'].
 */
$CONF['permissionGroups'] = array(
  'calendarview' => array(
    'title'       => 'perm_group_calendarview_title',
    'description' => 'perm_group_calendarview_desc',
    'permissions' => array(
      'calendarview',
      'calendarviewgroup',
      'calendarviewall',
    ),
  ),
  'calendaredit' => array(
    'title'       => 'perm_group_calendaredit_title',
    'description' => 'perm_group_calendaredit_desc',
    'permissions' => array(
      'calendaredit',
      'calendareditown',
      'calendareditgroup',
      'calendareditgroupmanaged',
      'calendareditall',
      'groupcalendaredit',
      'calendaroptions',
    ),
  ),
  'calendardaynote' => array(
    'title'       => 'perm_group_calendardaynote_title',
    'description' => 'perm_group_calendardaynote_desc',
    'permissions' => array(
      'daynote',
      'daynoteglobal',
    ),
  ),
  'requests' => array(
    'title'       => 'perm_group_requests_title',
    'description' => 'perm_group_requests_desc',
    'permissions' => array(
      'requestsview',
      'requestsmanage',
      'requestsall',
    ),
  ),
  'absence' => array(
    'title'       => 'perm_group_absence_title',
    'description' => 'perm_group_absence_desc',
    'permissions' => array(
      'absenceedit',
      'patternedit',
      'manageronlyabsences',
      'declination',
    ),
  ),
  'users' => array(
    'title'       => 'perm_group_users_title',
    'description' => 'perm_group_users_desc',
    'permissions' => array(
      'roles',
      'useredit',
      'viewprofile',
      'useraccount',
      'userabsences',
      'userallowance',
      'useravatar',
      'usercustom',
      'usergroups',
      'groupmemberships',
      'usernotifications',
      'useroptions',
    ),
  ),
  'groups' => array(
    'title'       => 'perm_group_groups_title',
    'description' => 'perm_group_groups_desc',
    'permissions' => array(
      'groups',
    ),
  ),
  'messages' => array(
    'title'       => 'perm_group_messages_title',
    'description' => 'perm_group_messages_desc',
    'permissions' => array(
      'messageview',
      'messageedit',
    ),
  ),
  'regions' => array(
    'title'       => 'perm_group_regions_title',
    'description' => 'perm_group_regions_desc',
    'permissions' => array(
      'regions',
      'holidays',
    ),
  ),
  'reports' => array(
    'title'       => 'perm_group_reports_title',
    'description' => 'perm_group_reports_desc',
    'permissions' => array(
      'statistics',
      'absum',
      'remainder',
    ),
  ),
  'attachments' => array(
    'title'       => 'perm_group_attachments_title',
    'description' => 'perm_group_attachments_desc',
    'permissions' => array(
      'upload',
    ),
  ),
  // "admin" is the umbrella for the seven specific administration keys.
  // Controllers require the specific keys, so a role can be granted only the
  // areas it needs; the umbrella still implies all of them.
  'administration' => array(
    'title'       => 'perm_group_administration_title',
    'description' => 'perm_group_administration_desc',
    'permissions' => array(
      'admin',
      'adminconfig',
      'adminusers',
      'admindatabase',
      'adminlog',
      'adminpermissions',
      'admininfo',
      'adminallowances',
    ),
  ),
);

/**
 * ----------------------------------------------------------------------------
 * PERMISSION RULES
 * ----------------------------------------------------------------------------
 *
 * Dependencies and implications between permissions, applied by
 * App\Services\PermissionRules and enforced when a scheme is saved:
 *
 * - depends: every listed permission must be allowed whenever this permission
 *   is allowed. A permission that is on while a prerequisite is off is an
 *   orphaned permission and can be repaired.
 * - implies: every listed permission is allowed automatically whenever this
 *   permission is allowed. Checking a broad permission therefore also checks
 *   the permissions it includes.
 *
 * Only broad -> narrow implications belong here, and a permission must not
 * depend on something it also implies (that would make repair ambiguous).
 * Every key referenced here must exist in $CONF['permissionGroups'];
 * tests/Unit/PermissionRegistryTest.php enforces that.
 */
$CONF['permissionRules'] = array(
  'admin' => array(
    'implies' => array(
      'adminconfig',
      'adminusers',
      'admindatabase',
      'adminlog',
      'adminpermissions',
      'admininfo',
      'adminallowances',
    ),
  ),
  'calendarviewgroup' => array(
    'depends' => array('calendarview'),
  ),
  'calendarviewall' => array(
    'depends' => array('calendarview'),
    'implies' => array('calendarviewgroup'),
  ),
  'calendareditown' => array(
    'depends' => array('calendaredit'),
  ),
  'calendareditgroup' => array(
    'depends' => array('calendaredit'),
  ),
  'calendareditgroupmanaged' => array(
    'depends' => array('calendaredit'),
  ),
  'calendareditall' => array(
    'depends' => array('calendaredit'),
    'implies' => array('calendareditgroupmanaged', 'calendareditgroup', 'calendareditown'),
  ),
  'groupcalendaredit' => array(
    'depends' => array('calendaredit'),
  ),
  'userallowance' => array(
    'depends' => array('userabsences'),
  ),
  'groupmemberships' => array(
    'depends' => array('usergroups'),
  ),
);
