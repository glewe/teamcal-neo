<?php
if (!defined('VALID_ROOT')) {
  exit('');
}
/**
 * Notification Helper Functions
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 3.0.0
 */

//-----------------------------------------------------------------------------
/**
 * The renderer of the application. It is kept for the request, so that the
 * language files are read only once for any number of emails.
 *
 * @return \App\Services\MailRenderer
 */
function mailRenderer(): \App\Services\MailRenderer {
  global $configModel;
  static $renderers = [];

  $appTitle      = (string) $configModel->read('appTitle');
  $copyrightName = (string) $configModel->read('footerCopyright');
  $copyrightUrl  = (string) $configModel->read('footerCopyrightUrl');
  return $renderers[implode("\n", [$appTitle, $copyrightName, $copyrightUrl])] ??= new \App\Services\MailRenderer(
    WEBSITE_ROOT . '/resources/templates',
    WEBSITE_ROOT . '/resources/languages',
    WEBSITE_ROOT . '/public/images/icons/tcn-icon-128.png',
    $appTitle,
    WEBSITE_URL,
    $copyrightName,
    $copyrightUrl
  );
}

//-----------------------------------------------------------------------------
/**
 * The language of the emails to a user: the user's own setting, else the
 * default language of the application.
 *
 * @param string $username The username
 *
 * @return string Language name
 */
function mailLanguage(string $username): string {
  global $configModel, $userOptionModel;

  $language = $userOptionModel->read($username, 'language');
  if (!$language || $language === 'default') {
    $language = $configModel->read('defaultLanguage');
  }
  return (string) $language;
}

//-----------------------------------------------------------------------------
/**
 * The names of a user, for the greeting.
 *
 * @param string $username The username
 *
 * @return array{username: string, firstname?: string, lastname?: string}
 */
function mailRecipient(string $username): array {
  global $userModel;

  // A copy, because findByName() would change the user the caller works with
  $user = $userModel instanceof \App\Models\UserModel ? clone $userModel : null;
  if ($user === null || !$user->findByName($username)) {
    return ['username' => $username];
  }
  return ['username' => $username, 'firstname' => (string) $user->firstname, 'lastname' => (string) $user->lastname];
}

//-----------------------------------------------------------------------------
/**
 * Renders an email of the mail catalog in the recipient's language and sends it.
 *
 * @param string                                                         $template     Name of the email, see MailCatalog::EMAILS
 * @param string                                                         $email        Address of the recipient
 * @param array{username: string, firstname?: string, lastname?: string} $recipient    The recipient
 * @param array<string, string|int|float|null>                           $values       Plain text values
 * @param array<string, string>                                          $markup       Values that are ready HTML
 * @param string                                                         $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if the email was sent successfully, false otherwise
 *
 * @throws \App\Exceptions\TemplateException If the email cannot be rendered
 */
function sendTemplateMail(string $template, string $email, array $recipient, array $values, array $markup = [], string &$errorMessage = ''): bool {
  $mail = \App\Services\MailCatalog::render(mailRenderer(), $template, mailLanguage($recipient['username']), $recipient, $values, $markup);
  return sendEmail($email, $mail['subject'], $mail['html'], '', $errorMessage, $mail['text'], $mail['images']);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email about an account to one person.
 *
 * @param string                                                                $template     Name of the email, see MailCatalog::EMAILS
 * @param string                                                                $email        Address of the recipient
 * @param string|array{username: string, firstname?: string, lastname?: string} $recipient    The recipient, or a username to look the names up
 * @param array<string, string|int|float|null>                                  $values       Plain text values
 * @param string                                                                $logType      Log type of a failure
 * @param string                                                                $logText      Log text of a failure
 * @param string                                                                $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if the email was sent successfully, false otherwise
 */
function sendAccountMail(string $template, string $email, string|array $recipient, array $values, string $logType, string $logText, string &$errorMessage = ''): bool {
  global $logModel;

  if (!validEmail($email)) {
    return false;
  }

  try {
    if (is_string($recipient)) {
      $recipient = mailRecipient($recipient);
    }
    return sendTemplateMail($template, $email, $recipient, $values, [], $errorMessage);
  } catch (Exception $e) {
    if (isset($logModel)) {
      $logModel->logEvent($logType, "System", $logText, $e->getMessage());
    }
    $errorMessage = "General: " . $e->getMessage();
    return false;
  }
}

//-----------------------------------------------------------------------------
/**
 * Sends a notification to a list of users, each in their own language and
 * addressed by name.
 *
 * @param array<int, array<string, mixed>>     $profiles     User records of the recipients
 * @param string                               $template     Name of the email, see MailCatalog::EMAILS
 * @param array<string, string|int|float|null> $values       Plain text values
 * @param string                               $logType      Log type of a failure
 * @param string                               $subject      What the notification is about, for the log
 * @param string                               $errorMessage Error message (optional, passed by reference)
 * @param (callable(string): array<string, string>)|null $markup Gives the markup values for a language
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendNotificationMails(array $profiles, string $template, array $values, string $logType, string $subject, string &$errorMessage = '', ?callable $markup = null): bool {
  global $logModel;

  $allSuccessful = true;
  foreach ($profiles as $profile) {
    $recipient   = ['username' => (string) $profile['username'], 'firstname' => (string) $profile['firstname'], 'lastname' => (string) $profile['lastname']];
    $readyMarkup = $markup === null ? [] : $markup(mailLanguage($recipient['username']));
    if (!sendTemplateMail($template, (string) $profile['email'], $recipient, $values, $readyMarkup, $errorMessage)) {
      $allSuccessful = false;
      if (isset($logModel)) {
        $logModel->logEvent($logType, "System", "Failed to send $subject notification to {$profile['email']}: ", "Email send failed");
      }
    }
  }
  return $allSuccessful;
}

//-----------------------------------------------------------------------------
/**
 * The users of a list that have a valid email address. Subscribers without one
 * get no notification (sendEmail() would send it to the sender address).
 *
 * @param array<int, array<string, mixed>> $profiles User records
 *
 * @return array<int, array<string, mixed>>
 */
function withEmailAddress(array $profiles): array {
  return array_values(array_filter($profiles, static fn(array $profile): bool => validEmail((string) $profile['email'])));
}

//-----------------------------------------------------------------------------
/**
 * Sends a notification to all users that subscribed to a kind of event.
 *
 * @param string                               $option       User option of the subscription
 * @param string                               $template     Name of the email, see MailCatalog::EMAILS
 * @param array<string, string|int|float|null> $values       Plain text values
 * @param string                               $logType      Log type of a failure
 * @param string                               $subject      What the notification is about, for the log
 * @param string                               $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendSubscriberNotifications(string $option, string $template, array $values, string $logType, string $subject, string &$errorMessage = ''): bool {
  global $userModel, $userOptionModel, $logModel;

  try {
    $subscribers = [];
    foreach ($userModel->getAll('lastname', 'firstname', 'ASC', false, true) as $profile) {
      if ($userOptionModel->read($profile['username'], $option)) {
        $subscribers[] = $profile;
      }
    }
    return sendNotificationMails(withEmailAddress($subscribers), $template, $values, $logType, $subject, $errorMessage);
  } catch (Exception $e) {
    if (isset($logModel)) {
      $logModel->logEvent($logType, "System", "Failed to send $subject notifications: ", $e->getMessage());
    }
    $errorMessage = "General: " . $e->getMessage();
    return false;
  }
}

//-----------------------------------------------------------------------------
/**
 * If a user was added we send him an email with a link to set his password.
 *
 * @param string $token        Token of the "set password" link
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendAccountCreatedMail(string $email, string $username, string $token, string &$errorMessage = ''): bool {
  return sendAccountMail('user_account_created', $email, $username, ['username' => $username, 'token' => $token], 'logRegistration', 'Failed to send account creation email: ', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * If a user has registered and admin approval is needed, we send a mail to admin.
 *
 * @param string $email        Address of the administrator
 * @param string $username     The user who registered
 * @param string $lastname     The user's lastname
 * @param string $firstname    The user's firstname
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendAccountNeedsApprovalMail(string $email, string $username, string $lastname, string $firstname, string &$errorMessage = ''): bool {
  $values = ['username' => $username, 'firstname' => $firstname, 'lastname' => $lastname];
  return sendAccountMail('user_account_needs_approval', $email, 'admin', $values, 'logRegistration', 'Failed to send account approval request email: ', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * If a user has registered we send him a mail with the verification link.
 *
 * @param string $firstname    The user's firstname
 * @param string $verifycode   The verification code for the user
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendAccountRegisteredMail(string $email, string $username, string $lastname, string $firstname, string $verifycode, string &$errorMessage = ''): bool {
  $recipient = ['username' => $username, 'firstname' => $firstname, 'lastname' => $lastname];
  return sendAccountMail('user_account_registered', $email, $recipient, $recipient + ['verifycode' => $verifycode], 'logRegistration', 'Failed to send account registration email: ', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * If a user has tried to verify his account with an incorrect verify code
 * we send a mail to admin about it.
 *
 * @param string $email          Address of the administrator
 * @param string $username       The user who tried to verify
 * @param string $vcode          The verification code for the user
 * @param string $vcodeSubmitted The verification submitted by the user
 * @param string $errorMessage   Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendAccountVerificationMismatchMail(string $email, string $username, string $vcode, string $vcodeSubmitted, string &$errorMessage = ''): bool {
  $values = ['username' => $username, 'vcode' => $vcode, 'vcode_submitted' => $vcodeSubmitted];
  return sendAccountMail('user_account_verify_mismatch', $email, 'admin', $values, 'logRegistration', 'Failed to send verification mismatch email: ', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends a password reset token mail.
 *
 * @param string $token        The password reset token
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendPasswordResetMail(string $email, string $username, string $lastname, string $firstname, string $token, string &$errorMessage = ''): bool {
  $recipient = ['username' => $username, 'firstname' => $firstname, 'lastname' => $lastname];
  return sendAccountMail('user_pwdreq', $email, $recipient, $recipient + ['token' => $token], 'logUser', 'Failed to send password reset email: ', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to a group change event.
 *
 * @param string $event        The event type: created, changed, deleted
 * @param string $groupname    The group name
 * @param string $groupdesc    The group description
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendGroupEventNotifications(string $event, string $groupname, string $groupdesc = '', string &$errorMessage = ''): bool {
  if (!in_array($event, ['changed', 'created', 'deleted'])) {
    return false;
  }
  return sendSubscriberNotifications('notifyGroupEvents', 'group_' . $event, ['groupname' => $groupname, 'groupdesc' => $groupdesc], 'logGroup', 'group event', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to a role change event.
 *
 * @param string $event        The event type: created, changed, deleted
 * @param string $rolename     The role name
 * @param string $roledesc     The role description
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendRoleEventNotifications(string $event, string $rolename, string $roledesc = '', string &$errorMessage = ''): bool {
  if (!in_array($event, ['changed', 'created', 'deleted'])) {
    return false;
  }
  return sendSubscriberNotifications('notifyRoleEvents', 'role_' . $event, ['rolename' => $rolename, 'roledesc' => $roledesc], 'logRole', 'role event', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to a user change event.
 *
 * @param string $event        The event type: created, changed, deleted
 * @param string $username     The username
 * @param string $firstname    The firstname
 * @param string $lastname     The lastname
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendUserEventNotifications(string $event, string $username, string $firstname, string $lastname, string &$errorMessage = ''): bool {
  if (!in_array($event, ['changed', 'created', 'deleted'])) {
    return false;
  }
  $values = ['username' => $username, 'firstname' => $firstname, 'lastname' => $lastname];
  return sendSubscriberNotifications('notifyUserEvents', 'user_' . $event, $values, 'logUser', 'user event', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to an absence change event.
 *
 * @param string $event        The event type: created, changed, deleted
 * @param string $absname      The absence name
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendAbsenceEventNotifications(string $event, string $absname, string &$errorMessage = ''): bool {
  if (!in_array($event, ['changed', 'created', 'deleted'])) {
    return false;
  }
  return sendSubscriberNotifications('notifyAbsenceEvents', 'absence_' . $event, ['absname' => $absname], 'logAbsence', 'absence event', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to a holiday change event.
 *
 * @param string $event        The event type: created, changed, deleted
 * @param string $holname      The holiday name
 * @param string $holdesc      The holiday description
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendHolidayEventNotifications(string $event, string $holname, string $holdesc = '', string &$errorMessage = ''): bool {
  if (!in_array($event, ['changed', 'created', 'deleted'])) {
    return false;
  }
  return sendSubscriberNotifications('notifyHolidayEvents', 'holiday_' . $event, ['holname' => $holname, 'holdesc' => $holdesc], 'logHoliday', 'holiday event', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to a month change event.
 *
 * @param string $event        The event type: changed
 * @param string $year         The year
 * @param string $month        The month
 * @param string $region       The region
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendMonthEventNotifications(string $event, string $year, string $month, string $region, string &$errorMessage = ''): bool {
  if ($event !== 'changed') {
    return false;
  }
  return sendSubscriberNotifications('notifyMonthEvents', 'month_changed', ['year' => $year, 'month' => $month, 'region' => $region], 'logMonth', 'month event', $errorMessage);
}

//-----------------------------------------------------------------------------
/**
 * Sends an email to all users that subscribed to a user calendar change event.
 *
 * @param string $event        The event type: changed
 * @param string $username     The username
 * @param string $year         Numeric representation of the year
 * @param string $month        Numeric representation of the month
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if all emails were sent successfully, false if any failed
 */
function sendUserCalEventNotifications(string $event, string $username, string $year, string $month, string &$errorMessage = ''): bool {
  global $absenceModel, $absenceDayModel, $userModel, $userGroupModel, $userOptionModel, $logModel;

  if ($event !== 'changed') {
    return false;
  }

  try {
    //
    // Get all groups for the user whose calendar was changed.
    //
    $ugroups = $userGroupModel->getAllforUser($username);

    //
    // Determine who needs to be notified
    //
    $recipients = [];
    foreach ($userModel->getAll('lastname', 'firstname', 'ASC', false, true) as $profile) {
      // Check whether this user wants to get userCalEvents notifications for himself only
      if ($profile['username'] === $username && $userOptionModel->read($username, 'notifyUserCalEventsOwn')) {
        $recipients[] = $profile;
      }
      // Check whether this user wants to get userCalEvents notifications for groups
      elseif (
        $userOptionModel->read($profile['username'], 'notifyUserCalEvents') &&
        !$userOptionModel->read($profile['username'], 'notifyUserCalEventsOwn') &&
        ($notifyUserCalGroups = $userOptionModel->read($profile['username'], 'notifyUserCalGroups'))
      ) {
        $ngroups = explode(',', $notifyUserCalGroups);
        foreach ($ugroups as $ugroup) {
          if (in_array($ugroup['groupid'], $ngroups)) {
            $recipients[] = $profile;
            break;
          }
        }
      }
    }
    $recipients = withEmailAddress($recipients);
    if ($recipients === []) {
      return true;
    }

    //
    // The days of the month that have an absence
    //
    $days = [];
    foreach ($absenceDayModel->getMonthMap($username, $year, $month) as $day => $absenceId) {
      $name = $absenceId ? $absenceModel->getName($absenceId) : '';
      if ($name !== '') {
        $days[sprintf('%04d-%02d-%02d', (int) $year, (int) $month, $day)] = $name;
      }
    }

    $values = ['fullname' => $userModel->getFullname($username), 'username' => $username, 'month' => sprintf('%04d-%02d', (int) $year, (int) $month)];
    $markup = static function (string $language) use ($days): array {
      $texts = mailRenderer()->texts($language);
      return ['calendar' => mailRenderer()->dayTable($days, (string) $texts['email_usercal_no_absences'])];
    };

    return sendNotificationMails($recipients, 'usercal_changed', $values, 'logUser', 'user calendar event', $errorMessage, $markup);
  } catch (Exception $e) {
    if (isset($logModel)) {
      $logModel->logEvent("logUser", "System", "Failed to send user calendar event notifications: ", $e->getMessage());
    }
    $errorMessage = "General: " . $e->getMessage();
    return false;
  }
}

//-----------------------------------------------------------------------------
/**
 * Asks one manager to approve the absences a user has requested.
 *
 * @param array<string, mixed> $manager      User record of the manager
 * @param string               $username     The user who requested the absences
 * @param string               $fullname     That user's full name
 * @param string[]             $absences     The requested days, plain text
 * @param string               $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendAbsenceApprovalMail(array $manager, string $username, string $fullname, array $absences, string &$errorMessage = ''): bool {
  global $logModel;

  try {
    $markup = static fn(string $language): array => ['absences' => mailRenderer()->bulletList($absences)];
    return sendNotificationMails([$manager], 'absence_approval', ['fullname' => $fullname, 'username' => $username], 'logAbsence', 'absence approval', $errorMessage, $markup);
  } catch (Exception $e) {
    if (isset($logModel)) {
      $logModel->logEvent("logAbsence", "System", "Failed to send absence approval email: ", $e->getMessage());
    }
    $errorMessage = "General: " . $e->getMessage();
    return false;
  }
}

//-----------------------------------------------------------------------------
/**
 * Sends a message written by a user, in the layout of the application and in
 * its default language.
 *
 * @param string $to           Address or comma separated list of addresses
 * @param string $subject      Subject, plain text
 * @param string $message      Message, plain text
 * @param string $sender       Name of the user who wrote the message
 * @param string $replyTo      Address of that user, for replies (optional)
 * @param string $errorMessage Error message (optional, passed by reference)
 *
 * @return bool True if email was sent successfully, false otherwise
 */
function sendUserMessageMail(string $to, string $subject, string $message, string $sender, string $replyTo = '', string &$errorMessage = ''): bool {
  global $configModel, $logModel;

  try {
    $mail = mailRenderer()->renderMessage((string) $configModel->read('defaultLanguage'), $subject, $message, $sender);
    return sendEmail($to, $mail['subject'], $mail['html'], $replyTo, $errorMessage, $mail['text'], $mail['images'], $sender);
  } catch (Exception $e) {
    if (isset($logModel)) {
      $logModel->logEvent("logMessage", "System", "log_email_error", "General: " . $e->getMessage());
    }
    $errorMessage = "General: " . $e->getMessage();
    return false;
  }
}

//-----------------------------------------------------------------------------
/**
 * Sets sender, reply address and recipients of an email. The sender is always
 * the sender address of the application, because mail servers reject others.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $mail        The email
 * @param string                         $to          Address or comma separated list of addresses
 * @param string                         $replyTo     Address for replies (optional, else the sender address)
 * @param string                         $replyToName Name belonging to that address (optional)
 *
 * @return void
 *
 * @throws PHPMailer\PHPMailer\Exception If the sender address of the application is invalid
 */
function setMailAddresses(PHPMailer\PHPMailer\PHPMailer $mail, string $to, string $replyTo = '', string $replyToName = ''): void {
  global $configModel;

  $senderAddress = (string) $configModel->read('mailReply');
  // The name may contain non-ASCII characters
  $mail->CharSet = 'UTF-8';
  $mail->setFrom($senderAddress, (string) $configModel->read('mailFrom'));

  if (validEmail($replyTo) && PHPMailer\PHPMailer\PHPMailer::validateAddress($replyTo)) {
    $mail->addReplyTo($replyTo, $replyToName);
  }
  else {
    $mail->addReplyTo($senderAddress);
  }

  // "To" might contain an empty or invalid address if a user to be notified has
  // not set up their email address. The sender address receives these.
  foreach (explode(',', rtrim($to, ', ')) as $recipient) {
    $mail->addAddress(validEmail($recipient) ? trim($recipient) : $senderAddress);
  }
}

//-----------------------------------------------------------------------------
/**
 * Sends an HTML eMail, either via SMTP or regular PHP mail.
 * Uses PHPMailer for SMTP functionality
 *
 * @param string $to eMail to address
 * @param string $subject eMail subject
 * @param string $body eMail body
 * @param string $replyTo Address for replies (optional, else the sender address)
 * @param string $errorMessage Error message (optional, passed by reference)
 * @param string $altBody Plain text version of the body (optional)
 * @param array<string, string> $images Images to embed in the body, content ID => file (optional)
 * @param string $replyToName Name belonging to the reply address (optional)
 *
 * @return bool Email success
 */
function sendEmail(string $to, string $subject, string $body, string $replyTo = '', string &$errorMessage = '', string $altBody = '', array $images = [], string $replyToName = ''): bool {
  global $configModel, $logModel;

  try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    if ($configModel->read("mailSMTP")) {
      //
      // SMTP Mail
      //
      $mail->isSMTP();
      $mail->Host = $configModel->read("mailSMTPhost");
      $mail->Port = intval($configModel->read("mailSMTPport"));

      if ($configModel->read("mailSMTPSSL")) {
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
      }
      else {
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
      }

      if (!$configModel->read("mailSMTPAnonymous")) {
        $mail->SMTPAuth = true;
        $mail->Username = $configModel->read("mailSMTPusername");
        $mail->Password = $configModel->read("mailSMTPpassword");
      }
    }
    else {
      //
      // Regular PHP Mail using PHPMailer's wrapper
      //
      $mail->isMail();
    }

    setMailAddresses($mail, $to, $replyTo, $replyToName);

    // Content
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $body;
    if ($altBody !== '') {
      $mail->AltBody = $altBody;
    }
    foreach ($images as $cid => $file) {
      // A missing image must not keep the email from being sent
      if (is_file($file)) {
        $mail->addEmbeddedImage($file, $cid);
      }
    }

    // Explicitly safe-guard manual line-breaks if needed, though PHPMailer handles it.
    // $mail->Encoding = 'quoted-printable';

    $mail->send();
    return true;

  } catch (PHPMailer\PHPMailer\Exception $e) {
    //
    // Capture PHPMailer error
    //
    $errorMessage = "PHPMailer: " . $mail->ErrorInfo;
    error_log("PHPMailer Error: " . $mail->ErrorInfo);
    if (isset($logModel)) {
      $logModel->logEvent("logMessage", "System", "log_email_error", "PHPMailer: " . $mail->ErrorInfo);
    }
    return false;
  } catch (Exception $e) {
    //
    // Capture general error
    //
    $errorMessage = "General: " . $e->getMessage();
    error_log("Email sending error: " . $e->getMessage());
    if (isset($logModel)) {
      $logModel->logEvent("logMessage", "System", "log_email_error", "General: " . $e->getMessage());
    }
    return false;
  }
}

//-----------------------------------------------------------------------------
/**
 * Validate an email address.
 *
 * @param string $email The email address to validate
 *
 * @return boolean True or False indicating validity
 */
function validEmail(string $email): bool {
  $isValid = true;
  $atIndex = strrpos($email, "@");
  if ($atIndex === false) {
    $isValid = false;
  }
  else {
    $domain    = substr($email, $atIndex + 1);
    $local     = substr($email, 0, $atIndex);
    $localLen  = strlen($local);
    $domainLen = strlen($domain);
    if ($localLen < 1 || $localLen > 64) {
      //
      // local part length exceeded
      //
      $isValid = false;
    }
    elseif ($domainLen < 1 || $domainLen > 255) {
      //
      // domain part length exceeded
      //
      $isValid = false;
    }
    elseif ($local[0] == '.' || $local[$localLen - 1] == '.') {
      //
      // local part starts or ends with '.'
      //
      $isValid = false;
    }
    elseif (preg_match('/\\.\\./', $local)) {
      //
      // local part has two consecutive dots
      //
      $isValid = false;
    }
    elseif (!preg_match('/^[A-Za-z0-9\\-\\.]+$/', $domain)) {
      //
      // character not valid in domain part
      //
      $isValid = false;
    }
    elseif (preg_match('/\\.\\./', $domain)) {
      //
      // domain part has two consecutive dots
      //
      $isValid = false;
    }
    elseif (!preg_match('/^(\\\\.|[A-Za-z0-9!#%&`_=\\/$\'*+?^{}|~.-])+$/', str_replace("\\\\", "", $local))) {
      //
      // character not valid in local part unless
      // local part is quoted
      //
      if (!preg_match('/^"(\\\\"|[^"])+"$/', str_replace("\\\\", "", $local))) {
        $isValid = false;
      }
    }
  }
  return $isValid;
}
