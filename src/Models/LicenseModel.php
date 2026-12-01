<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use DateTime;
use Exception;
use App\Core\Cache;

/**
 * LicenseModel
 *
 * This class provides methods and properties for license management.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 *
 * @phpstan-type LicenseResponse object{
 *   result?: string,
 *   message?: string,
 *   status?: string,
 *   product_ref?: string,
 *   license_key?: string,
 *   first_name?: string,
 *   last_name?: string,
 *   email?: string,
 *   company_name?: string,
 *   date_created?: string,
 *   date_renewed?: string,
 *   date_expiry?: string,
 *   registered_domains?: array<int, object{registered_domain?: string}>
 * }
 */
class LicenseModel
{
  /** Seconds a license server answer is reused (slm_check). */
  public const CHECK_TTL = 86400;

  /** Seconds a failed check is reused, so an unreachable server does not slow down every page. */
  public const CHECK_FAIL_TTL = 300;

  private PDO    $db;
  private ?Cache $checkCache     = null;
  private string $table          = '';
  private bool   $debugCurl      = false;
  private bool   $disableSSL     = false;
  private bool   $curlAvailable  = true;
  /** @var LicenseResponse|null */
  public ?object $details        = null;
  public string  $lastError      = '';

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO|null             $db   Database object
   * @param array<string, string>|null $conf Configuration array
   */
  public function __construct(?PDO $db = null, ?array $conf = null) {
    global $CONF, $dbModel;

    $this->db             = $db ?? $dbModel->db;
    $this->table          = $conf['db_table_config'] ?? $CONF['db_table_config'];
    $this->curlAvailable  = extension_loaded('curl');
    $this->load();
  }

  //---------------------------------------------------------------------------
  /**
   * Activates a license (and registers the domain the request is coming from).
   *
   * @return LicenseResponse|null
   */
  public function activate(): ?object {
    $parms    = [
      'slm_action'        => 'slm_activate',
      'secret_key'        => APP_LIC_KEY,
      'license_key'       => $this->readKey(),
      'registered_domain' => $_SERVER['SERVER_NAME'] ?? 'localhost',
      'item_reference'    => urlencode(APP_LIC_ITM),
    ];
    $response = $this->callAPI('GET', APP_LIC_SRV, $parms);
    $this->forgetCheck();
    $decoded = is_string($response) ? json_decode($response) : null;
    /** @var LicenseResponse|null $decoded */
    return is_object($decoded) ? $decoded : null;
  }

  //---------------------------------------------------------------------------
  /**
   * License server answer to slm_check for the current key, cached.
   *
   * The answer is cached for CHECK_TTL seconds per license key (a failed
   * request for CHECK_FAIL_TTL seconds), so pages do not wait for the license
   * server on every request. Activating, deactivating or saving a key clears
   * the cached answer.
   *
   * @return string|false Raw response body, or false if the request failed (lastError is set)
   */
  private function checkResponse(): string|false {
    $key   = $this->readKey();
    $cache = $this->checkCache();
    $id    = 'license_check_' . sha1(APP_LIC_SRV . '|' . $key);

    $cached = $cache?->get($id);
    if (is_array($cached) && array_key_exists('response', $cached)) {
      $this->lastError = (string) ($cached['error'] ?? '');
      $cachedResponse  = $cached['response'];
      if (is_string($cachedResponse) || $cachedResponse === false) {
        return $cachedResponse;
      }
    }

    $parms    = [
      'slm_action'  => 'slm_check',
      'secret_key'  => APP_LIC_KEY,
      'license_key' => $key,
    ];
    $response = $this->callAPI('GET', APP_LIC_SRV, $parms);
    $valid    = is_string($response) && json_decode($response) !== null;
    $cache?->set($id, ['response' => $response, 'error' => $this->lastError], $valid ? self::CHECK_TTL : self::CHECK_FAIL_TTL);
    return $response;
  }

  //---------------------------------------------------------------------------
  /**
   * Clears the cached license server answer, so the next check asks the server again.
   */
  public function forgetCheck(): void {
    $this->checkCache()?->flush();
  }

  //---------------------------------------------------------------------------
  /**
   * File cache for license server answers. Kept in its own folder, because
   * database writes flush the general application cache.
   */
  private function checkCache(): ?Cache {
    if ($this->checkCache === null && defined('WEBSITE_ROOT')) {
      $this->checkCache = new Cache(WEBSITE_ROOT . '/cache/license');
    }
    return $this->checkCache;
  }

  //---------------------------------------------------------------------------
  /**
   * API Call.
   *
   * @param string                          $method POST, PUT, GET, ...
   * @param non-empty-string                $url    API host URL
   * @param array<string, mixed>|string|false $data URL parameter: array("param" => "value") ==> index.php?param=value
   *
   * @return string|false Response body, or false if the request failed
   */
  public function callAPI(string $method, string $url, $data = false): string|false {
    $this->lastError = '';
    if (defined('APP_LIC_LOCAL')) {
      $local = constant('APP_LIC_LOCAL');
      return is_string($local) ? $local : (string) $local;
    }
    if (!$this->curlAvailable) {
      // The PHP cURL extension is not loaded. License calls would fatal otherwise.
      $this->lastError = 'PHP cURL extension not loaded';
      return false;
    }
    $curl = curl_init();
    switch (strtoupper($method)) {
      case "POST":
        curl_setopt($curl, CURLOPT_POST, true);
        if ($data) {
          curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        }
        break;

      case "PUT":
        curl_setopt($curl, CURLOPT_PUT, true);
        break;

      default: // Means also 'GET'
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'GET');
        if ($data && is_array($data)) {
          $url = sprintf("%s?%s", $url, http_build_query($data));
        }
    }

    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_USERAGENT, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.11; rv:43.0) Gecko/20100101 Firefox/43.0');

    // Don't rely on the host's php.ini having a CA bundle configured (common on
    // Windows/XAMPP-style installs) - ship our own and point cURL at it explicitly.
    $caBundle = WEBSITE_ROOT . '/resources/certs/cacert.pem';
    if (is_file($caBundle)) {
      curl_setopt($curl, CURLOPT_CAINFO, $caBundle);
    }

    if ($this->disableSSL) {
      curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
      curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    }

    $response = curl_exec($curl);

    if ($response === false) {
      $this->lastError = 'cURL error ' . curl_errno($curl) . ': ' . curl_error($curl);
      error_log('LicenseModel::callAPI ' . $this->lastError . ' (URL: ' . parse_url($url, PHP_URL_HOST) . ')');
    }

    if ($this->debugCurl) {
      echo '<pre>';
      echo "URL: " . $url . "\n";
      echo "Response: " . var_export($response, true) . "\n";
      echo "cURL Info: " . var_export(curl_getinfo($curl), true) . "\n";
      echo '</pre>';
    }

    if (!is_string($response)) {
      if ($response !== false) {
        $this->lastError = 'Unexpected cURL response type';
      }
      return false;
    }

    return $response;
  }

  //---------------------------------------------------------------------------
  /**
   * Checks the license against the license server and fills the alert array in
   * case of a problem. The alert array is used on pages to display messages.
   *
   * @param array<string, mixed> $alertData        Alert array. Passed by reference
   * @param bool                 $showAlert        Flag to show the alert message. Passed by reference
   * @param int                  $licExpiryWarning Number of license days left for showing the expiry warning. 0 = no warning.
   * @param array<string, string> $LANG             The language array. Passed by reference
   */
  public function check(array &$alertData, bool &$showAlert, int $licExpiryWarning, array $LANG): void {
    if (!$this->curlAvailable) {
      $alertData['type']    = 'danger';
      $alertData['title']   = $LANG['lic_curl_missing'] ?? 'PHP cURL extension missing';
      $alertData['subject'] = $LANG['lic_curl_missing_subject'] ?? 'A required PHP extension is not installed';
      $alertData['text']    = $LANG['lic_curl_missing_text'] ?? 'TeamCal Neo requires the PHP cURL extension to communicate with the license server.';
      $alertData['help']    = $LANG['lic_curl_missing_help'] ?? 'Install the php-curl package (e.g. "apt install php-curl") and restart your web server.';
      $showAlert            = true;
      return;
    }

    $response    = $this->checkResponse();
    $responseObj = is_string($response) ? json_decode($response) : null;

    if ($responseObj) {
      $this->details = $responseObj;
      switch ($this->status()) {
        case "blocked":
          $alertData['type'] = 'warning';
          $alertData['title'] = $LANG['lic_blocked'];
          $alertData['subject'] = $LANG['lic_blocked_subject'];
          $alertData['text'] = '';
          $alertData['help'] = $LANG['lic_blocked_help'];
          $showAlert = true;
          break;

        case "expired":
          $alertData['type'] = 'warning';
          $alertData['title'] = $LANG['lic_expired'];
          $alertData['subject'] = $LANG['lic_expired_subject'];
          $alertData['help'] = $LANG['lic_expired_help'];
          $showAlert = true;
          break;

        case "invalid":
          $alertData['type'] = 'danger';
          $alertData['title'] = $LANG['lic_invalid'];
          $alertData['subject'] = $LANG['lic_invalid_subject'];
          $alertData['text'] = $LANG['lic_invalid_text'];
          $alertData['help'] = $LANG['lic_invalid_help'];
          $showAlert = true;
          break;

        case "pending":
          $alertData['type'] = 'warning';
          $alertData['title'] = $LANG['lic_pending'];
          $alertData['subject'] = $LANG['lic_pending_subject'];
          $alertData['text'] = '';
          $alertData['help'] = $LANG['lic_pending_help'];
          $showAlert = true;
          break;

        case "unregistered":
          $alertData['type'] = 'warning';
          $alertData['title'] = $LANG['lic_unregistered'];
          $alertData['subject'] = $LANG['lic_unregistered_subject'];
          $alertData['text'] = '';
          $alertData['help'] = $LANG['lic_unregistered_help'];
          $showAlert = true;
          break;
      }

      if ($licExpiryWarning && !$showAlert) {
        $daysToExpiry = $this->daysToExpiry();
        if ($daysToExpiry <= $licExpiryWarning) {
          $alertData['type']    = 'warning';
          $alertData['title']   = $LANG['lic_expiringsoon'];
          $alertData['subject'] = sprintf($LANG['lic_expiringsoon_subject'], $daysToExpiry);
          $alertData['text']    = '';
          $alertData['help']    = $LANG['lic_expiringsoon_help'];
          $showAlert            = true;
        }
      }
    }
    else {
      if ($this->lastError === '') {
        if ($response === false) {
          // callAPI() didn't set a cURL error either - defensive fallback, shouldn't normally happen.
          $this->lastError = 'Connection to the license server failed';
        }
        elseif (trim($response) === '') {
          $this->lastError = 'License server returned an empty response';
        }
        else {
          // cURL succeeded but the body wasn't valid JSON - likely a proxy/firewall block page.
          $this->lastError = 'Unexpected (non-JSON) response from license server: ' . substr($response, 0, 200);
        }
      }

      $alertData['type']    = 'warning';
      $alertData['title']   = $LANG['lic_unavailable'];
      $alertData['subject'] = $LANG['lic_unavailable_subject'];
      $alertData['text']    = $LANG['lic_unavailable_text'];
      $alertData['help']    = $LANG['lic_unavailable_help'];
      $showAlert            = true;

      (new LogModel($this->db))->logEvent('logConfig', 'System', 'log_license_unavailable', $this->lastError);
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Deactivates a license (deregisters the domain the request is coming from).
   *
   * @return LicenseResponse|null
   */
  public function deactivate(): ?object {
    $parms    = [
      'slm_action'        => 'slm_deactivate',
      'secret_key'        => APP_LIC_KEY,
      'license_key'       => $this->readKey(),
      'registered_domain' => $_SERVER['SERVER_NAME'] ?? 'localhost',
      'item_reference'    => urlencode(APP_LIC_ITM),
    ];
    $response = $this->callAPI('GET', APP_LIC_SRV, $parms);
    $this->forgetCheck();
    $decoded = is_string($response) ? json_decode($response) : null;
    /** @var LicenseResponse|null $decoded */
    return is_object($decoded) ? $decoded : null;
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether the current domain is registered.
   *
   * @return bool
   */
  public function domainRegistered(): bool {
    if (!$this->readKey()) {
      return false;
    }
    if (!empty($this->details->registered_domains)) {
      $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
      foreach ($this->details->registered_domains ?? [] as $domain) {
        if (($domain->registered_domain ?? null) === $serverName) {
          return true;
        }
      }
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Returns the days until expiry.
   *
   * @return int
   */
  public function daysToExpiry(): int {
    if (!isset($this->details->date_expiry)) {
      return 0;
    }
    try {
      $todayDate    = new DateTime('now');
      $expiryDate   = new DateTime($this->details->date_expiry);
      $daysToExpiry = $todayDate->diff($expiryDate);
      return (int) $daysToExpiry->format('%R%a');
    } catch (Exception $e) {
      return 0;
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Loads the license information from license server.
   */
  public function load(): void {
    $response = $this->checkResponse();
    if (is_string($response)) {
      $this->details = json_decode($response);
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Read licensekey.
   *
   * @return string Value of the option or false if not found
   */
  public function readKey(): string {
    $query = $this->db->prepare("SELECT value FROM " . $this->table . " WHERE `name` = 'licKey';");
    if ($query->execute() && $row = $query->fetch()) {
      return (string) $row['value'];
    }
    return '';
  }

  //---------------------------------------------------------------------------
  /**
   * Save licensekey.
   *
   * @param string $value Licenskey
   *
   * @return bool
   */
  public function saveKey(string $value): bool {
    $query = $this->db->prepare("SELECT COUNT(*) FROM " . $this->table . " WHERE `name` = 'licKey'");
    if ($query->execute() && $query->fetchColumn()) {
      $query2 = $this->db->prepare("UPDATE " . $this->table . " SET value = :value WHERE name = 'licKey'");
    }
    else {
      $query2 = $this->db->prepare("INSERT INTO " . $this->table . " (`name`, `value`) VALUES ('licKey', :value)");
    }
    $query2->bindParam(':value', $value);
    $this->forgetCheck();
    return $query2->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Creates a form-group object based on input parameters.
   *
   * @param LicenseResponse|null $data        License server answer
   * @param bool                 $showDetails Show details
   *
   * @return string HTML
   */
  public function show(?object $data = null, bool $showDetails = false): string {
    global $LANG;

    $alert = [];

    if (!isset($data)) {
      $alert['type']    = 'warning';
      $alert['title']   = $LANG['lic_unavailable'];
      $alert['subject'] = $LANG['lic_unavailable_subject'];
      $alert['text']    = $LANG['lic_unavailable_text'];
      $alert['help']    = $LANG['lic_unavailable_help'];
      $details          = "";
    }
    elseif (isset($data->result) && $data->result === "error") {
      $alert['type']    = 'danger';
      $alert['title']   = $LANG['lic_invalid'];
      $alert['subject'] = $LANG['lic_invalid_subject'];
      $alert['text']    = $LANG['lic_invalid_text'];
      $alert['help']    = $LANG['lic_invalid_help'];
      $details          = "";
    }
    else {
      $domains = "";
      if (!empty($data->registered_domains) && is_array($data->registered_domains)) {
        foreach ($data->registered_domains as $domain) {
          $domains .= ($domain->registered_domain ?? '') . ', ';
        }
        $domains = substr($domains, 0, -2);
      }
      $daysleft = "";
      if ($daysToExpiry = $this->daysToExpiry()) {
        $daysleft = " (" . $daysToExpiry . " " . $LANG['lic_daysleft'] . ")";
      }

      $details  = "<div style=\"height:20px;\"></div>";
      $details .= "
        <table class=\"table table-hover\">
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_product'] . ":</th><td style=\"background-color: inherit;\">" . ($data->product_ref ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_key'] . ":</th><td style=\"background-color: inherit;\">" . ($data->license_key ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_name'] . ":</th><td style=\"background-color: inherit;\">" . ($data->first_name ?? '') . " " . ($data->last_name ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_email'] . ":</th><td style=\"background-color: inherit;\">" . ($data->email ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_company'] . ":</th><td style=\"background-color: inherit;\">" . ($data->company_name ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_date_created'] . ":</th><td style=\"background-color: inherit;\">" . ($data->date_created ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_date_renewed'] . ":</th><td style=\"background-color: inherit;\">" . ($data->date_renewed ?? '') . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_date_expiry'] . ":</th><td style=\"background-color: inherit;\">" . ($data->date_expiry ?? '') . $daysleft . "</td></tr>
          <tr><th style=\"background-color: inherit;\">" . $LANG['lic_registered_domains'] . ":</th><td style=\"background-color: inherit;\">" . $domains . "</td></tr>
        </table>";

      switch ($this->status()) {
        case "active":
          $title = $LANG['lic_active'];
          $alert['type'] = 'success';
          $alert['title'] = $title . '<span class="btn btn-' . $alert['type'] . ' btn-sm" style="margin-left:16px;">' . ucwords((string) ($data->status ?? '')) . '</span>';
          $alert['subject'] = $LANG['lic_active_subject'];
          $alert['text'] = '';
          $alert['help'] = '';
          break;

        case "expired":
          $title = $LANG['lic_expired'];
          $alert['type'] = 'warning';
          $alert['title'] = $title . '<span class="btn btn-' . $alert['type'] . ' btn-sm" style="margin-left:16px;">' . ucwords((string) ($data->status ?? '')) . '</span>';
          $alert['subject'] = $LANG['lic_expired_subject'];
          $alert['text'] = '';
          $alert['help'] = $LANG['lic_expired_help'];
          break;

        case "blocked":
          $alert['type'] = 'warning';
          $title = $LANG['lic_blocked'];
          $alert['title'] = $title . '<span class="btn btn-' . $alert['type'] . ' btn-sm" style="margin-left:16px;">' . ucwords((string) ($data->status ?? '')) . '</span>';
          $alert['subject'] = $LANG['lic_blocked_subject'];
          $alert['text'] = '';
          $alert['help'] = $LANG['lic_blocked_help'];
          break;

        case "pending":
          $alert['type'] = 'warning';
          $title = $LANG['lic_pending'];
          $alert['title'] = $title . '<span class="btn btn-' . $alert['type'] . ' btn-sm" style="margin-left:16px;">' . ucwords((string) ($data->status ?? '')) . '</span>';
          $alert['subject'] = $LANG['lic_pending_subject'];
          $alert['text'] = '';
          $alert['help'] = $LANG['lic_pending_help'];
          break;

        case "unregistered":
          $title = $LANG['lic_active'];
          $alert['type'] = 'warning';
          $alert['title'] = $title . '<span class="btn btn-' . $alert['type'] . ' btn-sm" style="margin-left:16px;">' . ucwords((string) ($data->status ?? '')) . '</span>';
          $alert['subject'] = $LANG['lic_active_unregistered_subject'];
          $alert['text'] = '';
          $alert['help'] = '';
          break;
      }
    }

    return '
            <div class="alert alert-dismissable alert-' . ($alert['type'] ?? 'info') . '">
              <button type="button" class="btn-close float-end" data-bs-dismiss="alert" title="' . $LANG['close_this_message'] . '"></button>
              <h4><strong>' . ($alert['title'] ?? '') . '</strong></h4>
              <hr>
              <p><strong>' . ($alert['subject'] ?? '') . '</strong></p>
              <p>' . ($alert['text'] ?? '') . '</p>
              ' . (isset($alert['help']) && strlen($alert['help']) ? "<p><i>" . $alert['help'] . "</i></p>" : "") . (($showDetails) ? $details : '') . '
            </div>';
  }

  //---------------------------------------------------------------------------
  /**
   * Get status.
   *
   * @return string  active/blocked/invalid/expired/pending/unregistered
   */
  public function status(): string {
    if (!isset($this->details) || (isset($this->details->result) && $this->details->result === 'error')) {
      return "invalid";
    }

    switch ($this->details->status ?? '') {
      case "active":
        if (!$this->domainRegistered()) {
          return 'unregistered';
        }
        return 'active';

      case "expired":
        return 'expired';

      case "blocked":
        return 'blocked';

      case "pending":
        return 'pending';

      default:
        return 'invalid';
    }
  }
}
