<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\TemplateException;

/**
 * Mail Catalog
 *
 * The list of the emails of the application that are built from templates:
 * for each body fragment the subject, the values it needs and its button.
 * The send functions render their emails through this class, so that this
 * list, which the tests check against the templates, is what is really sent.
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 6.2.0
 */
final class MailCatalog
{
  /**
   * Body template => the email:
   *
   *   subject  language key of the subject without "email_subject_"
   *   values   names of the values and markup the email is given
   *   button   null, or the language key of the label without "email_button_"
   *            and the URL parameters of index.php; "%name%" stands for the
   *            value of that name
   */
  public const EMAILS = [
    'absence_changed'              => ['subject' => 'absence_changed', 'values' => ['absname'], 'button' => null],
    'absence_created'              => ['subject' => 'absence_created', 'values' => ['absname'], 'button' => null],
    'absence_deleted'              => ['subject' => 'absence_deleted', 'values' => ['absname'], 'button' => null],
    'group_changed'                => ['subject' => 'group_changed', 'values' => ['groupname', 'groupdesc'], 'button' => null],
    'group_created'                => ['subject' => 'group_created', 'values' => ['groupname', 'groupdesc'], 'button' => null],
    'group_deleted'                => ['subject' => 'group_deleted', 'values' => ['groupname', 'groupdesc'], 'button' => null],
    'holiday_changed'              => ['subject' => 'holiday_changed', 'values' => ['holname', 'holdesc'], 'button' => null],
    'holiday_created'              => ['subject' => 'holiday_created', 'values' => ['holname', 'holdesc'], 'button' => null],
    'holiday_deleted'              => ['subject' => 'holiday_deleted', 'values' => ['holname', 'holdesc'], 'button' => null],
    'month_changed'                => ['subject' => 'month_changed', 'values' => ['year', 'month', 'region'], 'button' => null],
    'request_approved'             => ['subject' => 'request_approved', 'values' => ['absname', 'period', 'kind', 'decider', 'reason'], 'button' => ['label' => 'open_requests', 'query' => ['action' => 'requests', 'tab' => 'mine']]],
    'request_declined'             => ['subject' => 'request_declined', 'values' => ['absname', 'period', 'kind', 'decider', 'reason'], 'button' => ['label' => 'open_requests', 'query' => ['action' => 'requests', 'tab' => 'mine']]],
    'request_submitted'            => ['subject' => 'request_submitted', 'values' => ['fullname', 'username', 'absname', 'period', 'days', 'kind', 'note'], 'button' => ['label' => 'open_requests', 'query' => ['action' => 'requests', 'tab' => 'pending']]],
    'role_changed'                 => ['subject' => 'role_changed', 'values' => ['rolename', 'roledesc'], 'button' => null],
    'role_created'                 => ['subject' => 'role_created', 'values' => ['rolename', 'roledesc'], 'button' => null],
    'role_deleted'                 => ['subject' => 'role_deleted', 'values' => ['rolename', 'roledesc'], 'button' => null],
    'user_account_created'         => ['subject' => 'user_account_created', 'values' => ['username', 'token'], 'button' => ['label' => 'set_password', 'query' => ['action' => 'passwordreset', 'token' => '%token%']]],
    'user_account_needs_approval'  => ['subject' => 'user_account_needs_approval', 'values' => ['username', 'firstname', 'lastname'], 'button' => ['label' => 'open_user', 'query' => ['action' => 'useredit', 'profile' => '%username%']]],
    'user_account_registered'      => ['subject' => 'user_account_registered', 'values' => ['username', 'firstname', 'lastname', 'verifycode'], 'button' => ['label' => 'verify_account', 'query' => ['action' => 'verify', 'username' => '%username%', 'verify' => '%verifycode%']]],
    'user_account_verify_mismatch' => ['subject' => 'user_account_mismatch', 'values' => ['username', 'vcode', 'vcode_submitted'], 'button' => ['label' => 'open_user', 'query' => ['action' => 'useredit', 'profile' => '%username%']]],
    'user_changed'                 => ['subject' => 'user_account_changed', 'values' => ['username', 'firstname', 'lastname'], 'button' => null],
    'user_created'                 => ['subject' => 'user_account_created', 'values' => ['username', 'firstname', 'lastname'], 'button' => null],
    'user_deleted'                 => ['subject' => 'user_account_deleted', 'values' => ['username', 'firstname', 'lastname'], 'button' => null],
    'user_pwdreq'                  => ['subject' => 'password_reset', 'values' => ['username', 'firstname', 'lastname', 'token'], 'button' => ['label' => 'set_password', 'query' => ['action' => 'passwordreset', 'token' => '%token%']]],
    'usercal_changed'              => ['subject' => 'usercal_changed', 'values' => ['fullname', 'username', 'month', 'calendar'], 'button' => null],
  ];

  //---------------------------------------------------------------------------
  /**
   * Renders one email of the list for one recipient.
   *
   * @param MailRenderer                                                   $renderer  Renderer
   * @param string                                                         $template  Name of the email, a key of EMAILS
   * @param string                                                         $language  Language of the recipient
   * @param array{username: string, firstname?: string, lastname?: string} $recipient The person the email is addressed to
   * @param array<string, string|int|float|null>                           $values    Plain text values
   * @param array<string, string>                                          $markup    Values that are ready HTML
   *
   * @return array{subject: string, html: string, text: string, images: array<string, string>}
   *
   * @throws TemplateException If the email is unknown, its values are not the listed ones or a template is missing
   */
  public static function render(MailRenderer $renderer, string $template, string $language, array $recipient, array $values = [], array $markup = []): array {
    if (!array_key_exists($template, self::EMAILS)) {
      throw new TemplateException("Unknown email: $template");
    }
    $email = self::EMAILS[$template];

    $given    = array_keys($values + $markup);
    $expected = $email['values'];
    sort($given);
    sort($expected);
    if ($given !== $expected) {
      throw new TemplateException("Email $template needs the values " . implode(', ', $expected) . ', not ' . implode(', ', $given));
    }

    $button = null;
    if ($email['button'] !== null) {
      $query = [];
      foreach ($email['button']['query'] as $parameter => $value) {
        $query[$parameter] = preg_match('/^%([a-z_]+)%$/', $value, $match) === 1 ? (string) ($values[$match[1]] ?? '') : $value;
      }
      $button = ['label' => 'email_button_' . $email['button']['label'], 'query' => $query];
    }

    return $renderer->render($template, $language, 'email_subject_' . $email['subject'], 'email_heading_' . $template, $recipient, $values, $markup, $button);
  }
}
