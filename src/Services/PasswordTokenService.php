<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\UserOptionModel;

/**
 * Password Token Service
 *
 * The tokens of the "set password" links. A token is stored in three user
 * options: the token itself (pwdToken), the time it expires (pwdTokenExpiry)
 * and the time it was issued (pwdTokenIssued), both as YmdHis. Tokens issued
 * before 6.2.0 have no issue time; they were all valid for one day.
 *
 * The methods take an optional current time for the tests.
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 6.2.0
 */
final class PasswordTokenService
{
  /** Lifetime of a requested password reset link, in days */
  public const RESET_DAYS = 1;

  /** Lifetime of the link in the email about a new account, in days. The text of that email names it. */
  public const NEW_ACCOUNT_DAYS = 7;

  /** Minimum time between two reset mails for the same account, in seconds */
  public const REQUEST_INTERVAL = 300;

  private const DATE_FORMAT = 'YmdHis';

  private UserOptionModel $userOptionModel;

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param UserOptionModel $userOptionModel User option model
   */
  public function __construct(UserOptionModel $userOptionModel) {
    $this->userOptionModel = $userOptionModel;
  }

  //---------------------------------------------------------------------------
  /**
   * Creates a new token for a user. An earlier token of the user stops working.
   *
   * @param string   $username Account
   * @param int      $days     Lifetime of the token in days
   * @param int|null $now      Current time
   *
   * @return string The token
   */
  public function create(string $username, int $days = self::RESET_DAYS, ?int $now = null): string {
    $now ??= time();
    $token  = bin2hex(random_bytes(32));
    $expiry = (int) strtotime('+' . $days . ' day', $now);

    $this->userOptionModel->save($username, 'pwdToken', $token);
    $this->userOptionModel->save($username, 'pwdTokenExpiry', date(self::DATE_FORMAT, $expiry));
    $this->userOptionModel->save($username, 'pwdTokenIssued', date(self::DATE_FORMAT, $now));

    return $token;
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the token of a user has expired, or the user has none.
   *
   * @param string   $username Account
   * @param int|null $now      Current time
   *
   * @return bool
   */
  public function expired(string $username, ?int $now = null): bool {
    $expiry = (string) $this->userOptionModel->read($username, 'pwdTokenExpiry');
    return date(self::DATE_FORMAT, $now ?? time()) > $expiry;
  }

  //---------------------------------------------------------------------------
  /**
   * Whether a token was issued for the account in the last few minutes.
   * Repeated requests within the interval send no further mail, so the
   * "forgot password" form cannot be used to flood a mailbox.
   *
   * @param string   $username Account
   * @param int|null $now      Current time
   *
   * @return bool
   */
  public function recentlyIssued(string $username, ?int $now = null): bool {
    $stored = $this->userOptionModel->read($username, 'pwdTokenIssued');
    if ($stored && preg_match('/^\d{14}$/', $stored)) {
      $issued = strtotime($stored);
    }
    else {
      // A token without issue time expires one day after it was issued
      $expiry = $this->userOptionModel->read($username, 'pwdTokenExpiry');
      if (!$expiry || !preg_match('/^\d{14}$/', $expiry)) {
        return false;
      }
      $issued = strtotime($expiry . ' -1 day');
    }
    return $issued !== false && (($now ?? time()) - $issued) < self::REQUEST_INTERVAL;
  }

  //---------------------------------------------------------------------------
  /**
   * Removes the token of a user.
   *
   * @param string $username Account
   *
   * @return void
   */
  public function delete(string $username): void {
    foreach (['pwdToken', 'pwdTokenExpiry', 'pwdTokenIssued'] as $option) {
      $this->userOptionModel->deleteUserOption($username, $option);
    }
  }
}
