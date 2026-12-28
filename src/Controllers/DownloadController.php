<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;

/**
 * Download Controller
 *
 * Delivers the files of the attachment folder (index.php?action=download&file=name).
 * The folder's .htaccess routes direct requests here, so existing links keep
 * working and are checked too.
 *
 * Who gets a file:
 *   - a file the welcome text refers to: everyone, as the home page is public
 *   - a file without an attachment record (copied into the folder by hand):
 *     everyone
 *   - any other file: the users on its share list and the system administrator
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.1
 */
class DownloadController extends BaseController
{
  /** Types the browser shows itself; every other type is saved. */
  private const INLINE_TYPES = [
    'gif'  => 'image/gif',
    'jpeg' => 'image/jpeg',
    'jpg'  => 'image/jpeg',
    'pdf'  => 'application/pdf',
    'png'  => 'image/png',
    'webp' => 'image/webp',
  ];

  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * A missing file and a forbidden one give the same answer, so file names
   * cannot be probed.
   *
   * @return void
   */
  public function execute(): void {
    $fileName = is_string($_GET['file'] ?? null) ? $_GET['file'] : '';
    $path     = $this->findReadableFile($fileName, WEBSITE_ROOT . '/' . APP_UPL_DIR, $this->readerName());

    if ($path === null) {
      http_response_code(404);
      header('Content-Type: text/plain; charset=utf-8');
      echo '404 Not Found';
      return;
    }

    // Do not hold the session lock while sending: a page requests several images at once
    session_write_close();
    while (ob_get_level() > 0) {
      ob_end_clean();
    }

    $type = self::INLINE_TYPES[strtolower(getFileExtension($fileName))] ?? null;
    header('Content-Type: ' . ($type ?? 'application/octet-stream'));
    header('Content-Disposition: ' . ($type !== null ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($fileName));
    header('Content-Length: ' . filesize($path));
    // The browser must ask again every time: shares can be revoked
    header('Cache-Control: private, no-cache');
    header_remove('Pragma');
    header_remove('Expires');
    // The page policy's object-src 'none' would stop the built-in PDF viewer
    header("Content-Security-Policy: frame-ancestors 'self'");
    readfile($path);
  }

  //---------------------------------------------------------------------------
  /**
   * The logged in user who may receive shared files.
   *
   * @return string Username, or '' for a guest and for a user who still has to
   *                set up a required second factor
   */
  private function readerName(): string {
    $username = currentUser();
    if (!$username) {
      return '';
    }
    if (!$this->userLoggedIn->is_system && $this->allConfig['forceTfa'] && !$this->userOptionModel->read($username, 'secret')) {
      return '';
    }
    return $username;
  }

  //---------------------------------------------------------------------------
  /**
   * Resolves a requested file name to the path of a file the user may read.
   *
   * @param string $fileName Requested file name
   * @param string $dir      Attachment folder, with trailing slash
   * @param string $username Reading user, '' for a guest
   *
   * @return string|null File path, or null if there is no such file for this user
   */
  private function findReadableFile(string $fileName, string $dir, string $username): ?string {
    // Only the exact name of a folder entry counts. That rules out paths, and the
    // other spellings Windows accepts for a file (short names, case), which would
    // not find the record and so pass for a file without one.
    if (str_starts_with($fileName, '.') || !in_array($fileName, scandir($dir) ?: [], true) || !is_file($dir . $fileName)) {
      return null;
    }
    $extensions = array_merge($this->CONF['uplExtensions'], array_keys(self::INLINE_TYPES));
    if (!in_array(strtolower(getFileExtension($fileName)), $extensions, true)) {
      return null;
    }

    $fileid = $this->attachmentModel->getId($fileName);
    if ($fileid === false || $this->isOnWelcomePage($fileName)) {
      return $dir . $fileName;
    }
    if ($username === '') {
      return null;
    }
    if ($this->userLoggedIn->is_system || $this->userAttachmentModel->hasAccess($username, $fileid)) {
      return $dir . $fileName;
    }
    return null;
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the welcome text shows or links the file. The administrator has
   * published it then, although the file has a share list.
   *
   * @param string $fileName Exact file name in the attachment folder
   *
   * @return bool True if the welcome text refers to the file
   */
  private function isOnWelcomePage(string $fileName): bool {
    $html = html_entity_decode((string) $this->configModel->read('welcomeText'), ENT_QUOTES | ENT_HTML5);
    preg_match_all('~(?:src|href)\s*=\s*["\'][^"\']*?(?:upload/files/|action=download&file=)([^"\'?#&]+)~i', $html, $matches);
    return in_array($fileName, array_map('rawurldecode', $matches[1]), true);
  }
}
