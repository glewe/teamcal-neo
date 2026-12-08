<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AbsenceDayModel;
use App\Models\AbsenceModel;
use App\Models\AllowanceModel;
use App\Models\CalendarDayModel;
use App\Models\HolidayModel;
use App\Models\RegionModel;
use App\Models\UserGroupModel;
use App\Models\UserModel;
use App\Models\UserOptionModel;
use DateTimeImmutable;

/**
 * DashboardService
 *
 * Read-only data assembly for the home page dashboard. Kept out of the
 * controller so the same rules can be tested without rendering, and set-based
 * so the number of queries does not grow with the number of users:
 *
 * - "Who is out": non-hidden users (honouring the saved group filter) with a
 *   non-present absence today and in the next seven days.
 * - Approvals: future days of users a manager manages whose absence type
 *   requires approval. There is no decision state yet, so this is a hint,
 *   not an inbox (see docs/DASHBOARD.md).
 * - Holidays: custom holidays of the user's profile region, next 90 days.
 * - Allowances: the logged-in user's remainder per absence type, current year.
 * - Trends: monthly absence days of the same users as "who is out", current year.
 *
 * Confidential absence types are never named for users outside the trusted
 * roles, the owner and system admins, matching the calendar.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */
class DashboardService
{
  private const WHO_IS_OUT_LOOKAHEAD_DAYS = 7;


  private const HOLIDAYS_LOOKAHEAD_DAYS = 90;

  private const PEOPLE_LIMIT = 20;

  private const HOLIDAY_LIMIT = 5;

  private AbsenceDayModel   $absenceDayModel;
  private AbsenceModel      $absenceModel;
  private AbsenceService    $absenceService;
  private AllowanceModel    $allowanceModel;
  private CalendarDayModel  $calendarDayModel;
  private HolidayModel      $holidayModel;
  private RegionModel       $regionModel;
  private UserGroupModel    $userGroupModel;
  private UserModel         $userModel;
  private UserModel         $userLoggedIn;
  private UserOptionModel   $userOptionModel;
  /** @var array<string, mixed> */
  private array             $allConfig;
  /** @var array<string, mixed> */
  private array             $CONF;
  /** @var array<string, mixed> */
  private array             $LANG;

  private ?DateTimeImmutable $fixedToday;
  private ?AbsenceRequestService $requestService;
  private string $viewer = '';
  private string $viewerRole = '';
  private string $today = '';
  /** @var array<int, string> */
  private array $trustedRoles = [];
  /** @var array<int, array<string, mixed>> */
  private array $absenceTypes = [];
  /** @var array<int, array<string, mixed>> */
  private array $holidayCatalog = [];
  /** @var array<string, array<string, int>> */
  private array $regionOverrides = [];
  /** @var array<string, string> */
  private array $avatarCache = [];
  private bool $canViewProfiles = false;

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param AbsenceModel          $absenceModel       Absence types
   * @param AbsenceDayModel       $absenceDayModel    Per-user-day absences
   * @param AllowanceModel        $allowanceModel     Per-user allowances
   * @param AbsenceService        $absenceService     Absence summaries
   * @param CalendarDayModel      $calendarDayModel   Region holiday maps
   * @param HolidayModel          $holidayModel       Holiday catalog
   * @param RegionModel           $regionModel        Region validation
   * @param UserModel             $userModel          Users
   * @param UserGroupModel        $userGroupModel     Group memberships and managers
   * @param UserOptionModel       $userOptionModel    Saved filters and region
   * @param UserModel             $userLoggedIn       Logged-in user
   * @param array<string, mixed>  $allConfig          Configuration
   * @param array<string, mixed>  $CONF               Controller configuration
   * @param array<string, mixed>  $LANG               Language strings
   * @param DateTimeImmutable|null $fixedToday        Optional fixed date for tests; defaults to today
   * @param AbsenceRequestService|null $requestService Open absence requests (the approvals card)
   */
  public function __construct(
    AbsenceModel $absenceModel,
    AbsenceDayModel $absenceDayModel,
    AllowanceModel $allowanceModel,
    AbsenceService $absenceService,
    CalendarDayModel $calendarDayModel,
    HolidayModel $holidayModel,
    RegionModel $regionModel,
    UserModel $userModel,
    UserGroupModel $userGroupModel,
    UserOptionModel $userOptionModel,
    UserModel $userLoggedIn,
    array $allConfig,
    array $CONF,
    array $LANG,
    ?DateTimeImmutable $fixedToday = null,
    ?AbsenceRequestService $requestService = null
  ) {
    $this->absenceModel     = $absenceModel;
    $this->absenceDayModel  = $absenceDayModel;
    $this->allowanceModel   = $allowanceModel;
    $this->absenceService   = $absenceService;
    $this->calendarDayModel = $calendarDayModel;
    $this->holidayModel     = $holidayModel;
    $this->regionModel      = $regionModel;
    $this->userModel        = $userModel;
    $this->userGroupModel   = $userGroupModel;
    $this->userOptionModel  = $userOptionModel;
    $this->userLoggedIn     = $userLoggedIn;
    $this->allConfig        = $allConfig;
    $this->CONF             = $CONF;
    $this->LANG             = $LANG;
    $this->fixedToday       = $fixedToday;
    $this->requestService   = $requestService;
  }

  //---------------------------------------------------------------------------
  /**
   * Builds the view data for the home dashboard.
   *
   * Call only for a logged-in user; the controller checks that before.
   *
   * @return array<string, mixed>
   */
  public function build(): array {
    $this->viewer = $this->userLoggedIn->username;
    $this->avatarCache = [];

    $todayDate  = $this->fixedToday ?? new DateTimeImmutable(date('Y-m-d'));
    $this->today = $todayDate->format('Y-m-d');

    // Load and prime the user rows first: the role and permission checks
    // below then resolve the logged-in user from the request cache.
    $users = $this->userModel->getAllButHidden(useOrderKey: false);
    $ids   = array_map(fn(array $user): int => (int) $user['id'], $users);
    $this->userModel->preload($users);
    $this->userGroupModel->preload($ids);
    $this->userOptionModel->preload($ids);

    $this->viewerRole      = $this->userModel->getRole($this->viewer);
    $this->trustedRoles    = array_filter(array_map('trim', explode(',', $this->configValue('trustedRoles'))));
    $this->canViewProfiles = $this->canUseController('viewprofile');

    $this->absenceTypes = [];
    foreach ($this->absenceModel->getAll() as $type) {
      $this->absenceTypes[(int) $type['id']] = $type;
    }
    $this->holidayCatalog = [];
    foreach ($this->holidayModel->getAllCustom() as $holiday) {
      $this->holidayCatalog[(int) $holiday['id']] = $holiday;
    }
    $this->regionOverrides = [];

    $knownRegions   = $this->knownRegionIds();
    $calendarRegion = $this->regionOption('calfilterRegion', $knownRegions);
    $profileRegion  = $this->regionOption('region', $knownRegions);

    $whoIsOutUsers  = $this->applyGroupFilter($users);
    $whoIsOutIds    = array_map(fn(array $user): int => (int) $user['id'], $whoIsOutUsers);
    $rangeEnd       = $todayDate->modify('+' . self::WHO_IS_OUT_LOOKAHEAD_DAYS . ' days')->format('Y-m-d');
    $rangeMaps      = $whoIsOutIds === [] ? [] : $this->absenceDayModel->getRangeMaps($whoIsOutIds, $this->today, $rangeEnd);

    $whoIsOut   = $this->whoIsOut($whoIsOutUsers, $rangeMaps, $calendarRegion, $todayDate);
    $approvals  = $this->pendingApprovals();
    $holidays   = $this->upcomingHolidays($profileRegion, $todayDate);
    // Read the trend before the allowances: its per-month query also caches
    // the viewer's whole-year counts, so getAbsenceSummary() needs no query.
    $trends     = $this->trends($whoIsOutUsers, $todayDate);
    $allowances = $this->ownAllowances();

    return [
      'today'          => $this->today,
      'calendarRegion' => $calendarRegion,
      'profileRegion'  => $profileRegion,
      'whoIsOut'       => $whoIsOut,
      'approvals'      => $approvals,
      'holidays'       => $holidays,
      'allowances'     => $allowances,
      'trends'         => $trends,
      // Compact series for the Chart.js diagrams. The card lists stay the
      // accessible text equivalent and keep working when JavaScript is off.
      'charts'         => [
        'whoIsOut'   => $whoIsOut['chart'],
        'approvals'  => $approvals['chart'],
        'allowances' => $allowances['chart'],
        'trends'     => $trends['chart'],
      ],
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Rows for "who is out" for today and the next seven days. Days without
   * anybody out are left out; each day is capped at PEOPLE_LIMIT names.
   *
   * @param array<int, array<string, mixed>> $users         Users in scope
   * @param array<int, array<string, int>>   $rangeMaps     getRangeMaps() result
   * @param string                           $calendarRegion Region for holiday marks
   * @param DateTimeImmutable                $today
   *
   * @return array{days: array<int, array<string, mixed>>, total: int, chart: array{labels: array<int, string>, values: array<int, int>, weekend: array<int, bool>, holiday: array<int, bool>}}
   */
  private function whoIsOut(array $users, array $rangeMaps, string $calendarRegion, DateTimeImmutable $today): array {
    $days  = [];
    $chart = [
      'labels'  => [],
      'values'  => [],
      'weekend' => [],
      'holiday' => [],
    ];
    for ($offset = 0; $offset <= self::WHO_IS_OUT_LOOKAHEAD_DAYS; $offset++) {
      $date    = $today->modify('+' . $offset . ' days');
      $ymd     = $date->format('Y-m-d');
      $entries = [];
      foreach ($users as $user) {
        $absenceId = $rangeMaps[(int) $user['id']][$ymd] ?? 0;
        if ($absenceId <= 0 || !isset($this->absenceTypes[$absenceId])) {
          continue;
        }
        $type = $this->absenceTypes[$absenceId];
        if ((int) $type['counts_as_present'] === 1) {
          continue;
        }
        $entries[] = $this->personEntry($user, $type);
      }
      $holiday = $this->holidayOn($date, $calendarRegion);
      $isWeekend = (int) $date->format('N') >= 6;
      $total     = count($entries);

      // The chart keeps all days, including the empty ones, so the bars stay
      // on a continuous axis. The list below still omits days without people.
      $chart['labels'][]  = $this->weekdayShort($date) . ' ' . $date->format('d.m.');
      $chart['values'][]  = $total;
      $chart['weekend'][] = $isWeekend;
      $chart['holiday'][] = $holiday !== null;

      if ($entries === []) {
        continue;
      }
      usort($entries, fn(array $a, array $b): int => strcmp((string) $a['sortKey'], (string) $b['sortKey']));
      $entries = array_slice($entries, 0, self::PEOPLE_LIMIT);
      $days[]  = [
        'date'      => $ymd,
        'weekday'   => $this->weekdayShort($date),
        'isToday'   => $offset === 0,
        'isWeekend' => $isWeekend,
        'holiday'   => $holiday,
        'entries'   => $entries,
        'total'     => $total,
        'more'      => max(0, $total - count($entries)),
      ];
    }
    // With nobody out at all the Who's out panel is hidden, so do not ship an
    // all-zero chart payload for it.
    if ($days === []) {
      $chart = ['labels' => [], 'values' => [], 'weekend' => [], 'holiday' => []];
    }
    return ['days' => $days, 'total' => count($days), 'chart' => $chart];
  }

  //---------------------------------------------------------------------------
  /**
   * The open absence requests the viewer may decide, oldest first. Empty for
   * everybody without the right to decide requests.
   *
   * @return array{items: array<int, array<string, mixed>>, total: int, hint: string, chart: array{labels: array<int, string>, values: array<int, int>}}
   */
  private function pendingApprovals(): array {
    $hint  = $this->lang('dashboard_approvals_hint', '');
    $empty = ['items' => [], 'total' => 0, 'hint' => $hint, 'chart' => ['labels' => [], 'values' => []]];
    if ($this->requestService === null || !(isAllowed('requestsmanage') || isAllowed('requestsall'))) {
      return $empty;
    }
    $requests = $this->requestService->pendingFor($this->viewer);
    if ($requests === []) {
      return $empty;
    }
    $url    = $this->canUseController('requests') ? 'index.php?action=requests&tab=pending' : null;
    $items  = [];
    $byType = [];
    foreach ($requests as $request) {
      $type = $this->absenceTypes[(int) $request['absence_id']] ?? null;
      if ($type === null) {
        continue;
      }
      $start            = new DateTimeImmutable((string) $request['start_day']);
      $entry            = $this->personEntry($request, $type);
      $entry['id']      = (int) $request['id'];
      $entry['date']    = (string) $request['start_day'];
      $entry['end']     = (string) $request['end_day'];
      $entry['weekday'] = $this->weekdayShort($start);
      $entry['days']    = (float) $request['days'];
      $entry['kind']    = (string) $request['kind'];
      $entry['url']     = $url;
      $items[]          = $entry;
      $label            = (string) $entry['absence'];
      $byType[$label]   = ($byType[$label] ?? 0) + 1;
    }
    $total = count($items);
    arsort($byType);
    return [
      'items' => array_slice($items, 0, self::PEOPLE_LIMIT),
      'total' => $total,
      'hint'  => $hint,
      'chart' => ['labels' => array_keys($byType), 'values' => array_values($byType)],
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Custom holidays of a region in the next 90 days, one entry per
   * consecutive run of the same holiday.
   *
   * @param string            $region Region ID
   * @param DateTimeImmutable $today
   *
   * @return array{items: array<int, array<string, mixed>>, total: int}
   */
  private function upcomingHolidays(string $region, DateTimeImmutable $today): array {
    /** @var array<int, array{id: int, name: string, from: string, to: string}> $runs */
    $runs       = [];
    $currentId  = 0;
    $runStart   = '';
    $runEnd     = '';
    for ($offset = 0; $offset <= self::HOLIDAYS_LOOKAHEAD_DAYS; $offset++) {
      $date  = $today->modify('+' . $offset . ' days');
      $ymd   = $date->format('Y-m-d');
      $entry = $this->holidayOn($date, $region);
      $id    = $entry !== null ? (int) $entry['id'] : 0;
      if ($id === $currentId) {
        if ($id !== 0) {
          $runEnd = $ymd;
        }
        continue;
      }
      if ($currentId !== 0 && $runStart !== '') {
        $holiday = $this->holidayCatalog[$currentId];
        $runs[]  = ['id' => $currentId, 'name' => (string) $holiday['name'], 'from' => $runStart, 'to' => $runEnd];
      }
      $currentId = $id;
      $runStart  = $id !== 0 ? $ymd : '';
      $runEnd    = $ymd;
    }
    if ($currentId !== 0 && $runStart !== '') {
      $holiday = $this->holidayCatalog[$currentId];
      $runs[]  = ['id' => $currentId, 'name' => (string) $holiday['name'], 'from' => $runStart, 'to' => $runEnd];
    }

    $items = [];
    foreach ($runs as $run) {
      $from = new DateTimeImmutable($run['from']);
      $items[] = [
        'id'         => $run['id'],
        'name'       => $run['name'],
        'from'       => $run['from'],
        'to'         => $run['to'],
        'daysUntil'  => (int) $today->diff($from)->days,
        'multiDay'   => $run['from'] !== $run['to'],
      ];
    }
    $total = count($items);
    return ['items' => array_slice($items, 0, self::HOLIDAY_LIMIT), 'total' => $total];
  }

  //---------------------------------------------------------------------------
  /**
   * The logged-in user's remainder per absence type for the current year.
   * Reuses AbsenceService::getAbsenceSummary(); the counts and allowances are
   * preloaded so the per-type summaries run no queries.
   *
   * @return array{items: array<int, array<string, mixed>>, total: int, year: string, empty: bool, chart: array{labels: array<int, string>, taken: array<int, float>, remaining: array<int, float>, colors: array<int, string>, takenLabel: string, remainingLabel: string}, totals: array{taken: float, remaining: float, total: float, finite: int}}
   */
  private function ownAllowances(): array {
    $year   = substr($this->today, 0, 4);
    $userId = (int) $this->userLoggedIn->id;
    $items  = [];
    if ($userId <= 0) {
      return [
        'items'   => [],
        'total'   => 0,
        'year'    => $year,
        'empty'   => true,
        'chart'   => [
          'labels'         => [],
          'taken'          => [],
          'remaining'      => [],
          'colors'         => [],
          'takenLabel'     => $this->lang('dashboard_taken', 'Taken'),
          'remainingLabel' => $this->lang('dashboard_remaining_chart', 'Remaining'),
        ],
        'totals'  => ['taken' => 0.0, 'remaining' => 0.0, 'total' => 0.0, 'finite' => 0],
      ];
    }
    $this->allowanceModel->preload([$userId]);
    $this->absenceDayModel->countByUser([$userId], $year . '0101', $year . '1231');
    $chart = [
      'labels'         => [],
      'taken'          => [],
      'remaining'      => [],
      'colors'         => [],
      'takenLabel'     => $this->lang('dashboard_taken', 'Taken'),
      'remainingLabel' => $this->lang('dashboard_remaining_chart', 'Remaining'),
    ];
    $totals = ['taken' => 0.0, 'remaining' => 0.0, 'total' => 0.0, 'finite' => 0];
    foreach ($this->absenceTypes as $type) {
      if ((int) $type['show_in_remainder'] !== 1) {
        continue;
      }
      $summary   = $this->absenceService->getAbsenceSummary($this->viewer, (int) $type['id'], $year);
      $remainder = $summary['remainder'];
      $unlimited = is_string($remainder);
      $total     = (float) $summary['totalallowance'];
      $taken     = (float) $summary['taken'];
      $remaining = $unlimited ? 0.0 : (float) $remainder;
      $items[]   = [
        'id'             => (int) $type['id'],
        'name'           => (string) $type['name'],
        'icon'           => (string) $type['icon'],
        'symbol'         => (string) $type['symbol'],
        'color'          => (string) $type['color'],
        'bgcolor'        => (string) $type['bgcolor'],
        'bgtrans'        => (int) $type['bgtrans'] === 1,
        'allowance'      => (float) $summary['allowance'],
        'carryover'      => (float) $summary['carryover'],
        'total'          => $total,
        'taken'          => $taken,
        'remainder'      => $remaining,
        'unlimited'      => $unlimited,
        'usedPercent'    => $total > 0.0 ? (int) max(0, min(100, (int) round($taken / $total * 100))) : 0,
      ];
      if (!$unlimited) {
        $chart['labels'][]    = (string) $type['name'];
        $chart['taken'][]     = $taken;
        $chart['remaining'][] = max(0.0, $remaining);
        $chart['colors'][]    = '#' . (string) $type['color'];
        // The KPI must match the raw remainder shown on the card, even when a
        // type is overdrawn and the remainder is negative.
        $totals['taken']     += $taken;
        $totals['remaining'] += $remaining;
        $totals['total']     += $total;
        $totals['finite']++;
      }
    }
    return ['items' => $items, 'total' => count($items), 'year' => $year, 'empty' => $items === [], 'chart' => $chart, 'totals' => $totals];
  }

  //---------------------------------------------------------------------------
  /**
   * Monthly absence days of the same users as the "who is out" card, for the
   * current year. Types that count as present are excluded, matching the
   * coverage cards and the statistics page. Counting is one grouped query per
   * 500 users, so the number of statements does not grow per user.
   *
   * @param array<int, array<string, mixed>> $users Users in scope
   * @param DateTimeImmutable                $today
   *
   * @return array{year: string, months: array<int, string>, values: array<int, int>, total: int, empty: bool, statsUrl: string|null, chart: array{labels: array<int, string>, values: array<int, int>}}
   */
  private function trends(array $users, DateTimeImmutable $today): array {
    $year   = $today->format('Y');
    $months = [];
    for ($month = 1; $month <= 12; $month++) {
      $months[$month] = $this->monthShort($month);
    }
    $monthly = array_fill_keys(array_keys($months), 0);
    $ids     = array_map(fn(array $user): int => (int) $user['id'], $users);
    $trend   = $this->absenceDayModel->countTrends($ids, (int) $this->userLoggedIn->id, $year);
    foreach ($trend['months'] as $month => $count) {
      if (isset($monthly[$month])) {
        $monthly[$month] = $count;
      }
    }
    $values = array_values($monthly);
    $total  = (int) array_sum($values);
    $empty  = $total === 0;
    return [
      'year'     => $year,
      'months'   => array_values($months),
      'values'   => $values,
      'total'    => $total,
      'empty'    => $empty,
      'statsUrl' => $this->canUseController('statistics') ? 'index.php?action=statistics' : null,
      'chart'    => $empty
        ? ['labels' => [], 'values' => []]
        : ['labels' => array_values($months), 'values' => $values],
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * One person row for the cards, with the absence type hidden when it is
   * confidential and the viewer may not see it.
   *
   * @param array<string, mixed> $user
   * @param array<string, mixed> $type
   *
   * @return array<string, mixed>
   */
  private function personEntry(array $user, array $type): array {
    $username = (string) $user['username'];
    $visible  = $this->absenceTypeVisible($type, $username);
    return [
      'username'     => $username,
      'name'         => $this->displayName($user),
      'avatar'       => $this->avatarFor($username),
      'absence'      => $visible ? (string) $type['name'] : $this->lang('dashboard_absent', 'Absent'),
      'confidential' => !$visible,
      'profileUrl'   => $this->canViewProfiles ? 'index.php?action=viewprofile&profile=' . rawurlencode($username) : null,
      'sortKey'      => strtolower((string) $user['lastname'] . ' ' . (string) $user['firstname'] . ' ' . $username),
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Avatar file name for a user. The user options are preloaded, so this is a
   * request-cache lookup and does not add a query per person.
   */
  private function avatarFor(string $username): string {
    if (!array_key_exists($username, $this->avatarCache)) {
      $avatar = $this->userOptionModel->read($username, 'avatar');
      if ($avatar !== false && $avatar !== '') {
        $this->avatarCache[$username] = (string) $avatar;
      } else {
        // Mirror the rest of the app: the default avatar follows the gender
        // option, with male as the safe fallback when it is unset.
        $gender = $this->userOptionModel->read($username, 'gender');
        $this->avatarCache[$username] = 'default_' . ($gender === 'female' ? 'female' : 'male') . '.png';
      }
    }
    return $this->avatarCache[$username];
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the viewer may see the type of a confidential absence for a
   * target user, mirroring the calendar: trusted roles, the owner and system
   * admins. manager_only controls assignment, not visibility, so it is not
   * applied here.
   *
   * @param array<string, mixed> $type
   * @param string               $target
   *
   * @return bool
   */
  private function absenceTypeVisible(array $type, string $target): bool {
    if ((int) $type['confidential'] === 0) {
      return true;
    }
    if ($this->userLoggedIn->is_system || $this->viewer === $target) {
      return true;
    }
    return in_array($this->viewerRole, $this->trustedRoles, true);
  }

  //---------------------------------------------------------------------------
  /**
   * Applies the saved calendar group filter to the user list, without a
   * query per user (memberships are preloaded).
   *
   * @param array<int, array<string, mixed>> $users
   *
   * @return array<int, array<string, mixed>>
   */
  private function applyGroupFilter(array $users): array {
    $group = $this->userOptionModel->read($this->viewer, 'calfilterGroup');
    if ($group === false || $group === '' || $group === 'all' || $group === 'allbygroup') {
      return $users;
    }
    return array_values(array_filter(
      $users,
      fn(array $user): bool => $this->userGroupModel->isMemberOrGuestOfGroup((string) $user['username'], $group)
    ));
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the logged-in user may use a controller, via its permission.
   *
   * @param string $controller
   *
   * @return bool
   */
  private function canUseController(string $controller): bool {
    $permission = $this->controllerPermission($controller);
    return $permission !== '' && isAllowed($permission);
  }

  //---------------------------------------------------------------------------
  /**
   * The permission name of a configured controller, or ''.
   *
   * @param string $controller
   *
   * @return string
   */
  private function controllerPermission(string $controller): string {
    $controllers = $this->CONF['controllers'] ?? null;
    if (!is_array($controllers) || !isset($controllers[$controller])) {
      return '';
    }
    $config = $controllers[$controller];
    return $config instanceof \App\Core\Controller ? $config->permission : '';
  }

  //---------------------------------------------------------------------------
  /**
   * Region IDs that exist, so a stale saved option cannot break the cards.
   *
   * @return array<string, bool>
   */
  private function knownRegionIds(): array {
    $ids = [];
    foreach ($this->regionModel->getAll() as $region) {
      $ids[(string) $region['id']] = true;
    }
    return $ids;
  }

  //---------------------------------------------------------------------------
  /**
   * A saved region option, falling back to region 1.
   *
   * @param string              $option
   * @param array<string, bool> $known
   *
   * @return string
   */
  private function regionOption(string $option, array $known): string {
    $value = $this->userOptionModel->read($this->viewer, $option);
    if ($value !== false && $value !== '' && isset($known[$value])) {
      return $value;
    }
    return '1';
  }

  //---------------------------------------------------------------------------
  /**
   * The holiday on a date in a region as ['id' => int, 'name' => string], or
   * null for a business day, a weekend marker or a system holiday.
   *
   * @param DateTimeImmutable $date
   * @param string            $region
   *
   * @return array{id: int, name: string}|null
   */
  private function holidayOn(DateTimeImmutable $date, string $region): ?array {
    if (!isset($this->regionOverrides[$region])) {
      $to = (new DateTimeImmutable($this->today))
        ->modify('+' . self::HOLIDAYS_LOOKAHEAD_DAYS . ' days')
        ->format('Y-m-d');
      $this->regionOverrides[$region] = $this->calendarDayModel->getRangeOverrides($region, $this->today, $to);
    }
    $holidayId = $this->regionOverrides[$region][$date->format('Y-m-d')] ?? 1;
    if ($holidayId === 1 || !isset($this->holidayCatalog[$holidayId])) {
      return null;
    }
    $holiday = $this->holidayCatalog[$holidayId];
    if ((int) $holiday['is_system'] === 1) {
      return null;
    }
    return ['id' => $holidayId, 'name' => (string) $holiday['name']];
  }

  //---------------------------------------------------------------------------
  /**
   * Short weekday label from the language files.
   *
   * @param DateTimeImmutable $date
   *
   * @return string
   */
  private function weekdayShort(DateTimeImmutable $date): string {
    $short = $this->LANG['weekdayShort'] ?? [];
    $index = (int) $date->format('N');
    return is_array($short) && isset($short[$index]) ? (string) $short[$index] : $date->format('D');
  }

  //---------------------------------------------------------------------------
  /**
   * Short month label from the language files.
   *
   * @param int $month Month number (1-12)
   *
   * @return string
   */
  private function monthShort(int $month): string {
    $short = $this->LANG['monthShort'] ?? [];
    return is_array($short) && isset($short[$month])
      ? (string) $short[$month]
      : date('M', (int) mktime(0, 0, 0, $month, 1));
  }

  //---------------------------------------------------------------------------
  /**
   * Display name from a user row: "Last, First", "Last", or the username.
   *
   * @param array<string, mixed> $user
   *
   * @return string
   */
  private function displayName(array $user): string {
    $last  = trim((string) $user['lastname']);
    $first = trim((string) $user['firstname']);
    if ($last !== '' && $first !== '') {
      return $last . ', ' . $first;
    }
    return $last !== '' ? $last : (string) $user['username'];
  }

  //---------------------------------------------------------------------------
  /**
   * A language string, with an English fallback for the first render before
   * the new home.php language files exist.
   *
   * @param string $key
   * @param string $fallback
   *
   * @return string
   */
  private function lang(string $key, string $fallback): string {
    return array_key_exists($key, $this->LANG) ? (string) $this->LANG[$key] : $fallback;
  }

  //---------------------------------------------------------------------------
  /**
   * A configuration value as a trimmed string.
   *
   * @param string $key
   *
   * @return string
   */
  private function configValue(string $key): string {
    return trim((string) ($this->allConfig[$key] ?? ''));
  }
}
