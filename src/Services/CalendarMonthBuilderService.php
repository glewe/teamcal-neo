<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AbsenceDayModel;
use App\Models\AbsenceRequestModel;
use App\Models\AbsenceModel;
use App\Models\AllowanceModel;
use App\Models\CalendarDayModel;
use App\Models\ConfigModel;
use App\Models\DaynoteModel;
use App\Models\HolidayModel;
use App\Models\UserGroupModel;
use App\Models\UserModel;
use App\Models\UserOptionModel;

/**
 * CalendarMonthBuilderService
 *
 * Encapsulates per-month data computation for the calendar view: holiday
 * lookups, day styles, header daynotes, business days, and user-row day
 * data. Extracted from CalendarViewController to support per-month lazy
 * loading (PERFORMANCE_2 Step 1).
 *
 * Set-based since 6.1.0: the controller registers the users it will show
 * with preloadUsers(). The builder then reads each month's absences and day
 * notes for all of them with one query each, and their options, memberships,
 * allowances and absence counts are preloaded into the request cache, so the
 * number of queries no longer grows with the number of users. Users that were
 * not registered still work, with per-user queries as before.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.0.0
 */
class CalendarMonthBuilderService
{
  /** Cell style of a day that waits for the decision of a request: hatched over the colors of the absence type */
  public const PENDING_STYLE = 'background-image: repeating-linear-gradient(135deg, rgba(255,255,255,.65) 0, rgba(255,255,255,.65) 3px, transparent 3px, transparent 7px);';

  private AbsenceModel    $absenceModel;
  private AbsenceDayModel $absenceDayModel;
  private CalendarDayModel $calendarDayModel;
  private ConfigModel     $configModel;
  private DaynoteModel    $daynoteModel;
  private HolidayModel    $holidayModel;
  private UserGroupModel  $userGroupModel;
  private UserModel       $userModel;
  private UserModel       $userLoggedIn;
  private UserOptionModel $userOptionModel;
  private AbsenceService  $absenceService;
  /** @var array<string, mixed> */
  private array $allConfig;
  /** @var array<string, mixed> */
  private array $CONF;
  /** @var array<string, string> */
  private array $LANG;

  /** @var array<int, array{color: string, bgcolor: string}>|null */
  private ?array $holidayColorsCache = null;
  /** @var array<int, array{color: string, bgcolor: string}> */
  private array $weekendColors = [];
  /** @var array<string, array<int, int>> */
  private array $regionHolidayMaps = [];
  /** @var array<string, string> */
  private array $tooltipCountCache = [];
  /** @var array<string, array{countsAsPresent: bool, isConfidential: bool, color: string, bgTrans: bool, bgColor: string, symbol: string, icon: string, name: string}> */
  private array $absenceCache = [];
  /** @var array<string, string> */
  private array $userRegionCache = [];
  private ?string $loggedInRole = null;
  private ?AllowanceModel $allowanceModel;
  private ?AbsenceRequestModel $requestModel;

  /** @var array<string, int> Registered users: username => id */
  private array $userIds = [];
  /** @var array<string, array<int, array<int, int>>> YYYYMM => [userId => [day => absenceId]] */
  private array $absenceMaps = [];
  /** @var array<string, array<int, array<int, int>>> YYYYMM => [userId => [day => absenceId]] of open requests */
  private array $pendingMaps = [];
  /** @var array<string, array<string, array<int, array{id: int, daynote: string, color: string, confidential: string}>>> YYYYMM|region => DaynoteModel::getRangeMap() */
  private array $daynoteMaps = [];
  /** @var array<string, true> Ranges (from|to) whose absence counts were preloaded since the last preloadUsers() */
  private array $countedRanges = [];

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param AbsenceModel          $absenceModel
   * @param AbsenceDayModel       $absenceDayModel
   * @param CalendarDayModel      $calendarDayModel
   * @param ConfigModel           $configModel
   * @param DaynoteModel          $daynoteModel
   * @param HolidayModel          $holidayModel
   * @param UserGroupModel        $userGroupModel
   * @param UserModel             $userModel
   * @param UserModel             $userLoggedIn   Logged-in user model
   * @param UserOptionModel       $userOptionModel
   * @param AbsenceService        $absenceService
   * @param array<string, mixed>  $allConfig
   * @param array<string, mixed>  $CONF
   * @param array<string, string> $LANG
   * @param AllowanceModel|null   $allowanceModel For preloading the allowances of the monitored absences
   * @param AbsenceRequestModel|null $requestModel For the overlay of open absence requests
   */
  public function __construct(
    AbsenceModel    $absenceModel,
    AbsenceDayModel $absenceDayModel,
    CalendarDayModel $calendarDayModel,
    ConfigModel     $configModel,
    DaynoteModel    $daynoteModel,
    HolidayModel    $holidayModel,
    UserGroupModel  $userGroupModel,
    UserModel       $userModel,
    UserModel       $userLoggedIn,
    UserOptionModel $userOptionModel,
    AbsenceService  $absenceService,
    array           $allConfig,
    array           $CONF,
    array           $LANG,
    ?AllowanceModel $allowanceModel = null,
    ?AbsenceRequestModel $requestModel = null
  ) {
    $this->allowanceModel = $allowanceModel;
    $this->requestModel   = $requestModel;
    $this->absenceModel              = $absenceModel;
    $this->absenceDayModel             = $absenceDayModel;
    $this->calendarDayModel             = $calendarDayModel;
    $this->configModel              = $configModel;
    $this->daynoteModel              = $daynoteModel;
    $this->holidayModel              = $holidayModel;
    $this->userGroupModel             = $userGroupModel;
    $this->userModel              = $userModel;
    $this->userLoggedIn             = $userLoggedIn;
    $this->userOptionModel             = $userOptionModel;
    $this->absenceService = $absenceService;
    $this->allConfig      = $allConfig;
    $this->CONF           = $CONF;
    $this->LANG           = $LANG;
  }

  //---------------------------------------------------------------------------
  /**
   * Registers the users the calendar will show and preloads their per-user
   * data (user rows, options, group memberships and, when absences are
   * monitored, allowances and the year's absence counts) with a fixed number
   * of queries.
   *
   * A write clears the request cache the preloaded data lives in, so call it
   * again after the page's own writes (saved filters and view options), with
   * the users actually shown; the latest call decides for which users the
   * month data is read. Calling it again is cheap: data that is still cached
   * is not read again.
   *
   * @param array<int, array<string, mixed>> $users Full user rows (UserModel::getAll*())
   * @param string                           $year  Year shown (YYYY), for the monitored absences
   */
  public function preloadUsers(array $users, string $year): void {
    $this->countedRanges = [];
    $this->userIds       = []; // the latest list wins: month data is read for the users actually shown (e.g. one page)
    $ids                 = [];
    foreach ($users as $usr) {
      if (isset($usr['id'], $usr['username'])) {
        $ids[]                                     = (int) $usr['id'];
        $this->userIds[(string) $usr['username']] = (int) $usr['id'];
      }
    }
    if ($ids === []) {
      return;
    }
    $this->userModel->preload($users);
    $this->userOptionModel->preload($ids);
    $this->userGroupModel->preload($ids);
    if ($this->configModel->read('monitorAbsence')) {
      $this->allowanceModel?->preload($ids);
      $this->preloadCounts($year . '0101', $year . '1231');
      $this->requestModel?->preloadPendingSums($ids, $year . '-01-01', $year . '-12-31');
    }
  }

  //---------------------------------------------------------------------------
  /**
   * The users who have a given absence type in a month, with one query
   * (the set-based form of AbsenceDayModel::hasAbsence() per user).
   *
   * @param array<int, array<string, mixed>> $users     User rows with 'id'
   * @param int                              $absenceId Absence type
   * @param string                           $year      Year (YYYY)
   * @param string                           $month     Month (MM)
   *
   * @return array<int, array<string, mixed>> The matching rows, in the given order
   */
  public function filterUsersWithAbsence(array $users, int $absenceId, string $year, string $month): array {
    if ($absenceId <= 0 || $users === []) {
      return []; // 0 marks a day without absence in the month maps; no row has it
    }
    $maps = $this->absenceDayModel->getMonthMaps(array_map(fn(array $usr) => (int) $usr['id'], $users), $year, $month);
    return array_values(array_filter($users, fn(array $usr) => in_array($absenceId, $maps[(int) $usr['id']] ?? [], true)));
  }

  //---------------------------------------------------------------------------
  /**
   * Preloads the absence counts of the registered users for a date range, so
   * AbsenceService::countAbsence() answers without a query.
   */
  private function preloadCounts(string $fromYmd, string $toYmd): void {
    // Once per range and preloadUsers() call. The counts live in the request
    // cache, which a write between two preloadUsers() calls clears; the next
    // call resets this list, and countByUser() reads only what is missing.
    $key = $fromYmd . '|' . $toYmd;
    if (!isset($this->countedRanges[$key]) && $this->userIds !== []) {
      $this->absenceDayModel->countByUser(array_values($this->userIds), $fromYmd, $toYmd);
      $this->countedRanges[$key] = true;
    }
  }

  //---------------------------------------------------------------------------
  /**
   * A user's absences in a month as [day => absenceId], from the month map
   * of all registered users (one query per month).
   *
   * @return array<int, int>
   */
  private function absenceMonthMap(string $username, string $year, string $month): array {
    if (!isset($this->userIds[$username])) {
      return $this->absenceDayModel->getMonthMap($username, $year, $month);
    }
    $key    = $year . $month;
    $userId = $this->userIds[$username];
    if (!isset($this->absenceMaps[$key])) {
      $this->absenceMaps[$key] = $this->absenceDayModel->getMonthMaps(array_values($this->userIds), $year, $month);
    }
    // A user registered after the month was read (by a later preloadUsers() call)
    return $this->absenceMaps[$key][$userId] ?? $this->absenceDayModel->getMonthMap($username, $year, $month);
  }

  //---------------------------------------------------------------------------
  /**
   * The days of a user in a month that wait for the decision of a request, as
   * [day => absenceId], from the month map of all registered users (one query
   * per month).
   *
   * @return array<int, int>
   */
  private function pendingMonthMap(string $username, string $year, string $month): array {
    if ($this->requestModel === null || !isset($this->userIds[$username])) {
      return [];
    }
    $key = $year . $month;
    if (!isset($this->pendingMaps[$key])) {
      $this->pendingMaps[$key] = $this->requestModel->getOpenMonthMaps(array_values($this->userIds), $year, $month);
    }
    return $this->pendingMaps[$key][$this->userIds[$username]] ?? [];
  }

  //---------------------------------------------------------------------------
  /**
   * The day note of a user (or 'all' for the global note) on a day in a
   * region, from the month's notes (one query per month and region).
   *
   * @return array{id: int, daynote: string, color: string, confidential: string}|null
   */
  private function daynote(string $year, string $month, int $day, string $username, string $regionId): ?array {
    if ($username !== 'all' && !isset($this->userIds[$username])) {
      if (!$this->daynoteModel->get($year . $month . sprintf('%02d', $day), $username, $regionId, true)) {
        return null;
      }
      return [
        'id'           => (int) $this->daynoteModel->id,
        'daynote'      => $this->daynoteModel->daynote,
        'color'        => $this->daynoteModel->color,
        'confidential' => $this->daynoteModel->confidential,
      ];
    }
    $key = $year . $month . '|' . $regionId;
    if (!isset($this->daynoteMaps[$key])) {
      $daysInMonth             = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);
      $this->daynoteMaps[$key] = $this->daynoteModel->getRangeMap($year . $month . '01', $year . $month . sprintf('%02d', $daysInMonth), $regionId, true);
    }
    if ($this->daynoteMaps[$key] === []) {
      return null;
    }
    $date = sprintf('%04d-%02d-%02d', (int) $year, (int) $month, $day);
    return $this->daynoteMaps[$key][$date][$username === 'all' ? 0 : $this->userIds[$username]] ?? null;
  }

  //---------------------------------------------------------------------------
  /**
   * Build the complete month meta entry for a single month (or split-month pair).
   *
   * Combines holiday-map lookup, dayStyles, headerDaynotes, and businessDays
   * into one call so the result is ready to push into $viewData['months'].
   *
   * @param string $year     Four-digit year (YYYY)
   * @param string $month    Two-digit month (MM)
   * @param string $regionId Region ID
   * @param string $viewmode 'fullmonth' or 'splitmonth'
   *
   * @return array<string, mixed>
   */
  public function buildMonthMeta(
    string $year,
    string $month,
    string $regionId,
    string $viewmode
  ): array {
    $this->ensureHolidayColors();

    if ($viewmode === 'splitmonth') {
      return $this->buildSplitMonthEntry($year, $month, $regionId);
    }
    return $this->buildFullMonthEntry($year, $month, $regionId);
  }

  //---------------------------------------------------------------------------
  /**
   * Build a single user's month row data (days array, edit link, summary counts).
   *
   * Updates $vmonth['dayAbsCount'] and $vmonth['dayPresCount'] in place so
   * the summary row totals accumulate correctly across all users.
   *
   * @param string                             $username
   * @param array<string, mixed>               $vmonth               Month meta entry (mutated for abs/pres counts)
   * @param array<string, mixed>               $viewData
   * @param string[]                           $trustedRoles
   * @param array<string, array<string, bool>> $countedUsersPerMonth Tracks counted users per month key
   *
   * @return array<string, mixed>
   */
  public function buildUserMonthRow(
    string $username,
    array  &$vmonth,
    array  $viewData,
    array  $trustedRoles,
    array  &$countedUsersPerMonth
  ): array {
    $monthKey = $vmonth['year'] . $vmonth['month'];

    if (empty($vmonth['dayAbsCount'])) {
      $isSplit                = isset($vmonth['isSplitMonth']) && $vmonth['isSplitMonth'];
      $vmonth['dayAbsCount']  = array_fill(1, $isSplit ? 46 : 31, 0);
      $vmonth['dayPresCount'] = array_fill(1, $isSplit ? 46 : 31, 0);
    }

    $currDate = date('Y-m-d');

    $mRow = [
      'editLink' => null,
      'days'     => [],
      'nextDays' => []
    ];

    $editAllowed = false;
    if (isAllowed($this->CONF['controllers']['calendaredit']->permission)) {
      if ($this->userLoggedIn->username === $username) {
        if (isAllowed("calendareditown"))
          $editAllowed = true;
      }
      elseif ($this->userGroupModel->shareGroupMemberships($this->userLoggedIn->username, $username)) {
        if (isAllowed("calendareditgroup") || (isAllowed("calendareditgroupmanaged") && $this->userGroupModel->isGroupManagerOfUser($this->userLoggedIn->username, $username)))
          $editAllowed = true;
      }
      else {
        if (isAllowed("calendareditall"))
          $editAllowed = true;
      }
    }
    if ($editAllowed) {
      $mRow['editLink'] = 'index.php?action=calendaredit&month=' . $vmonth['year'] . $vmonth['month'] . '&region=' . $viewData['regionid'] . '&user=' . $username;
    }

    if ($this->allConfig['showTooltipCount']) {
      $this->preloadTooltipCounts((string) $vmonth['year'], (string) $vmonth['month']);
    }
    $monthMap = $this->absenceMonthMap($username, (string) $vmonth['year'], (string) $vmonth['month']);
    $pendingMap = $this->pendingMonthMap($username, (string) $vmonth['year'], (string) $vmonth['month']);
    $daystart = $vmonth['dayStart'] ?? 1;
    $dayend   = $vmonth['dayEnd']   ?? $vmonth['dateInfo']['daysInMonth'];

    for ($i = $daystart; $i <= $dayend; $i++) {
      $dayData          = $this->prepareDayData($username, $i, (string) $vmonth['year'], $vmonth['month'], $vmonth['dayStyles'][$i] ?? '', $trustedRoles, $currDate, $viewData, (string) $viewData['regionid'], $monthMap[$i] ?? 0, $pendingMap[$i] ?? 0);
      $mRow['days'][$i] = $dayData;

      if (!isset($countedUsersPerMonth[$monthKey][$username])) {
        if ($dayData['isAbsent'] && !$dayData['countsAsPresent']) {
          $vmonth['dayAbsCount'][$i]++;
        }
        else {
          $vmonth['dayPresCount'][$i]++;
        }
      }
    }

    if (isset($vmonth['isSplitMonth']) && $vmonth['isSplitMonth']) {
      $nextMonthNum  = intval($vmonth['month']) + 1;
      $nextMonthYear = intval($vmonth['year']);
      if ($nextMonthNum > 12) {
        $nextMonthNum = 1;
        $nextMonthYear++;
      }

      if ($this->allConfig['showTooltipCount']) {
        $this->preloadTooltipCounts((string) $nextMonthYear, sprintf('%02d', $nextMonthNum));
      }
      $nextMonthMap = $this->absenceMonthMap($username, (string) $nextMonthYear, sprintf('%02d', $nextMonthNum));
      $nextPendingMap = $this->pendingMonthMap($username, (string) $nextMonthYear, sprintf('%02d', $nextMonthNum));

      $nextMonthEditLink = null;
      if ($editAllowed) {
        $nextMonthEditLink = 'index.php?action=calendaredit&month=' . $nextMonthYear . sprintf('%02d', $nextMonthNum) . '&region=' . $viewData['regionid'] . '&user=' . $username;
      }
      $mRow['nextMonthEditLink'] = $nextMonthEditLink;

      for ($i = 1; $i <= 15; $i++) {
        $dayData              = $this->prepareDayData($username, $i, (string) $nextMonthYear, sprintf('%02d', $nextMonthNum), $vmonth['dayStyles']['next_' . $i] ?? '', $trustedRoles, $currDate, $viewData, (string) $viewData['regionid'], $nextMonthMap[$i] ?? 0, $nextPendingMap[$i] ?? 0);
        $mRow['nextDays'][$i] = $dayData;

        if (!isset($countedUsersPerMonth[$monthKey][$username])) {
          if ($dayData['isAbsent'] && !$dayData['countsAsPresent']) {
            $vmonth['dayAbsCount'][$i + 15]++;
          }
          else {
            $vmonth['dayPresCount'][$i + 15]++;
          }
        }
      }
    }

    $countedUsersPerMonth[$monthKey][$username] = true;
    return $mRow;
  }

  //---------------------------------------------------------------------------
  /**
   * Preloads the month and year absence counts shown in the day tooltips.
   */
  private function preloadTooltipCounts(string $year, string $month): void {
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);
    $this->preloadCounts($year . $month . '01', $year . $month . $daysInMonth);
    $this->preloadCounts($year . '0101', $year . '1231');
  }

  //---------------------------------------------------------------------------
  /**
   * Build a full-month (non-split) meta entry.
   */
  /** @return array<string, mixed> */
  private function buildFullMonthEntry(string $year, string $month, string $regionId): array {
    $M          = CalendarDayModel::buildWeekdayGrid($year, $month);
    $holidayMap = $this->calendarDayModel->getMonthMap($year, $month, $regionId);

    $dateInfo       = dateInfo($year, $month);
    $dayStyles      = $this->computeFullMonthDayStyles($year, $month, $holidayMap, $M, $dateInfo);
    $headerDaynotes = $this->computeHeaderDaynotes($year, $month, $dateInfo['daysInMonth'], $regionId);
    $businessDays   = $this->absenceService->countBusinessDays($year . $month . '01', $year . $month . $dateInfo['daysInMonth'], $regionId);

    return [
      'year'           => $year,
      'month'          => $month,
      'dateInfo'       => $dateInfo,
      'M'              => $M,
      'dayStyles'      => $dayStyles,
      'headerDaynotes' => $headerDaynotes,
      'businessDays'   => $businessDays,
      'dayAbsCount'    => [],
      'dayPresCount'   => [],
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Build a split-month meta entry (last ~15 days of $month + first 15 days
   * of the following month).
   */
  /** @return array<string, mixed> */
  private function buildSplitMonthEntry(string $year, string $month, string $regionId): array {
    $currYear  = intval($year);
    $currMonth = intval($month);
    $nextMonth = $currMonth + 1;
    $nextYear  = $currYear;
    if ($nextMonth > 12) {
      $nextMonth = 1;
      $nextYear++;
    }
    $currFmt = sprintf('%02d', $currMonth);
    $nextFmt = sprintf('%02d', $nextMonth);

    $currMonthInfo = dateInfo((string) $currYear, $currFmt);
    $nextMonthInfo = dateInfo((string) $nextYear, $nextFmt);

    $M         = CalendarDayModel::buildWeekdayGrid((string) $currYear, $currFmt);
    $holidayMap = $this->calendarDayModel->getMonthMap((string) $currYear, $currFmt, $regionId);

    $nextM         = CalendarDayModel::buildWeekdayGrid((string) $nextYear, $nextFmt);
    $nextHolidayMap = $this->calendarDayModel->getMonthMap((string) $nextYear, $nextFmt, $regionId);

    $dayStyles      = $this->computeSplitMonthDayStyles($currYear, $currMonth, $holidayMap, $M, $currMonthInfo, $nextYear, $nextMonth, $nextHolidayMap, $nextM);
    $headerDaynotes = $this->computeSplitHeaderDaynotes((string) $currYear, $currFmt, $currMonthInfo['daysInMonth'], $nextYear, $nextMonth, $regionId);

    $businessDays          = $this->absenceService->countBusinessDays((string) $currYear . $currFmt . '01', (string) $currYear . $currFmt . $currMonthInfo['daysInMonth'], $regionId);
    $nextMonthBusinessDays = $this->absenceService->countBusinessDays((string) $nextYear . $nextFmt . '01', (string) $nextYear . $nextFmt . $nextMonthInfo['daysInMonth'], $regionId);

    return [
      'year'                  => $year,
      'month'                 => $currFmt,
      'dateInfo'              => $currMonthInfo,
      'dayStart'              => $currMonthInfo['daysInMonth'] - 14,
      'dayEnd'                => $currMonthInfo['daysInMonth'],
      'nextMonthInfo'         => $nextMonthInfo,
      'nextMonthDays'         => 15,
      'isSplitMonth'          => true,
      'M'                     => $M,
      'nextM'                 => $nextM,
      'dayStyles'             => $dayStyles,
      'headerDaynotes'        => $headerDaynotes,
      'businessDays'          => $businessDays,
      'nextMonthBusinessDays' => $nextMonthBusinessDays,
      'dayAbsCount'           => [],
      'dayPresCount'          => [],
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Ensure $holidayColorsCache and $weekendColors are populated (one DB query).
   */
  private function ensureHolidayColors(): void {
    if ($this->holidayColorsCache !== null) {
      return;
    }
    $this->holidayColorsCache = [];
    foreach ($this->holidayModel->getAll() as $holiday) {
      $this->holidayColorsCache[(int) $holiday['id']] = ['color' => $holiday['color'], 'bgcolor' => $holiday['bgcolor']];
    }
    $this->weekendColors[6] = $this->holidayColorsCache[2] ?? ['color' => '000000', 'bgcolor' => 'ffffff'];
    $this->weekendColors[7] = $this->holidayColorsCache[3] ?? ['color' => '000000', 'bgcolor' => 'ffffff'];
  }

  //---------------------------------------------------------------------------
  /**
   * Compute dayStyles for a full (non-split) month.
   *
   * @param string               $year
   * @param string               $month
   * @param array<int, int>      $holidayMap [day => holidayId]
   * @param array<string, int>   $weekdayGrid
   * @param array<string, mixed> $dateInfo
   *
   * @return array<int, string>
   */
  private function computeFullMonthDayStyles(string $year, string $month, array $holidayMap, array $weekdayGrid, array $dateInfo): array {
    $dayStyles        = [];
    $monthNum         = intval($month);
    $yearNum          = intval($year);
    $currDate         = date('Y-m-d');
    $todayBorderStyle = $this->todayBorderStyle();

    for ($i = 1; $i <= $dateInfo['daysInMonth']; $i++) {
      $style = $this->computeDayStyle($holidayMap[$i] ?? 1, $weekdayGrid['wday' . $i], $monthNum, $yearNum, $i, $currDate, $todayBorderStyle);
      if ($style !== '') {
        $dayStyles[$i] = $style;
      }
    }
    return $dayStyles;
  }

  //---------------------------------------------------------------------------
  /**
   * Compute dayStyles for a split-month entry (main days + 'next_X' keys for next 15 days).
   *
   * @param int                  $currYear
   * @param int                  $currMonth
   * @param array<int, int>      $holidayMap    Current month's holiday map
   * @param array<string, int>   $weekdayGrid   Current month's weekday grid
   * @param array<string, mixed> $currMonthInfo
   * @param int                  $nextYear
   * @param int                  $nextMonth
   * @param array<int, int>      $nextHolidayMap  Next month's holiday map
   * @param array<string, int>   $nextWeekdayGrid Next month's weekday grid
   *
   * @return array<int|string, string>
   */
  private function computeSplitMonthDayStyles(int $currYear, int $currMonth, array $holidayMap, array $weekdayGrid, array $currMonthInfo, int $nextYear, int $nextMonth, array $nextHolidayMap, array $nextWeekdayGrid): array {
    $dayStyles        = [];
    $currDate         = date('Y-m-d');
    $todayBorderStyle = $this->todayBorderStyle();

    // Main month days
    for ($i = 1; $i <= $currMonthInfo['daysInMonth']; $i++) {
      $style = $this->computeDayStyle($holidayMap[$i] ?? 1, $weekdayGrid['wday' . $i], $currMonth, $currYear, $i, $currDate, $todayBorderStyle);
      if ($style !== '') {
        $dayStyles[$i] = $style;
      }
    }

    // Next month first 15 days
    $nextMonthNum = $nextMonth > 12 ? 1 : $nextMonth;
    $nextYearNum  = $nextMonth > 12 ? $currYear + 1 : $nextYear;

    for ($i = 1; $i <= 15; $i++) {
      $style = $this->computeDayStyle($nextHolidayMap[$i] ?? 1, $nextWeekdayGrid['wday' . $i], $nextMonthNum, $nextYearNum, $i, $currDate, $todayBorderStyle);
      if ($style !== '') {
        $dayStyles['next_' . $i] = $style;
      }
    }
    return $dayStyles;
  }

  //---------------------------------------------------------------------------
  /**
   * Compute the CSS style string for a single day cell.
   *
   * @param int    $holidayId Holiday ID for this day (1 = Business Day / no override)
   * @param int    $weekday   ISO weekday (1=Mon..7=Sun)
   * @param int    $monthNum
   * @param int    $yearNum
   * @param int    $day
   * @param string $currDate         Y-m-d
   * @param string $todayBorderStyle CSS border declaration
   *
   * @return string
   */
  private function computeDayStyle(int $holidayId, int $weekday, int $monthNum, int $yearNum, int $day, string $currDate, string $todayBorderStyle): string {
    $color   = '';
    $bgcolor = '';
    $border  = '';

    if ($holidayId !== 1 && isset($this->holidayColorsCache[$holidayId])) {
      if ($this->holidayModel->keepWeekendColor((string) $holidayId) && ($weekday == 6 || $weekday == 7)) {
        $wc      = $this->weekendColors[$weekday];
        $color   = 'color:#' . $wc['color'] . ';';
        $bgcolor = 'background-color:#' . $wc['bgcolor'] . ';';
      }
      else {
        $color   = 'color:#' . $this->holidayColorsCache[$holidayId]['color'] . ';';
        $bgcolor = 'background-color:#' . $this->holidayColorsCache[$holidayId]['bgcolor'] . ';';
      }
    }
    elseif ($weekday == 6 || $weekday == 7) {
      $wc      = $this->weekendColors[$weekday];
      $color   = 'color:#' . $wc['color'] . ';';
      $bgcolor = 'background-color:#' . $wc['bgcolor'] . ';';
    }

    if (date('Y-m-d', (int) mktime(0, 0, 0, $monthNum, $day, $yearNum)) == $currDate) {
      $border = $todayBorderStyle;
    }

    return $color . $bgcolor . $border;
  }

  //---------------------------------------------------------------------------
  /**
   * Compute global (header) daynotes for a single month.
   *
   * @param string $year
   * @param string $month
   * @param int    $daysInMonth
   * @param string $regionId
   *
   * @return array<int, array{color: string, colorHex: string, note: string}>
   */
  private function computeHeaderDaynotes(string $year, string $month, int $daysInMonth, string $regionId): array {
    $headerDaynotes = [];
    $dnColors       = [
      'info'    => '#0dcaf0',
      'success' => '#198754',
      'warning' => '#ffc107',
      'danger'  => '#dc3545',
    ];

    for ($i = 1; $i <= $daysInMonth; $i++) {
      if ($note = $this->daynote($year, $month, $i, 'all', $regionId)) {
        $c                  = $note['color'];
        $hex                = $dnColors[$c] ?? ((strpos($c, '#') === 0) ? $c : '#' . $c);
        $headerDaynotes[$i] = [
          'color'    => $c,
          'colorHex' => $hex,
          'note'     => $note['daynote']
        ];
      }
    }
    return $headerDaynotes;
  }

  //---------------------------------------------------------------------------
  /**
   * Compute global (header) daynotes for a split-month entry.
   *
   * @param string $year
   * @param string $month
   * @param int    $daysInCurrMonth
   * @param int    $nextYear
   * @param int    $nextMonth
   * @param string $regionId
   *
   * @return array<int|string, array{color: string, colorHex: string, note: string}>
   */
  private function computeSplitHeaderDaynotes(string $year, string $month, int $daysInCurrMonth, int $nextYear, int $nextMonth, string $regionId): array {
    $headerDaynotes = $this->computeHeaderDaynotes($year, $month, $daysInCurrMonth, $regionId);

    $nextMonthNum = $nextMonth > 12 ? 1 : $nextMonth;
    $nextYearNum  = $nextMonth > 12 ? intval($year) + 1 : $nextYear;
    $dnColors     = [
      'info'    => '#0dcaf0',
      'success' => '#198754',
      'warning' => '#ffc107',
      'danger'  => '#dc3545',
    ];

    for ($i = 1; $i <= 15; $i++) {
      if ($note = $this->daynote((string) $nextYearNum, sprintf("%02d", $nextMonthNum), $i, 'all', $regionId)) {
        $c                            = $note['color'];
        $hex                          = $dnColors[$c] ?? ((strpos($c, '#') === 0) ? $c : '#' . $c);
        $headerDaynotes['next_' . $i] = [
          'color'    => $c,
          'colorHex' => $hex,
          'note'     => $note['daynote']
        ];
      }
    }
    return $headerDaynotes;
  }

  //---------------------------------------------------------------------------
  /**
   * Prepare data for a single day in a user row.
   *
   * @param string               $username
   * @param int                  $day
   * @param string               $year
   * @param string               $month
   * @param string               $gridStyle
   * @param string[]             $trustedRoles
   * @param string               $currDate
   * @param array<string, mixed> $viewData
   * @param string               $regionid
   * @param int                  $absId    Absence ID assigned to this user/day, 0 = none
   * @param int                  $pendingAbsId Absence type of an open request for this user/day, 0 = none
   *
   * @return array<string, mixed>
   */
  private function prepareDayData(
    string $username,
    int    $day,
    string $year,
    string $month,
    string $gridStyle,
    array  $trustedRoles,
    string $currDate,
    array  $viewData,
    string $regionid,
    int    $absId,
    int    $pendingAbsId = 0
  ): array {
    // Same as date('Y-m-d', (int) mktime(...)) for the valid dates passed here, without the calls per cell
    $loopDate = sprintf('%04d-%02d-%02d', (int) $year, (int) $month, $day);

    $dayData = [
      'day'               => $day,
      'style'             => $gridStyle,
      'icon'              => null,
      'tooltip'           => null,
      'isAbsent'          => false,
      'countsAsPresent'   => false,
      'hasDaynote'        => false,
      'daynoteTooltip'    => null,
      'daynoteColor'      => null,
      'birthdayIndicator' => false,
      'regionalHoliday'   => false,
      'isPending'         => false
    ];

    if ($absId) {
      $absAttrs                   = $this->getAbsenceAttrs((string) $absId);
      $dayData['isAbsent']        = true;
      $dayData['countsAsPresent'] = $absAttrs['countsAsPresent'];

      $allowed = true;
      if ($absAttrs['isConfidential']) {
        if (!in_array($this->getLoggedInRole(), $trustedRoles) && !$this->userLoggedIn->is_system && $this->userLoggedIn->username !== $username) {
          $allowed = false;
        }
      }

      if ($allowed) {
        if (!$viewData['absfilter'] || $absId == $viewData['absid']) {
          $color             = 'color: #' . $absAttrs['color'] . ';';
          $bgcolor           = $absAttrs['bgTrans'] ? '' : 'background-color: #' . $absAttrs['bgColor'] . ';';
          $dayData['style'] .= $color . $bgcolor;

          if ($this->configModel->read('symbolAsIcon')) {
            $dayData['icon'] = $absAttrs['symbol'];
          }
          else {
            $dayData['icon'] = '<span class="' . $absAttrs['icon'] . '"></span>';
          }

          $taken = '';
          if ($this->allConfig['showTooltipCount']) {
            $cacheKey = $username . '|' . $year . '|' . $month . '|' . $absId;
            if (!isset($this->tooltipCountCache[$cacheKey])) {
              $countFrom   = $year . $month . '01';
              $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);
              $countTo     = $year . $month . $daysInMonth;
              $takenMonth  = $this->absenceService->countAbsence($username, (string) $absId, $countFrom, $countTo, true, false);

              $countFromYear = $year . '0101';
              $countToYear   = $year . '1231';
              $takenYear     = $this->absenceService->countAbsence($username, (string) $absId, $countFromYear, $countToYear, true, false);

              $this->tooltipCountCache[$cacheKey] = ' (' . $takenMonth . '/' . $takenYear . ')';
            }
            $taken = $this->tooltipCountCache[$cacheKey];
          }
          $dayData['tooltip'] = $absAttrs['name'] . $taken;
        }
        else {
          $dayData['style']  .= 'color: #d5d5d5;background-color: #d5d5d5;';
          $dayData['tooltip'] = $this->LANG['cal_tt_anotherabsence'];
        }
      }
      else {
        $dayData['style']  .= 'color: #d5d5d5;background-color: #d5d5d5;';
        $dayData['tooltip'] = $this->LANG['cal_tt_absent'];
      }
    }
    elseif ($pendingAbsId && $this->pendingVisible($pendingAbsId, $username, $trustedRoles, $viewData)) {
      // An open request: the absence type in its colors, hatched, and not counted as absent
      $absAttrs           = $this->getAbsenceAttrs((string) $pendingAbsId);
      $bgcolor            = $absAttrs['bgTrans'] ? '' : 'background-color: #' . $absAttrs['bgColor'] . ';';
      $dayData['style']  .= 'color: #' . $absAttrs['color'] . ';' . $bgcolor . self::PENDING_STYLE;
      $dayData['icon']    = $this->configModel->read('symbolAsIcon') ? $absAttrs['symbol'] : '<span class="' . $absAttrs['icon'] . '"></span>';
      $dayData['tooltip'] = str_replace('%1%', $absAttrs['name'], $this->LANG['cal_tt_pending']);
      $dayData['isPending'] = true;
    }
    else {
      if ($loopDate < $currDate && $viewData['pastDayColor']) {
        $dayData['style'] .= "background-color:#" . $viewData['pastDayColor'] . ";";
      }
    }

    // Daynote
    if ($note = $this->daynote($year, $month, $day, $username, $regionid)) {
      $allowed = true;
      if ($note['confidential']) {
        if (!in_array($this->getLoggedInRole(), $trustedRoles) && $this->userLoggedIn->username !== $username && !$this->userLoggedIn->is_system) {
          $allowed = false;
        }
      }
      if ($allowed) {
        $dayData['hasDaynote']     = true;
        $dayData['daynoteTooltip'] = $note['daynote'];
        $dayData['daynoteColor']   = $note['color'];
      }
    }

    // Regional Holiday border
    if ($viewData['regionalHolidays']) {
      if (!isset($this->userRegionCache[$username])) {
        $this->userRegionCache[$username] = $this->userOptionModel->read($username, 'region') ?: '1';
      }
      $userRegion = $this->userRegionCache[$username];
      if ($userRegion != $regionid) {
        $rHolidayMap = $this->getRegionHolidayMap($year, $month, $userRegion);
        if (($rHolidayMap[$day] ?? 1) !== 1) {
          $dayData['style'] .= 'border: 2px solid #' . $viewData['regionalHolidaysColor'] . ' !important;';
        }
      }
    }

    return $dayData;
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the overlay of an open request may be shown to the logged-in user:
   * under the same rules as an absence (confidential types only for trusted
   * roles, the user and system admins), except that nothing at all is shown
   * to the others, not even a grey cell (Q18). With the absence filter on, only
   * requests of the filtered type are shown.
   *
   * @param int                  $absId        Absence type of the request
   * @param string               $username     The user the request is for
   * @param string[]             $trustedRoles Roles that may see confidential types
   * @param array<string, mixed> $viewData
   *
   * @return bool
   */
  private function pendingVisible(int $absId, string $username, array $trustedRoles, array $viewData): bool {
    if ($viewData['absfilter'] && $absId != $viewData['absid']) {
      return false;
    }
    if ($this->getAbsenceAttrs((string) $absId)['isConfidential']) {
      return in_array($this->getLoggedInRole(), $trustedRoles) || $this->userLoggedIn->is_system || $this->userLoggedIn->username === $username;
    }
    return true;
  }

  //---------------------------------------------------------------------------
  /**
   * Look up (and cache) the logged-in user's role. Called per day cell for
   * confidentiality checks, so it must not hit the database every time.
   */
  private function getLoggedInRole(): string {
    return $this->loggedInRole ??= $this->userModel->getRole($this->userLoggedIn->username);
  }

  //---------------------------------------------------------------------------
  /**
   * Look up (and cache) an absence type's display/behavior attributes.
   *
   * The absence catalog is small and static for the duration of a request,
   * but this is looked up once per user per day in prepareDayData(), so
   * without caching the same $absId gets re-queried repeatedly.
   *
   * @param string $absId
   *
   * @return array{countsAsPresent: bool, isConfidential: bool, color: string, bgTrans: bool, bgColor: string, symbol: string, icon: string, name: string}
   */
  private function getAbsenceAttrs(string $absId): array {
    if (!isset($this->absenceCache[$absId])) {
      $this->absenceCache[$absId] = [
        'countsAsPresent' => (bool) $this->absenceModel->getCountsAsPresent($absId),
        'isConfidential'  => (bool) $this->absenceModel->isConfidential($absId),
        'color'           => $this->absenceModel->getColor($absId),
        'bgTrans'         => (bool) $this->absenceModel->getBgTrans($absId),
        'bgColor'         => $this->absenceModel->getBgColor($absId),
        'symbol'          => $this->absenceModel->getSymbol($absId),
        'icon'            => $this->absenceModel->getIcon($absId),
        'name'            => $this->absenceModel->getName($absId),
      ];
    }
    return $this->absenceCache[$absId];
  }

  //---------------------------------------------------------------------------
  /**
   * Load (and cache) a region's holiday map for a given month. Used for regional-holiday lookups.
   *
   * @param string     $year
   * @param string     $month
   * @param string|int $region
   *
   * @return array<int, int> [day => holidayId]
   */
  private function getRegionHolidayMap(string $year, string $month, string|int $region): array {
    $key = $year . $month . (string) $region;
    if (!isset($this->regionHolidayMaps[$key])) {
      $this->regionHolidayMaps[$key] = $this->calendarDayModel->getMonthMap($year, $month, (string) $region);
    }
    return $this->regionHolidayMaps[$key];
  }

  //---------------------------------------------------------------------------
  /**
   * Build the today-border CSS declaration from app config.
   */
  private function todayBorderStyle(): string {
    return 'border-left: ' . $this->allConfig['todayBorderSize'] . 'px solid #' . $this->allConfig['todayBorderColor'] . ';border-right: ' . $this->allConfig['todayBorderSize'] . 'px solid #' . $this->allConfig['todayBorderColor'] . ';';
  }
}
