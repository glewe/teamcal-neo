<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\LicenseModel;

/**
 * Log Controller
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 */
class LogController extends BaseController
{
  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * @return void
   */
  public function execute(): void {

    if (!isAllowed($this->CONF['controllers']['log']->permission)) {
      $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_not_allowed_subject'], $this->LANG['alert_not_allowed_text'], $this->LANG['alert_not_allowed_help']);
      return;
    }

    if (isset($_GET['method']) && $_GET['method'] === 'getStats') {
      $this->handleAjaxStats();
      return;
    }

    if (isset($_GET['method']) && $_GET['method'] === 'events') {
      $this->eventsJson(); // sends the JSON and exits
    }

    // Check License
    $alertData        = [];
    $showAlert        = false;
    $licExpiryWarning = (int) $this->allConfig['licExpiryWarning'];
    $LIC              = new LicenseModel();
    $LIC->check($alertData, $showAlert, (int) $licExpiryWarning, $this->LANG);

    $viewData               = [];
    $viewData['pageHelp']   = $this->allConfig['pageHelp'];
    $viewData['showAlerts'] = $this->allConfig['showAlerts'];

    $viewData['logPeriod']      = '';
    $viewData['logSearchUser']  = '';
    $viewData['logSearchEvent'] = '';
    $sort                       = "DESC";
    if (isset($_GET['sort']) && strtoupper($_GET['sort']) == "ASC") {
      $sort = "ASC";
    }
    $eventsPerPage = 50;
    $currentPage   = 1;
    if (isset($_GET['page'])) {
      $currentPage = intval(sanitizeParam($_GET['page']));
    }

    $logToday = dateInfo(date("Y"), date("m"), date("d"));
    $this->configModel->save("logto", $logToday['ISO'] . ' 23:59:59.999999');

    $logtypes = [
      'Absence',
      'Calendar',
      'CalendarOptions',
      'Config',
      'Database',
      'Daynote',
      'Group',
      'Import',
      'Login',
      'Log',
      'Message',
      'Month',
      'Pattern',
      'Permission',
      'Region',
      'Registration',
      'Role',
      'Upload',
      'User'
    ];

    $inputAlert = [];
    $alertData  = [];
    $showAlert  = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
      $_POST = sanitize($_POST);

      if (!$this->validCsrfToken()) {
        $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_csrf_invalid_subject'], $this->LANG['alert_csrf_invalid_text'], $this->LANG['alert_csrf_invalid_help']);
        return;
      }

      if (isset($_POST['btn_filter'])) {
        $this->handleRefresh($logToday, $showAlert, $alertData, $viewData);
      }
      elseif (isset($_POST['btn_reset'])) {
        $this->handleReset($logToday, $showAlert, $alertData);
      }
      elseif (isset($_POST['btn_clear'])) {
        $this->handleClear($logToday, $showAlert, $alertData);
      }
      elseif (isset($_POST['btn_logSave'])) {
        $this->handleSave($logtypes, $showAlert, $alertData);
      }
      elseif (isset($_POST['btn_statsFilter'])) {
        $this->handleStatsFilter($showAlert, $alertData);
      }

      if (isset($_SESSION)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
      }
    }

    $viewData['alertData'] = $alertData;
    $viewData['showAlert'] = $showAlert;

    $periodFrom = $this->allConfig['logfrom'];
    $periodTo   = $this->allConfig['logto'];
    $logPeriod  = $this->allConfig['logperiod'];

    $filter  = $this->eventFilter();
    $logType = $filter['type'];

    // Show the saved search terms in the filter fields
    if ($viewData['logSearchUser'] === '') {
      $viewData['logSearchUser'] = trim($filter['user'], '%');
    }
    if ($viewData['logSearchEvent'] === '') {
      $viewData['logSearchEvent'] = trim($filter['event'], '%');
    }

    // The events themselves are loaded page by page by the table (eventsJson())
    $viewData['types']         = $logtypes;
    $viewData['logperiod']     = $logPeriod;
    $viewData['logfrom']       = substr($periodFrom, 0, 10);
    $viewData['logto']         = substr($periodTo, 0, 10);
    $viewData['logtype']       = $logType;
    $viewData['numEvents']     = $this->logModel->countEvents($filter, $this->shownTypes());
    $viewData['eventsPerPage'] = $eventsPerPage;
    $viewData['sort']          = $sort;
    if ($viewData['numEvents']) {
      $viewData['numPages'] = ceil($viewData['numEvents'] / $viewData['eventsPerPage']);
    }
    else {
      $viewData['numPages'] = 0;
    }
    $viewData['currentPage'] = $currentPage;

    //
    // Prepare statistics data
    //
    $statsTimeframe = 'last_week';
    if (isset($_POST['sel_statsTimeframe'])) {
      $statsTimeframe = $_POST['sel_statsTimeframe'];
    }
    elseif (isset($this->allConfig['statsTimeframe'])) {
      $statsTimeframe = $this->allConfig['statsTimeframe'];
    }

    $statsTypes = [];
    if (isset($_POST['chk_statsTypes'])) {
      $statsTypes = $_POST['chk_statsTypes'];
    }
    elseif (isset($this->allConfig['statsTypes'])) {
      $statsTypesStr = $this->allConfig['statsTypes'];
      if (!empty($statsTypesStr)) {
        $statsTypes = explode(',', $statsTypesStr);
      }
    }

    //
    // Calculate date range based on timeframe
    //
    $statsRange = $this->getStatsRange($statsTimeframe);
    $statsFrom = $statsRange['from'];
    $statsTo = $statsRange['to'];

    //
    // Get statistics data
    //
    $statsData = [];
    if (!empty($statsTypes)) {
      $statsData = $this->logModel->getStatistics($statsFrom, $statsTo, $statsTypes, $statsRange['granularity']);
    }

    $viewData['statsTimeframe'] = $statsTimeframe;
    $viewData['statsTypes'] = $statsTypes;
    $viewData['statsData'] = json_encode($statsData);

    $this->render('log', $viewData);
  }

  //---------------------------------------------------------------------------
  /**
   * Refreshes the log filter settings.
   *
   * @param array<string, string> $logToday  Array containing today's date info
   * @param bool                 $showAlert Reference to show alert flag
   * @param array<string, mixed> $alertData Reference to alert data array
   * @param array<string, mixed> $viewData  Reference to view data array
   *
   * @return void
   */
  private function handleRefresh(array $logToday, bool &$showAlert, array &$alertData, array &$viewData): void {
    $refreshBatchConfigs = [];
    switch ($_POST['sel_logPeriod']) {
      case "curr_month":
        $refreshBatchConfigs["logperiod"] = "curr_month";
        $refreshBatchConfigs["logfrom"] = $logToday['firstOfMonth'] . ' 00:00:00.000000';
        $refreshBatchConfigs["logto"] = $logToday['lastOfMonth'] . ' 23:59:59.999999';
        break;
      case "curr_quarter":
        $refreshBatchConfigs["logperiod"] = "curr_quarter";
        $refreshBatchConfigs["logfrom"] = $logToday['firstOfQuarter'] . ' 00:00:00.000000';
        $refreshBatchConfigs["logto"] = $logToday['lastOfQuarter'] . ' 23:59:59.999999';
        break;
      case "curr_half":
        $refreshBatchConfigs["logperiod"] = "curr_half";
        $refreshBatchConfigs["logfrom"] = $logToday['firstOfHalf'] . ' 00:00:00.000000';
        $refreshBatchConfigs["logto"] = $logToday['lastOfHalf'] . ' 23:59:59.999999';
        break;
      case "curr_year":
        $refreshBatchConfigs["logperiod"] = "curr_year";
        $refreshBatchConfigs["logfrom"] = $logToday['firstOfYear'] . ' 00:00:00.000000';
        $refreshBatchConfigs["logto"] = $logToday['lastOfYear'] . ' 23:59:59.999999';
        break;
      case "curr_all":
        $refreshBatchConfigs["logperiod"] = "curr_all";
        $refreshBatchConfigs["logfrom"] = '2004-01-01 00:00:00.000000';
        $refreshBatchConfigs["logto"] = $logToday['ISO'] . ' 23:59:59.999999';
        break;
      case "custom":
      default:
        $viewData['logPeriod'] = 'custom';
        $refreshBatchConfigs["logperiod"] = "custom";
        if (!isset($_POST['txt_logPeriodFrom']) || !isset($_POST['txt_logPeriodTo']) || !strlen($_POST['txt_logPeriodFrom']) || !strlen($_POST['txt_logPeriodTo'])) {
          $showAlert            = true;
          $alertData['type']    = 'danger';
          $alertData['title']   = $this->LANG['alert_danger_title'];
          $alertData['subject'] = $this->LANG['alert_input_validation_subject'];
          $alertData['text']    = $this->LANG['alert_log_date_missing_text'];
          $alertData['help']    = $this->LANG['alert_log_date_missing_help'];
        }
        elseif (!preg_match("/(\d{4})-(\d{2})-(\d{2})/", $_POST['txt_logPeriodFrom']) || !preg_match("/(\d{4})-(\d{2})-(\d{2})/", $_POST['txt_logPeriodTo'])) {
          $showAlert            = true;
          $alertData['type']    = 'danger';
          $alertData['title']   = $this->LANG['alert_danger_title'];
          $alertData['subject'] = $this->LANG['alert_input_validation_subject'];
          $alertData['text']    = $this->LANG['alert_date_format_text'];
          $alertData['help']    = $this->LANG['alert_date_format_help'];
        }
        elseif ($_POST['txt_logPeriodFrom'] > $_POST['txt_logPeriodTo']) {
          $showAlert            = true;
          $alertData['type']    = 'danger';
          $alertData['title']   = $this->LANG['alert_danger_title'];
          $alertData['subject'] = $this->LANG['alert_input_validation_subject'];
          $alertData['text']    = $this->LANG['alert_date_endbeforestart_text'];
          $alertData['help']    = $this->LANG['alert_date_endbeforestart_help'];
        }
        else {
          $refreshBatchConfigs["logfrom"] = $_POST['txt_logPeriodFrom'] . ' 00:00:00.000000';
          $refreshBatchConfigs["logto"]   = $_POST['txt_logPeriodTo'] . ' 23:59:59.999999';
        }
        break;
    }

    $refreshBatchConfigs["logtype"] = $_POST['sel_logType'];

    // An empty search field clears that search
    if (isset($_POST['txt_logSearchUser']) && strlen($_POST['txt_logSearchUser'])) {
      $viewData['logSearchUser']            = sanitizeParam($_POST['txt_logSearchUser']);
      $refreshBatchConfigs["logsearchuser"] = '%' . $viewData['logSearchUser'] . '%';
    }
    else {
      $refreshBatchConfigs["logsearchuser"] = '%';
    }

    if (isset($_POST['txt_logSearchEvent']) && strlen($_POST['txt_logSearchEvent'])) {
      $viewData['logSearchEvent']            = sanitizeParam($_POST['txt_logSearchEvent']);
      $refreshBatchConfigs["logsearchevent"] = '%' . $viewData['logSearchEvent'] . '%';
    }
    else {
      $refreshBatchConfigs["logsearchevent"] = '%';
    }

    $this->configModel->saveBatch($refreshBatchConfigs);
    $this->_instances['allConfig'] = array_merge($this->allConfig, $refreshBatchConfigs);
  }

  //---------------------------------------------------------------------------
  /**
   * Saves the log settings.
   *
   * @param string[]             $logtypes  Array of log types
   * @param bool                 $showAlert Reference to show alert flag
   * @param array<string, mixed> $alertData Reference to alert data array
   *
   * @return void
   */
  private function handleSave(array $logtypes, bool &$showAlert, array &$alertData): void {
    $newConfig = [];
    foreach ($logtypes as $lt) {
      $newConfig["log" . $lt]       = (isset($_POST['chk_log' . $lt]) && $_POST['chk_log' . $lt]) ? "1" : "0";
      $newConfig["logfilter" . $lt] = (isset($_POST['chk_logfilter' . $lt]) && $_POST['chk_logfilter' . $lt]) ? "1" : "0";
      $newConfig["logcolor" . $lt]  = !empty($_POST['opt_logcolor' . $lt]) ? $_POST['opt_logcolor' . $lt] : "default";
    }
    $this->configModel->saveBatch($newConfig);
    $this->logModel->logEvent("logLog", $this->userLoggedIn->username, "log_log_updated");
    header("Location: index.php?action=log");
    die();
  }

  //---------------------------------------------------------------------------
  /**
   * Resolves the log period from POST data.
   *
   * Returns ['from' => ..., 'to' => ...] derived from the form values so that
   * delete operations always use what the user sees, not stale saved config.
   *
   * @param array<string, string> $logToday Array containing today's date info
   *
   * @return array{from: string, to: string}
   */
  private function resolvePeriodFromPost(array $logToday): array {
    switch ($_POST['sel_logPeriod'] ?? '') {
      case "curr_month":
        return ['from' => $logToday['firstOfMonth'] . ' 00:00:00.000000', 'to' => $logToday['lastOfMonth'] . ' 23:59:59.999999'];
      case "curr_quarter":
        return ['from' => $logToday['firstOfQuarter'] . ' 00:00:00.000000', 'to' => $logToday['lastOfQuarter'] . ' 23:59:59.999999'];
      case "curr_half":
        return ['from' => $logToday['firstOfHalf'] . ' 00:00:00.000000', 'to' => $logToday['lastOfHalf'] . ' 23:59:59.999999'];
      case "curr_year":
        return ['from' => $logToday['firstOfYear'] . ' 00:00:00.000000', 'to' => $logToday['lastOfYear'] . ' 23:59:59.999999'];
      case "curr_all":
        return ['from' => '2004-01-01 00:00:00.000000', 'to' => $logToday['ISO'] . ' 23:59:59.999999'];
      case "custom":
        if (!empty($_POST['txt_logPeriodFrom']) && !empty($_POST['txt_logPeriodTo'])) {
          return ['from' => $_POST['txt_logPeriodFrom'] . ' 00:00:00.000000', 'to' => $_POST['txt_logPeriodTo'] . ' 23:59:59.999999'];
        }
        // Fall through to saved config if dates are missing
    }
    return ['from' => $this->allConfig['logfrom'], 'to' => $this->allConfig['logto']];
  }

  //---------------------------------------------------------------------------
  /**
   * Clears the log entries within the selected period.
   *
   * @param array<string, string> $logToday  Array containing today's date info
   * @param bool                  $showAlert Reference to show alert flag
   * @param array<string, mixed>  $alertData Reference to alert data array
   *
   * @return void
   */
  private function handleClear(array $logToday, bool &$showAlert, array &$alertData): void {
    $period = $this->resolvePeriodFromPost($logToday);
    $this->logModel->delete($period['from'], $period['to']);
    $this->logModel->logEvent("logLog", $this->userLoggedIn->username, "log_log_cleared");
    header("Location: index.php?action=log");
    die();
  }

  //---------------------------------------------------------------------------
  /**
   * Resets the log filter settings to default.
   *
   * @param array<string, string> $logToday  Array containing today's date info
   * @param bool                 $showAlert Reference to show alert flag
   * @param array<string, mixed> $alertData Reference to alert data array
   *
   * @return void
   */
  private function handleReset(array $logToday, bool &$showAlert, array &$alertData): void {
    $resetBatchConfigs = [
      "logperiod"      => "curr_all",
      "logfrom"        => '2004-01-01 00:00:00.000000',
      "logto"          => $logToday['ISO'] . ' 23:59:59.999999',
      "logtype"        => "%",
      "logsearchuser"  => "%",
      "logsearchevent" => "%"
    ];
    $this->configModel->saveBatch($resetBatchConfigs);
    $this->logModel->logEvent("logLog", $this->userLoggedIn->username, "log_log_reset");
    header("Location: index.php?action=log");
    die();
  }

  //---------------------------------------------------------------------------
  /**
   * Handles statistics filter settings.
   *
   * @param bool                 $showAlert  Reference to show alert flag
   * @param array<string, mixed> $alertData  Reference to alert data array
   *
   * @return void
   */
  private function handleStatsFilter(bool &$showAlert, array &$alertData): void {
    $statsBatchConfigs = [];
    
    if (isset($_POST['sel_statsTimeframe'])) {
      $statsBatchConfigs['statsTimeframe'] = $_POST['sel_statsTimeframe'];
    }
    
    if (isset($_POST['chk_statsTypes']) && is_array($_POST['chk_statsTypes'])) {
      $statsBatchConfigs['statsTypes'] = implode(',', $_POST['chk_statsTypes']);
    }
    else {
      $statsBatchConfigs['statsTypes'] = '';
    }
    
    $this->configModel->saveBatch($statsBatchConfigs);
  }

  //---------------------------------------------------------------------------
  /**
   * Returns the date range and granularity for a given timeframe.
   *
   * @param string $statsTimeframe The timeframe identifier
   *
   * @return array<string, string> The start and end timestamps and granularity
   */
  private function getStatsRange(string $statsTimeframe): array {
    $statsFrom = '';
    $statsTo = date('Y-m-d') . ' 23:59:59';
    $granularity = 'day';

    switch ($statsTimeframe) {
      case 'last_day':
        // Today: from 00:00:00 today to 23:59:59 today
        $statsFrom = date('Y-m-d') . ' 00:00:00';
        $statsTo = date('Y-m-d') . ' 23:59:59';
        $granularity = 'hour';
        break;
      case 'last_week':
        // This Week: from Monday to Sunday
        $statsFrom = date('Y-m-d', (int) strtotime('monday this week')) . ' 00:00:00';
        $statsTo = date('Y-m-d', (int) strtotime('sunday this week')) . ' 23:59:59';
        break;
      case 'last_month':
        // This Month: from 1st to last day of current month
        $statsFrom = date('Y-m-01') . ' 00:00:00';
        $statsTo = date('Y-m-t') . ' 23:59:59';
        break;
      case 'last_year':
        // This Year: from Jan 1 to Dec 31 of current year
        $statsFrom = date('Y-01-01') . ' 00:00:00';
        $statsTo = date('Y-12-31') . ' 23:59:59';
        break;
      case 'last_quarter':
        // This Quarter: from 1st day of current quarter to last day of current quarter
        $logToday = dateInfo(date("Y"), date("m"), date("d"));
        $statsFrom = $logToday['firstOfQuarter'] . ' 00:00:00';
        $statsTo = $logToday['lastOfQuarter'] . ' 23:59:59';
        break;
      case 'overall':
        // Overall: from the earliest recorded entry to now
        $statsFrom = $this->logModel->getMinTimestamp();
        $statsTo = date('Y-m-d H:i:s');
        break;
      default:
        // Default to This Week
        $statsFrom = date('Y-m-d', (int) strtotime('monday this week')) . ' 00:00:00';
        $statsTo = date('Y-m-d', (int) strtotime('sunday this week')) . ' 23:59:59';
    }

    return ['from' => $statsFrom, 'to' => $statsTo, 'granularity' => $granularity];
  }

  //---------------------------------------------------------------------------
  /**
   * Handles AJAX request for statistics data.
   *
   * @return void
   */
  private function handleAjaxStats(): void {
    $statsTimeframe = sanitizeParam($_POST['timeframe'] ?? 'last_week');
    $statsTypes     = [];
    if (isset($_POST['types']) && is_array($_POST['types'])) {
      foreach ($_POST['types'] as $type) {
        $statsTypes[] = sanitizeParam($type);
      }
    }

    $statsRange = $this->getStatsRange($statsTimeframe);
    $statsData = $this->logModel->getStatistics($statsRange['from'], $statsRange['to'], $statsTypes, $statsRange['granularity']);

    header('Content-Type: application/json');
    echo json_encode($statsData);
    exit;
  }

  //---------------------------------------------------------------------------
  /**
   * The saved log filter (period, type, user and event search) as LIKE
   * patterns for LogModel.
   *
   * @return array{from: string, to: string, type: string, user: string, event: string}
   */
  private function eventFilter(): array {
    $value = fn(string $name): string => (isset($this->allConfig[$name]) && $this->allConfig[$name] != '') ? (string) $this->allConfig[$name] : '%';
    return [
      'from'  => (string) $this->allConfig['logfrom'],
      'to'    => (string) $this->allConfig['logto'],
      'type'  => $value('logtype'),
      'user'  => $value('logsearchuser'),
      'event' => $value('logsearchevent'),
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * The log types the settings tab marks as shown ("Show" checked), as
   * stored in the type column (e.g. 'logUser').
   *
   * @return string[]
   */
  private function shownTypes(): array {
    $types = [];
    foreach ($this->allConfig as $name => $shown) {
      if (str_starts_with((string) $name, 'logfilter') && $shown) {
        $types[] = 'log' . substr((string) $name, strlen('logfilter'));
      }
    }
    return $types;
  }

  //---------------------------------------------------------------------------
  /**
   * Server-side data for the log table (DataTables "serverSide" protocol):
   * one page of events with the table's search and order, so the page no
   * longer loads and renders the whole log.
   *
   * @return never
   */
  private function eventsJson(): never {
    $sort    = (isset($_GET['sort']) && strtoupper((string) $_GET['sort']) === 'ASC') ? 'ASC' : 'DESC';
    $start   = max(0, (int) ($_GET['start'] ?? 0));
    $length  = (int) ($_GET['length'] ?? 50);
    $length  = $length > 0 ? min($length, 1000) : 50;
    $search  = trim((string) ($_GET['search']['value'] ?? ''));
    $column  = (int) ($_GET['order'][0]['column'] ?? 0);
    $dir     = strtoupper((string) ($_GET['order'][0]['dir'] ?? 'asc')) === 'DESC' ? 'DESC' : 'ASC';
    $columns = [0 => 'timestamp', 1 => 'timestamp', 2 => 'type', 3 => 'user', 4 => 'ip', 5 => 'event'];
    $orderBy = $columns[$column] ?? 'timestamp';
    // Column 0 (#) numbers the events in the log's own order (newest first, or oldest first with sort=ASC)
    if ($column === 0) {
      $dir = $dir === 'ASC' ? $sort : ($sort === 'ASC' ? 'DESC' : 'ASC');
    }

    $filter   = $this->eventFilter();
    $types    = $this->shownTypes();
    $total    = $this->logModel->countEvents($filter, $types);
    $filtered = $search === '' ? $total : $this->logModel->countEvents($filter, $types, $search);
    $events   = $this->logModel->readEvents($filter, $types, $search, $orderBy, $dir, $start, $length);

    $e    = fn(mixed $s): string => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $rows = [];
    foreach ($events as $i => $event) {
      $typeKey = substr((string) $event['type'], 3);
      $number  = ($column === 0 && $dir !== $sort) ? $filtered - $start - $i : $start + $i + 1;
      $rows[]  = [
        'n'     => $number,
        'when'  => $e($event['timestamp']),
        'type'  => $e($typeKey),
        'user'  => '<a style="color: inherit;" href="index.php?action=viewprofile&amp;profile=' . $e($event['user']) . '" target="_blank">' . $e($event['user']) . '</a>',
        'ip'    => $e($event['ip']),
        'event' => (string) $event['event'], // stored as HTML, shown as before (|raw)
        'color' => $e($this->allConfig['logcolor' . $typeKey] ?? ''),
      ];
    }

    header('Content-Type: application/json');
    echo json_encode([
      'draw'            => (int) ($_GET['draw'] ?? 0),
      'recordsTotal'    => $total,
      'recordsFiltered' => $filtered,
      'data'            => $rows,
    ]);
    exit;
  }
}
