<?php
declare(strict_types=1);

/**
 * Index
 *
 * @author     George Lewe <george@lewe.com>
 * @copyright  Copyright (c) 2014-2024 by George Lewe
 * @link       https://www.lewe.com
 *
 * @package    TeamCal Neo
 * @subpackage Views
 * @since      3.0.0
 */

global $appLanguages;
global $LANG;

//-----------------------------------------------------------------------------
// COMPOSER AUTOLOADER
//
require_once __DIR__ . "/vendor/autoload.php";

//-----------------------------------------------------------------------------
// LOAD ENVIRONMENT VARIABLES
// This must happen before APP_ENV is read below.
//
if (file_exists(__DIR__ . '/.env')) {
  $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
  $dotenv->load();
}

//-----------------------------------------------------------------------------
// Set the application environment in you .env file.
// Set to 'production' for production or 'dev' for debugging.
// If you don't have a .env file, copy the .env.example file to .env and adjust the values.
// Note: This can be overridden by the 'productionMode' system setting in the database.
//
$envProductionMode = (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'production');
define('PRODUCTION_MODE', $envProductionMode);

//-----------------------------------------------------------------------------
// Request profiling (development only): APP_PROFILE=1 in .env adds query
// counts and timings to every response. See App\Core\Profiler.
//
if (($_ENV['APP_PROFILE'] ?? '') === '1') {
  App\Core\Profiler::enable($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
}

if (PRODUCTION_MODE) {
  error_reporting(0);
  ini_set('display_errors', '0');
}
else {
  error_reporting(E_ALL);
  ini_set('display_errors', '1');
}

//-----------------------------------------------------------------------------
// Check if a session already exists
//
if (session_status() === PHP_SESSION_NONE) {
  $cookieParams = session_get_cookie_params();
  $isSecure     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
  session_set_cookie_params([
    'lifetime' => $cookieParams['lifetime'],
    'path'     => $cookieParams['path'],
    'domain'   => $cookieParams['domain'],
    'secure'   => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax'
  ]);
  // Reject session ids the server did not create (session fixation)
  ini_set('session.use_strict_mode', '1');
  session_start();
}

//-----------------------------------------------------------------------------
// Generate a CSRF token
//
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

//-----------------------------------------------------------------------------
// DEFINES
//
define('VALID_ROOT', 1);
define('WEBSITE_ROOT', __DIR__);

//-----------------------------------------------------------------------------
/**
 * Stylesheet tag for the error pages below, which run before the configuration
 * (and with it BOOTSTRAP_VER) is loaded: the newest bundled Bootstrap.
 */
function errorPageStylesheet(): string {
  $files = glob(WEBSITE_ROOT . '/public/themes/bootstrap/*/css/bootstrap.min.css') ?: [];
  if ($files === []) {
    return '';
  }
  natsort($files);
  return '<link rel="stylesheet" href="public/themes/bootstrap/' . basename(dirname((string) end($files), 2)) . '/css/bootstrap.min.css">';
}

//-----------------------------------------------------------------------------
// CHECK REQUIRED PHP EXTENSIONS
// Fail fast with a clear message if a required PHP extension is missing.
// Without these, the application crashes deeper in the stack with an HTTP 500
// and no useful error for the administrator.
//
$requiredExtensions = ['curl', 'pdo', 'pdo_mysql', 'mbstring', 'json'];
$missingExtensions  = array_values(array_filter($requiredExtensions, static fn ($ext) => !extension_loaded($ext)));
if ($missingExtensions) {
  $missingList = '';
  foreach ($missingExtensions as $ext) {
    $missingList .= '<li><code>' . htmlspecialchars($ext, ENT_QUOTES, 'UTF-8') . '</code> (e.g. install via <code>apt install php-' . htmlspecialchars($ext, ENT_QUOTES, 'UTF-8') . '</code> on Debian/Ubuntu)</li>';
  }
  http_response_code(500);
  echo '
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <title>TeamCal Neo Error</title>
    <meta charset="utf-8">
    ' . errorPageStylesheet() . '
  </head>
  <body>
  <div class="container content" style="padding-left: 4px; padding-right: 4px;">
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
      <h2><strong>Application Error!</strong></h2>
      <hr>
      <h3>Required PHP extension(s) missing</h3>
      <p>TeamCal Neo requires the following PHP extension(s) which are not loaded on this server:</p>
      <ul>' . $missingList . '</ul>
      <p>After installing the missing extension(s), restart your web server (e.g. <code>systemctl restart apache2</code>) and reload this page.</p>
    </div>
  </div>
  </body>
  </html>';
  die();
}

//-----------------------------------------------------------------------------
// IMPORT MODELS
//
use App\Core\Container;
use App\Core\Request;
use App\Core\Router;

use App\Models\AbsenceDayModel;
use App\Models\AbsenceGroupModel;
use App\Models\AbsenceModel;
use App\Models\AbsenceRequestModel;
use App\Models\AllowanceModel;
use App\Models\AttachmentModel;
use App\Models\AvatarModel;
use App\Models\CalendarDayModel;
use App\Models\ConfigModel;
use App\Models\DaynoteModel;
use App\Models\DbModel;
use App\Models\GroupModel;
use App\Models\HolidayModel;
use App\Models\LogModel;
use App\Models\LoginModel;
use App\Models\MessageModel;
use App\Models\PermissionModel;
use App\Models\RegionModel;
use App\Models\RoleModel;
use App\Models\UserAttachmentModel;
use App\Models\UserGroupModel;
use App\Models\UserMessageModel;
use App\Models\UserModel;
use App\Models\UserOptionModel;

//-----------------------------------------------------------------------------
// LOAD CONFIG
//
require_once WEBSITE_ROOT . '/config/config.db.php';
require_once WEBSITE_ROOT . '/config/config.controller.php';
require_once WEBSITE_ROOT . '/config/config.permissions.php';
require_once WEBSITE_ROOT . '/config/config.app.php';
require_once WEBSITE_ROOT . '/src/Helpers/LanguageLoader.php';
global $CONF;

//-----------------------------------------------------------------------------
// HELPERS
//
require_once WEBSITE_ROOT . '/src/Helpers/global.helper.php';
require_once WEBSITE_ROOT . '/src/Helpers/notification.helper.php';
require_once WEBSITE_ROOT . '/src/Helpers/view.helper.php';
require_once WEBSITE_ROOT . '/src/Helpers/app.helper.php';


//-----------------------------------------------------------------------------
// CHECK INSTALLATION SCRIPT
//
if (file_exists('installation.php')) {
  // Found installation script: Redirect to it
  header("Location: installation.php");
  die();
}
elseif (!APP_INSTALLED) {
  // App not installed but Installation.php not found
  echo '
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <title>TeamCal Neo Error</title>
    <meta charset="utf-8">
    ' . errorPageStylesheet() . '
  </head>
  <body>
  <div class="container content" style="padding-left: 4px; padding-right: 4px;">
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
      <h2><strong>Application Error!</strong></h2>
      <hr>
      <h3>Installation script not found</h3>
      <p>The installation script "installation.php" does not exist in the root directory while "config/config.app.php" indicates that no installation has been performed yet.</p>
      <p>The application will not start until either one of the following has been resolved:</p>
      <ol>
        <li>Recover "installation.php" <i>(if the installation script has not been executed yet or was unsucessful)</i></li>
        <li>Set <code style="color: blue;">define[\'APP_INSTALLED\', "1"];</code> in "config/config.app.php" <i>(if the installation script has been executed and was successful)</i></li>
      </ol>
    </div>
  </div>
  </body>
  </html>';
  die();
}

//-----------------------------------------------------------------------------
// CLASS INSTANCES (Registered in Container)
//
$container = new Container();

// Configuration
$container->set('CONF', function () use ($CONF) {
  return $CONF;
});

$container->set('allConfig', function () {
  global $allConfig;
  return $allConfig;
});

$container->set('appLanguages', function () {
  global $appLanguages;
  return $appLanguages;
});

$container->set('logLanguages', function () {
  global $logLanguages;
  return $logLanguages;
});

$container->set('timezones', function () {
  global $timezones;
  return $timezones;
});

$container->set('appJqueryUIThemes', function () {
  global $appJqueryUIThemes;
  return $appJqueryUIThemes;
});

$container->set('faIcons', function () {
  global $faIcons;
  return $faIcons;
});

$container->set('alertData', function () {
  global $alertData;
  return $alertData;
});

$container->set('bsColors', function () {
  global $bsColors;
  return $bsColors;
});

$container->set('htmlData', function () {
  global $htmlData;
  return $htmlData;
});

$container->set('LANG', function () {
  global $LANG;
  return $LANG;
});

$container->set('TemplateEngine', function () {
  global $allConfig;
  $options = [
    // One folder per version and build: in production Twig does not check the template files
    // for changes, so after an upgrade the compiled templates of the old version would be served
    // if they were not deleted (the FTP account often cannot delete files written by PHP).
    'cache'       => WEBSITE_ROOT . '/temp/twig/' . preg_replace('/[^0-9A-Za-z.-]/', '', APP_VER . '-' . APP_BUILD),
    'debug'       => !PRODUCTION_MODE,
    'auto_reload' => !PRODUCTION_MODE,
  ];
  return new App\Core\TemplateEngine(WEBSITE_ROOT . '/views', $options);
});

// Services
$container->set('AbsenceService', function ($c) {
  $service = new App\Services\AbsenceService(
    $c->get('AbsenceModel'),
    $c->get('AbsenceDayModel'),
    $c->get('AllowanceModel'),
    $c->get('ConfigModel'),
    $c->get('GroupModel'),
    $c->get('HolidayModel'),
    $c->get('CalendarDayModel'),
    $c->get('UserGroupModel'),
    $c->get('UserModel'),
    $c->get('UserLoggedIn'),
    $c->get('LANG')
  );
  $service->setRequestService($c->get('AbsenceRequestService'));
  return $service;
});

$container->set('ApprovalService', function () {
  return new App\Services\ApprovalService();
});

$container->set('AbsenceRequestService', function ($c) use ($CONF) {
  $service = new App\Services\AbsenceRequestService(
    $c->get('DbModel')->db,
    $CONF,
    $c->get('AbsenceRequestModel'),
    $c->get('AbsenceDayModel'),
    $c->get('AbsenceModel'),
    $c->get('ConfigModel'),
    $c->get('GroupModel'),
    $c->get('PermissionModel'),
    $c->get('UserGroupModel'),
    $c->get('UserModel'),
    $c->get('ApprovalService')
  );

  // Log and emails of the state changes of requests
  $notifier = new App\Services\AbsenceRequestNotifier(
    $c->get('LogModel'),
    $c->get('ConfigModel'),
    $c->get('UserModel'),
    $c->get('AbsenceModel'),
    $service,
    static function (array $profiles, string $template, array $values, array $translated): bool {
      $error  = '';
      $markup = $translated === [] ? null : static function (string $language) use ($translated): array {
        $texts = mailRenderer()->texts($language);
        return array_map(static fn(string $key): string => (string) ($texts[$key] ?? ''), $translated);
      };
      return sendNotificationMails($profiles, $template, $values, 'logAbsence', 'absence request', $error, $markup);
    }
  );
  $service->setListener($notifier->handle(...));
  return $service;
});

$container->set('UserService', function ($c) {
  return new App\Services\UserService(
    $c->get('UserModel'),
    $c->get('UserGroupModel'),
    $c->get('UserOptionModel'),
    $c->get('AbsenceDayModel'),
    $c->get('DaynoteModel'),
    $c->get('AllowanceModel'),
    $c->get('UserMessageModel'),
    $c->get('LogModel'),
    $c->get('AbsenceGroupModel'),
    $c->get('AvatarModel')
  );
});

$container->set('CalendarMonthBuilderService', function ($c) {
  return new App\Services\CalendarMonthBuilderService(
    $c->get('AbsenceModel'),
    $c->get('AbsenceDayModel'),
    $c->get('CalendarDayModel'),
    $c->get('ConfigModel'),
    $c->get('DaynoteModel'),
    $c->get('HolidayModel'),
    $c->get('UserGroupModel'),
    $c->get('UserModel'),
    $c->get('UserLoggedIn'),
    $c->get('UserOptionModel'),
    $c->get('AbsenceService'),
    $c->get('allConfig'),
    $c->get('CONF'),
    $c->get('LANG'),
    $c->get('AllowanceModel'),
    $c->get('AbsenceRequestModel')
  );
});

$container->set('DashboardService', function ($c) {
  return new App\Services\DashboardService(
    $c->get('AbsenceModel'),
    $c->get('AbsenceDayModel'),
    $c->get('AllowanceModel'),
    $c->get('AbsenceService'),
    $c->get('CalendarDayModel'),
    $c->get('HolidayModel'),
    $c->get('RegionModel'),
    $c->get('UserModel'),
    $c->get('UserGroupModel'),
    $c->get('UserOptionModel'),
    $c->get('UserLoggedIn'),
    $c->get('allConfig'),
    $c->get('CONF'),
    $c->get('LANG'),
    null,
    $c->get('AbsenceRequestService')
  );
});

// Primary classes
$container->set('Request', function () {
  return new Request();
});

$container->set('DbModel', function ($c) use ($CONF) {
  $db = new DbModel($CONF['db_server'], $CONF['db_name'], $CONF['db_user'], $CONF['db_pass'], $CONF['db_port'] ?? null, $CONF['db_socket'] ?? null);
  if ($c->has('Cache')) {
    $db->setCache($c->get('Cache'));
  }
  return $db;
});

$container->set('Cache', function () {
  return new App\Core\Cache(WEBSITE_ROOT . '/cache');
});

$container->set('ConfigModel', function ($c) use ($CONF) {
  return new ConfigModel($CONF, $c->get('DbModel'), $c->get('Cache'));
});

// Secondary classes
$container->set('GroupModel', function ($c) use ($CONF) {
  return new GroupModel($c->get('DbModel')->db, $CONF);
});

$container->set('LoginModel', function ($c) use ($CONF) {
  return new LoginModel($c->get('ConfigModel'), $CONF);
});

$container->set('LogModel', function ($c) use ($CONF) {
  return new LogModel($c->get('DbModel')->db, $CONF, $c->get('ConfigModel'));
});

$container->set('MessageModel', function ($c) use ($CONF) {
  return new MessageModel($c->get('DbModel')->db, $CONF);
});

$container->set('PermissionModel', function ($c) use ($CONF) {
  return new PermissionModel($c->get('DbModel')->db, $CONF);
});

$container->set('RoleModel', function ($c) use ($CONF) {
  return new RoleModel($c->get('DbModel')->db, $CONF);
});

$container->set('UserModel', function ($c) use ($CONF) {
  return new UserModel($c->get('DbModel')->db, $CONF);
});

$container->set('UserGroupModel', function ($c) use ($CONF) {
  return new UserGroupModel($c->get('DbModel')->db, $CONF);
});

$container->set('UserLoggedIn', function ($c) use ($CONF) {
  return new UserModel($c->get('DbModel')->db, $CONF);
});

$container->set('UserMessageModel', function ($c) use ($CONF) {
  return new UserMessageModel($c->get('DbModel')->db, $CONF);
});

$container->set('UserOptionModel', function ($c) use ($CONF) {
  return new UserOptionModel($c->get('DbModel')->db, $CONF);
});

// Domain models
$container->set('AbsenceModel', function ($c) use ($CONF) {
  return new AbsenceModel($c->get('DbModel')->db, $CONF);
});

$container->set('AbsenceGroupModel', function ($c) use ($CONF) {
  return new AbsenceGroupModel($c->get('DbModel')->db, $CONF);
});

$container->set('AllowanceModel', function ($c) use ($CONF) {
  return new AllowanceModel($c->get('DbModel')->db, $CONF);
});

$container->set('DaynoteModel', function ($c) use ($CONF) {
  return new DaynoteModel($c->get('DbModel')->db, $CONF);
});

$container->set('HolidayModel', function ($c) use ($CONF) {
  return new HolidayModel($c->get('DbModel')->db, $CONF);
});

$container->set('CalendarDayModel', function ($c) use ($CONF) {
  return new CalendarDayModel($c->get('DbModel')->db, $CONF);
});

$container->set('RegionModel', function ($c) use ($CONF) {
  return new RegionModel($c->get('DbModel')->db, $CONF);
});

$container->set('AbsenceDayModel', function ($c) use ($CONF) {
  return new AbsenceDayModel($c->get('DbModel')->db, $CONF);
});

$container->set('AbsenceRequestModel', function ($c) use ($CONF) {
  return new AbsenceRequestModel($c->get('DbModel')->db, $CONF);
});

$container->set('AttachmentModel', function ($c) use ($CONF) {
  return new AttachmentModel($c->get('DbModel')->db, $CONF);
});

$container->set('UserAttachmentModel', function ($c) use ($CONF) {
  return new UserAttachmentModel($c->get('DbModel')->db, $CONF);
});

$container->set('AvatarModel', function () use ($CONF) {
  global $LANG;
  return new AvatarModel($LANG, $CONF);
});

// Retrieve instances for global legacy support (temporary)
$dbModel   = $container->get('DbModel');
$configModel    = $container->get('ConfigModel');
$groupModel    = $container->get('GroupModel');
$loginModel    = $container->get('LoginModel');
$logModel  = $container->get('LogModel');
$messageModel  = $container->get('MessageModel');
$permissionModel    = $container->get('PermissionModel');
$roleModel   = $container->get('RoleModel');
$userModel    = $container->get('UserModel');
$userGroupModel   = $container->get('UserGroupModel');
$userLoggedIn   = $container->get('UserLoggedIn');
$userMessageModel = $container->get('UserMessageModel');
$userOptionModel   = $container->get('UserOptionModel');
$absenceModel    = $container->get('AbsenceModel');
$absenceGroupModel   = $container->get('AbsenceGroupModel');
$allowanceModel   = $container->get('AllowanceModel');
$daynoteModel    = $container->get('DaynoteModel');
$holidayModel    = $container->get('HolidayModel');
$regionModel    = $container->get('RegionModel');
$absenceDayModel   = $container->get('AbsenceDayModel');
$calendarDayModel   = $container->get('CalendarDayModel');

//-----------------------------------------------------------------------------
// VARIABLE DEFAULTS
//
require_once WEBSITE_ROOT . '/config/config.vars.php';
//
// Load all config records (global in controllers)
//
$allConfig = $configModel->readAll();

//
// Override production mode if database setting is enabled
//
if (isset($allConfig['productionMode']) && $allConfig['productionMode'] == '1') {
  //
  // Database setting overrides .env setting
  //
  if (!PRODUCTION_MODE) {
    //
    // Switch from dev to production mode
    //
    error_reporting(0);
    ini_set('display_errors', '0');
  }
}
elseif (isset($allConfig['productionMode']) && $allConfig['productionMode'] == '0') {
  //
  // Database explicitly disables production mode
  //
  if (PRODUCTION_MODE) {
    //
    // Switch from production to dev mode
    //
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
  }
}

$language                = $allConfig["defaultLanguage"];
$controller              = 'home';
$userData['isLoggedIn']  = false;
$userData['username']    = 'Public';
$userData['roleid']      = '3'; // 3 = Public
$userData['color']       = 'default';
$userData['avatar']      = 'default_male.png';
$userData['messageCount'] = 0;
//
// Load all permissions into an array so there is no need to query the database for each permission
//
$permissions = $permissionModel->getPermissions($allConfig['permissionScheme']);
//
// Check login and make logged in username global
//
$luser = $loginModel->checkLogin();
if ($luser) {
  define('L_USER', $luser);
}
else {
  define('L_USER', 0);
}
//
// If someone is logged in, overwrite defaults
//
if (L_USER) {
  $userData['isLoggedIn'] = true;
  //
  // Get the user
  //
  $userLoggedIn->findByName($luser);
  //
  // Fill the user array
  //
  $userData['username'] = $userLoggedIn->username;
  $userData['roleid']   = $userLoggedIn->role;
  $userData['fullname'] = $userLoggedIn->getFullname($userLoggedIn->username);
  $userData['color']    = getRoleColor($userLoggedIn->role);

  $userData['avatar'] = $userOptionModel->read($userLoggedIn->username, 'avatar');
  if ($userData['avatar'] && !file_exists(APP_AVATAR_DIR . $userData['avatar'])) {
    $userData['avatar'] = 'default_' . $userOptionModel->read($userLoggedIn->username, 'gender') . '.png';
  }

  $userlang = $userOptionModel->read($userLoggedIn->username, 'language');
  // false: the user has no language option, so the default language stays
  if ($userlang && $userlang != "default") {
    $language = $userlang;
  }
}

// Ensure language is set
if (!strlen($language)) {
  $language = 'english';
}

// Initialize language system (works for both logged-in and public users)
\App\Helpers\LanguageLoader::initialize($language);


if (file_exists(WEBSITE_ROOT . '/resources/languages/' . $language . '/core.php')) {
  \App\Helpers\LanguageLoader::loadForController('core_only');
}

// Now that language is loaded, get login info
if (L_USER && (!isset($_GET['action']) || isset($_GET['action']) && $_GET['action'] != 'logout')) {
  $userData['loginInfo'] = loginInfo();
  //
  // Switch language via menu (only allowed when logged in)
  //
  if (isset($_GET['applang'])) {
    $appLang = sanitize($_GET['applang']);
    if (in_array($appLang, $appLanguages)) {
      $userOptionModel->save($luser, "language", $appLang);
      $pieces = explode('&', $_SERVER['QUERY_STRING']);
      array_pop($pieces); // remove the "applang=" piece, otherwise we will always get here and redirect
      $query = implode('&', $pieces);
      header("Location: " . $_SERVER['PHP_SELF'] . "?" . $query);
    }
  }
  //
  // Switch color scheme via menu (only allowed when logged in)
  //
  if (isset($_POST['appscheme'])) {
    $postedToken  = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $appScheme    = is_string($_POST['appscheme']) ? (string) sanitize($_POST['appscheme']) : '';
    if (
      is_string($postedToken) && is_string($sessionToken) && $sessionToken !== ''
      && hash_equals($sessionToken, $postedToken)
      && \App\Helpers\ColorScheme::isValid($appScheme)
    ) {
      $userOptionModel->save($luser, 'colorScheme', $appScheme);
      $query = $_SERVER['QUERY_STRING'] ?? '';
      header('Location: index.php' . ($query !== '' ? '?' . $query : ''), true, 303);
      exit;
    }
  }
  //
  // Check for unconfirmed popup messages. If one or more, set controller to message view.
  //
  $messages                 = $messageModel->getAllByUser($userLoggedIn->username);
  $userData['messageCount'] = count($messages); // Badge of the navbar bell
  foreach ($messages as $msg) {
    if ($msg['um_popup']) {
      $controller = 'messages';
      break;
    }
  }
}

//-----------------------------------------------------------------------------
// LOAD LANGUAGE
//
if (!strlen($language)) {
  $language = 'english';
}

$avatarModel = new AvatarModel($LANG, $CONF);

//-----------------------------------------------------------------------------
// DETERMINE CONTROLLER
//
if ($allConfig['underMaintenance']) {
  $controller = 'maintenance';
  if (isset($_GET['action'])) {
    $controller = sanitize($_GET['action']);
  }
  if ($userData['roleid'] != 1 && $controller != 'login' && $controller != 'logout') {
    $controller = 'maintenance';
  }
}
else {
  if (L_USER) {
    if (!$controller = $allConfig['homepage']) {
      $controller = 'home';
    }
  }
  else {
    if (!$controller = $allConfig['defaultHomepage']) {
      $controller = 'home';
    }
  }
  if (isset($_GET['action'])) {
    $controller = sanitize($_GET['action']);
  }
}

//-----------------------------------------------------------------------------
// LOAD CONTROLLER-SPECIFIC LANGUAGE
//
// Phase 2: Load controller-specific language files for optimal performance
if (file_exists(WEBSITE_ROOT . '/resources/languages/' . $language . '/core.php')) {
  $langStats = \App\Helpers\LanguageLoader::loadForController($controller);
}

//-----------------------------------------------------------------------------
// RESOLVE COLOR SCHEME
//
// The server is the source of truth: guests get the site-wide default and a
// logged-in user's valid override wins. Missing or unknown values fall back
// to Classic so existing installations keep their appearance.
//
$userColorScheme = L_USER ? (string) $userOptionModel->read($luser, 'colorScheme') : null;
$colorScheme     = \App\Helpers\ColorScheme::resolve($userColorScheme, (string) ($allConfig['colorScheme'] ?? ''));

//-----------------------------------------------------------------------------
// PREPARE VIEW
//
$htmlData['title'] = $allConfig['appTitle'];
if (isset($CONF['controllers'][$controller])) {
  $htmlData['title'] = $allConfig['appTitle'] . ' - ' . $CONF['controllers'][$controller]->title;
}

$htmlData['description']   = $allConfig['appDescription'];
$htmlData['keywords']      = $allConfig['appKeywords'];
$htmlData['version']       = APP_VER;
$htmlData['author']        = APP_AUTHOR;
$htmlData['copyright']     = APP_COPYRIGHT;
$htmlData['license']       = APP_LICENSE;
$htmlData['locale']        = $LANG['locale'];
$htmlData['jQueryTheme']   = $allConfig['jqtheme'];
$htmlData['colorScheme']   = $colorScheme;
$htmlData['cookieConsent'] = (bool) $allConfig['cookieConsent'];


if ($allConfig['noIndex']) {
  $htmlData['robots'] = 'noindex,nofollow,noopd';
}
else {
  $htmlData['robots'] = 'index,follow,noopd';
}
if (L_USER && (!isset($_GET['action']) || isset($_GET['action']) && $_GET['action'] != 'logout')) {
  $userData['loginInfo'] = loginInfo();
}
else {
  $userData['loginInfo'] = $LANG['status_logged_out'];
}

//-----------------------------------------------------------------------------
// COMPARE LANGUAGES
// Set condition to true for debug
//
if (defined('COMPARE_LANGUAGES') && COMPARE_LANGUAGES) {
  // Automatically compare all available languages against English
  $errorData = \App\Helpers\LanguageLoader::compareAllLanguages();

  $view = $container->get('TemplateEngine');
  echo $view->render('error', [
    'errorData' => $errorData,
    'allConfig' => $allConfig,
    'htmlData'  => $htmlData,
    'userData'  => $userData,
    'CONF'      => $CONF,
    'LANG'      => $LANG,
  ]);
  die();
}

//-----------------------------------------------------------------------------
// LOAD CONTROLLER
//
if ($allConfig['noCaching']) {
  // Ensure no caching
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Cache-Control: post-check=0, pre-check=0", false);
  header("Pragma: no-cache");
  header("Expires: 0");
}

// Security headers. The pages use inline scripts and styles, so the Content
// Security Policy restricts only what does not depend on them: no framing by
// other sites, no plugins, no <base> tag injection, forms submit to this site.
// (Framing is limited by frame-ancestors; no X-Frame-Options here, many servers already send
// one, and two of them can make browsers ignore the header.)
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self'");

// Initialize Router
$router = new Router($container);

// Register Routes
$router->add('about', 'App\Controllers\AboutController');
$router->add('absenceedit', 'App\Controllers\AbsenceEditController');
$router->add('absenceicon', 'App\Controllers\AbsenceIconController');
$router->add('absences', 'App\Controllers\AbsencesController');
$router->add('absencesummary', 'App\Controllers\AbsenceSummaryController');
$router->add('absum', 'App\Controllers\AbsenceSummaryController');
$router->add('alert', 'App\Controllers\AlertController');
$router->add('attachments', 'App\Controllers\AttachmentsController');
$router->add('bulkedit', 'App\Controllers\BulkEditController');
$router->add('calendaredit', 'App\Controllers\CalendarEditController');
$router->add('calendaroptions', 'App\Controllers\CalendarOptionsController');
$router->add('calendarview', 'App\Controllers\CalendarViewController');
$router->add('calendarviewmonth', 'App\Controllers\CalendarViewMonthController');
$router->add('config', 'App\Controllers\ConfigController');
$router->add('database', 'App\Controllers\DatabaseController');
$router->add('dataprivacy', 'App\Controllers\DataprivacyController');
$router->add('daynote', 'App\Controllers\DaynoteController');
$router->add('declination', 'App\Controllers\DeclinationController');
$router->add('download', 'App\Controllers\DownloadController');
$router->add('groupcalendaredit', 'App\Controllers\GroupCalendarEditController');
$router->add('groupedit', 'App\Controllers\GroupEditController');
$router->add('groups', 'App\Controllers\GroupsController');
$router->add('holidayedit', 'App\Controllers\HolidayEditController');
$router->add('holidays', 'App\Controllers\HolidaysController');
$router->add('home', 'App\Controllers\HomeController');
$router->add('imprint', 'App\Controllers\ImprintController');
$router->add('log', 'App\Controllers\LogController');
$router->add('login', 'App\Controllers\LoginController');
$router->add('login2fa', 'App\Controllers\Login2faController');
$router->add('logout', 'App\Controllers\LogoutController');
$router->add('maintenance', 'App\Controllers\MaintenanceController');
$router->add('messageedit', 'App\Controllers\MessageEditController');
$router->add('messages', 'App\Controllers\MessagesController');
$router->add('monthedit', 'App\Controllers\MontheditController');
$router->add('oidccallback', 'App\Controllers\OidcController');
$router->add('oidclogin', 'App\Controllers\OidcController');
$router->add('passwordrequest', 'App\Controllers\PasswordRequestController');
$router->add('passwordreset', 'App\Controllers\PasswordResetController');
$router->add('patternadd', 'App\Controllers\PatternAddController');
$router->add('patternedit', 'App\Controllers\PatternEditController');
$router->add('patterns', 'App\Controllers\PatternsController');
$router->add('permissions', 'App\Controllers\PermissionsController');
$router->add('phpinfo', 'App\Controllers\PhpInfoController');
$router->add('regionedit', 'App\Controllers\RegionEditController');
$router->add('regions', 'App\Controllers\RegionsController');
$router->add('register', 'App\Controllers\RegisterController');
$router->add('remainder', 'App\Controllers\RemainderController');
$router->add('requests', 'App\Controllers\RequestsController');
$router->add('roleedit', 'App\Controllers\RoleEditController');
$router->add('roles', 'App\Controllers\RolesController');
$router->add('setup2fa', 'App\Controllers\Setup2faController');
$router->add('statsabsence', 'App\Controllers\StatsAbsenceController');
$router->add('statsabstype', 'App\Controllers\StatsAbstypeController');
$router->add('statspresence', 'App\Controllers\StatsPresenceController');
$router->add('statspresencetype', 'App\Controllers\StatsPresencetypeController');
$router->add('statsremainder', 'App\Controllers\StatsRemainderController');
$router->add('statistics', 'App\Controllers\StatisticsController');
$router->add('useradd', 'App\Controllers\UserAddController');
$router->add('useredit', 'App\Controllers\UserEditController');
$router->add('userimport', 'App\Controllers\UserImportController');
$router->add('userlist', 'App\Controllers\UserListController');
$router->add('verify', 'App\Controllers\VerifyController');
$router->add('viewprofile', 'App\Controllers\ViewProfileController');
$router->add('year', 'App\Controllers\YearController');

// Dispatch Request
try {
  $router->dispatch($controller);
} catch (Exception $e) {
  $alertData = [
    'type'    => 'danger',
    'title'   => isset($LANG['alert_danger_title']) ? $LANG['alert_danger_title'] : 'Error',
    'subject' => 'Application Error',
    'text'    => $e->getMessage(),
    'help'    => ''
  ];

  // Update alertData in container
  $container->set('alertData', function ($c) use ($alertData) {
    return $alertData;
  });

  try {
    $router->dispatch('alert');
  } catch (Exception $e2) {
    // If the alert controller itself fails, fallback to simple output
    echo "<h1>Application Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<hr>";
    echo "<p>Additionally, an error occurred while trying to display the error page:</p>";
    echo "<p>" . $e2->getMessage() . "</p>";
  }
}
