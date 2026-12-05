<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\TemplateException;

/**
 * Mail Renderer
 *
 * Builds the emails of the application: the shared layout (email_html.html),
 * filled with the fragments of the recipient's language (intro, body, outro,
 * footer; English if a file is missing) and with the values of the event. It
 * returns the subject, the HTML body, a plain text version of it and the images
 * to embed. It also wraps messages written by users in the layout. It uses no
 * global state; paths, application name and URL are passed in.
 *
 * Fragments are trusted HTML. Besides the value placeholders (%username%) they
 * may contain these markers:
 *
 *   %box_start% ... %box_end%   a highlighted box, used around field lists
 *   %button%                    the place of the button of the email
 *
 * In the layout, %copyright_start% ... %copyright_end% encloses the copyright
 * bar, which follows the rules of the footer of the web pages: it shows the
 * footer copyright name, linked if there is a URL, and is left out without a name.
 *
 * Always available in fragments and texts: %app_name%, %app_url% (without
 * trailing slash) and %name% (the name of the recipient).
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 6.2.0
 */
final class MailRenderer
{
  /** Content ID of the embedded application icon */
  public const ICON_CID = 'tcn-icon';

  private const DEFAULT_LANGUAGE = 'english';
  private const FONT             = "font-family:'Poppins','Segoe UI',Helvetica,Arial,sans-serif;";
  private const LINK_COLOR       = 'color:#0f90fb;';
  private const LINK_STYLE       = self::LINK_COLOR . 'text-decoration:none;';

  /** A link target in double or single quotes, or a placeholder */
  private const PLACEHOLDER_PATTERN = '/\bhref=(["\'])(.*?)\1|%([a-z0-9_]+)%/s';

  private string $templateDir;
  private string $languageDir;
  private string $iconPath;
  private string $appName;
  private string $appUrl;
  private string $copyrightName;
  private string $copyrightUrl;

  /** @var array<string, array<mixed>> Language texts, by language */
  private array $textCache = [];

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param string $templateDir Folder with email_html.html and one subfolder of fragments per language
   * @param string $languageDir Folder with one subfolder per language, each with a core.php
   * @param string $iconPath    Image file shown in the header of the emails
   * @param string $appName     Name of the application
   * @param string $appUrl      URL of the application, with or without trailing slash
   * @param string $copyrightName Name in the copyright bar; no bar if empty
   * @param string $copyrightUrl  Link of that name (optional)
   */
  public function __construct(string $templateDir, string $languageDir, string $iconPath, string $appName, string $appUrl, string $copyrightName = '', string $copyrightUrl = '') {
    $this->templateDir = rtrim($templateDir, '/\\');
    $this->languageDir = rtrim($languageDir, '/\\');
    $this->iconPath    = $iconPath;
    $this->appName     = $appName;
    $this->appUrl      = rtrim($appUrl, '/');
    $this->copyrightName = trim($copyrightName);
    $this->copyrightUrl  = trim($copyrightUrl);
  }

  //---------------------------------------------------------------------------
  /**
   * Renders one email for one recipient.
   *
   * @param string                                                         $template   Name of the body fragment: "user_pwdreq" reads body_user_pwdreq.html
   * @param string                                                         $language   Language of the recipient, e.g. "deutsch"
   * @param string                                                         $subjectKey Language key of the subject
   * @param string                                                         $headingKey Language key of the heading
   * @param array{username: string, firstname?: string, lastname?: string} $recipient  The person the email is addressed to
   * @param array<string, string|int|float|null>                           $values     Placeholder name (without %) => plain text; escaped here
   * @param array<string, string>                                          $markup     Placeholder name (without %) => ready HTML; the caller escapes it
   * @param array{label: string, query: array<string, string>}|null        $button     Language key of the label and URL parameters of index.php
   *
   * @return array{subject: string, html: string, text: string, images: array<string, string>} images: content ID => file
   *
   * @throws TemplateException If the layout or an English fragment is missing
   */
  public function render(
    string $template,
    string $language,
    string $subjectKey,
    string $headingKey,
    array $recipient,
    array $values = [],
    array $markup = [],
    ?array $button = null
  ): array {
    $language = $this->normalizeLanguage($language);
    $texts    = $this->texts($language);

    // Database values can be null or numbers
    $values = [
      'app_name' => $this->appName,
      'app_url'  => $this->appUrl,
      'name'     => $this->recipientName($recipient),
    ] + array_map(static fn(string|int|float|null $value): string => (string) $value, $values);

    $subject = $this->singleLine($this->plain($this->text($texts, $subjectKey), $values));
    $heading = $this->plain($this->text($texts, $headingKey), $values);

    $body = $this->fragment($language, 'body_' . $template . '.html');
    if ($button !== null && !str_contains($body, '%button%')) {
      // A customized template without the marker must not lose the link
      $body .= '%button%';
    }
    $fragments = [
      '%intro%'  => $this->style($this->fragment($language, 'intro.html')),
      '%body%'   => $this->style($body),
      '%outro%'  => $this->style($this->fragment($language, 'outro.html')),
      '%footer%' => $this->style($this->fragment($language, 'footer.html')),
    ];

    $buttonHtml   = '';
    $fallbackHtml = '';
    if ($button !== null) {
      $url          = $this->appUrl . '/index.php?' . http_build_query($button['query'], '', '&', PHP_QUERY_RFC3986);
      $buttonHtml   = $this->buttonMarkup($url, $this->plain($this->text($texts, $button['label']), $values));
      $fallbackHtml = $this->fallbackMarkup($url, $this->plain($this->text($texts, 'email_button_fallback'), $values));
    }

    $layout = $this->read($this->templateDir . '/email_html.html');
    return $this->assemble($layout, $fragments, $texts, $subject, $heading, $values, ['button' => $buttonHtml] + $markup, $fallbackHtml);
  }

  //---------------------------------------------------------------------------
  /**
   * Wraps a message written by a user in the layout: the subject as heading,
   * the text with its line breaks, a line naming the sender, and the footer.
   * There is no greeting, intro or outro, and neither the subject nor the text
   * is searched for placeholders.
   *
   * @param string $language Language of the footer
   * @param string $subject  Subject, plain text
   * @param string $message  Message, plain text
   * @param string $sender   Name of the user who wrote the message, plain text; no sender line if empty
   *
   * @return array{subject: string, html: string, text: string, images: array<string, string>} images: content ID => file
   *
   * @throws TemplateException If the layout or the English footer is missing
   */
  public function renderMessage(string $language, string $subject, string $message, string $sender = ''): array {
    $language = $this->normalizeLanguage($language);
    $subject  = $this->singleLine($subject);
    $values   = ['app_name' => $this->appName, 'app_url' => $this->appUrl, 'name' => ''];

    $fragments = [
      '%intro%'  => '',
      '%body%'   => '%message%',
      '%outro%'  => '',
      '%footer%' => $this->style($this->fragment($language, 'footer.html')),
    ];
    $lines = nl2br($this->escape(trim(str_replace(["\r\n", "\r"], "\n", $message))), false);

    // Without an intro its paragraph would only leave a gap
    $layout = (string) preg_replace('/<p\b[^>]*>\s*%intro%\s*<\/p>/', '', $this->read($this->templateDir . '/email_html.html'));

    $texts = $this->texts($language);
    $body  = '<p style="margin:0 0 16px;">' . $lines . '</p>';
    if ($sender !== '') {
      $from  = $this->plain($this->text($texts, 'email_message_from'), ['sender' => $this->singleLine($sender)]);
      $body .= '<p style="margin:0 0 16px;color:#aaaaaa;">' . $this->escape($from) . '</p>';
    }

    return $this->assemble($layout, $fragments, $texts, $subject, $subject, $values, ['message' => $body]);
  }

  //---------------------------------------------------------------------------
  /**
   * The list of the days of a calendar that have an absence, as markup for a
   * body fragment.
   *
   * @param array<string, string> $days      Date => absence name, plain text
   * @param string                $emptyNote Sentence shown if there are no days, plain text
   *
   * @return string
   */
  public function dayTable(array $days, string $emptyNote): string {
    if ($days === []) {
      return '<p style="margin:0 0 16px;">' . $this->escape($emptyNote) . '</p>';
    }
    $cell = 'padding:8px 12px;border:1px solid #333333;' . self::FONT . 'font-size:14px;color:#dee2e6;';
    $rows = '';
    foreach ($days as $date => $absence) {
      $rows .= '<tr><td style="' . $cell . 'white-space:nowrap;">' . $this->escape((string) $date) . '</td>'
        . '<td width="100%" style="' . $cell . '">' . $this->escape($absence) . '</td></tr>';
    }
    return '<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse;">' . $rows . '</table>';
  }

  //---------------------------------------------------------------------------
  /**
   * A list, as markup for a body fragment.
   *
   * @param array<int|string, string> $items Plain text entries
   *
   * @return string
   */
  public function bulletList(array $items): string {
    $list = '';
    foreach ($items as $item) {
      $list .= '<li>' . $this->escape($item) . '</li>';
    }
    return '<ul style="margin:4px 0;padding-left:20px;">' . $list . '</ul>';
  }

  //---------------------------------------------------------------------------
  /**
   * The core language texts of a language, completed with the English ones.
   *
   * @param string $language Language name; English if unknown
   *
   * @return array<mixed>
   */
  public function texts(string $language): array {
    $language = $this->normalizeLanguage($language);
    if (!isset($this->textCache[$language])) {
      $texts = $this->loadTexts($language);
      if ($language !== self::DEFAULT_LANGUAGE) {
        $texts += $this->texts(self::DEFAULT_LANGUAGE);
      }
      $this->textCache[$language] = $texts;
    }
    return $this->textCache[$language];
  }

  //---------------------------------------------------------------------------
  /**
   * Puts the fragments into the layout, fills in the values and derives the
   * plain text version.
   *
   * @param string                $layout       Layout with the markers of the fragments
   * @param array<string, string> $fragments    Marker => styled fragment
   * @param array<mixed>          $texts        Language texts
   * @param string                $subject      Subject, plain text
   * @param string                $heading      Heading, plain text
   * @param array<string, string> $values       Placeholder name => plain text
   * @param array<string, string> $markup       Placeholder name => ready HTML
   * @param string                $fallbackHtml Link shown below the content if there is a button
   *
   * @return array{subject: string, html: string, text: string, images: array<string, string>}
   */
  private function assemble(string $layout, array $fragments, array $texts, string $subject, string $heading, array $values, array $markup, string $fallbackHtml = ''): array {
    $htmlValues = $values + [
      'subject'        => $subject,
      'heading'        => $heading,
      'lang'           => $this->text($texts, 'html_locale'),
      'icon_cid'       => self::ICON_CID,
      'copyright_year' => date('Y'),
    ];
    $copyright = $this->copyrightMarkup();
    // Done on the layout alone, so that no content can be taken for these markers
    $layout = $copyright === ''
      ? (string) preg_replace('/%copyright_start%.*?%copyright_end%/s', '', $layout)
      : str_replace(['%copyright_start%', '%copyright_end%'], '', $layout);
    $html = $this->fill(strtr($layout, $fragments), $htmlValues, ['fallback' => $fallbackHtml, 'copyright' => $copyright] + $markup);

    // The plain text version is built from the content only, not from the layout. The button link is part of the body.
    $content = '<p>%app_name%</p><p>%heading%</p><p>%intro%</p>%body% %outro%<p>%footer%</p>' . ($copyright === '' ? '' : '<p>&copy; %copyright_year% by %copyright%</p>');
    $text    = $this->toPlainText($this->fill(strtr($content, $fragments), $htmlValues, ['copyright' => $copyright] + $markup));

    return [
      'subject' => $subject,
      'html'    => $html,
      'text'    => $text,
      'images'  => [self::ICON_CID => $this->iconPath],
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * The markup of the button.
   *
   * @param string $url   Target of the button
   * @param string $label Label of the button, plain text
   *
   * @return string
   */
  private function buttonMarkup(string $url, string $label): string {
    return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;"><tr>'
      . '<td align="center" bgcolor="#0d6efd" style="background-color:#0d6efd;border-radius:6px;">'
      . '<a class="tcn-button" href="' . $this->escape($url) . '" style="display:inline-block;padding:13px 30px;' . self::FONT . 'font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">' . $this->colored($this->escape($label), 'color:#ffffff;') . '</a>'
      . '</td></tr></table>';
  }

  //---------------------------------------------------------------------------
  /**
   * Sets the color on the text of a link too. Some mail clients replace the
   * color of the link itself, e.g. with the one for visited links.
   *
   * @param string $html  Content of the link
   * @param string $color Color declaration
   *
   * @return string
   */
  private function colored(string $html, string $color = self::LINK_COLOR): string {
    return '<span style="' . $color . '">' . $html . '</span>';
  }

  //---------------------------------------------------------------------------
  /**
   * The markup of the name in the copyright bar.
   *
   * @return string Empty if there is no name
   */
  private function copyrightMarkup(): string {
    if ($this->copyrightName === '') {
      return '';
    }
    $name = $this->escape($this->copyrightName);
    return $this->copyrightUrl === '' ? $name : '<a href="' . $this->escape($this->copyrightUrl) . '" style="' . self::LINK_STYLE . '">' . $this->colored($name) . '</a>';
  }

  //---------------------------------------------------------------------------
  /**
   * Escapes a plain text value for HTML.
   *
   * @param string $value Plain text
   *
   * @return string
   */
  private function escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }

  //---------------------------------------------------------------------------
  /**
   * The link below the card, for mail clients in which the button does not work.
   *
   * @param string $url  Target of the button
   * @param string $note Sentence above the link, plain text
   *
   * @return string
   */
  private function fallbackMarkup(string $url, string $note): string {
    return '<p style="margin:0 0 8px;">' . $this->escape($note) . '</p>'
      . '<p style="margin:0 0 20px;word-break:break-all;"><a href="' . $this->escape($url) . '" style="' . self::LINK_STYLE . '">' . $this->colored($this->escape($url)) . '</a></p>';
  }

  //---------------------------------------------------------------------------
  /**
   * Replaces all placeholders of an HTML document in one pass, so that inserted
   * values are never searched for placeholders again. Values are HTML-escaped.
   * Inside link targets they are URL-encoded instead, except %app_url%, which
   * is a URL itself. Unknown placeholders are left as they are.
   *
   * @param string                $html   Document with placeholders
   * @param array<string, string> $values Placeholder name => plain text
   * @param array<string, string> $markup Placeholder name => ready HTML
   *
   * @return string
   */
  private function fill(string $html, array $values, array $markup): string {
    return (string) preg_replace_callback(self::PLACEHOLDER_PATTERN, function (array $match) use ($values, $markup): string {
      if (!isset($match[3])) {
        $target = (string) preg_replace_callback('/%([a-z0-9_]+)%/', function (array $inner) use ($values): string {
          if (!isset($values[$inner[1]])) {
            return $inner[0];
          }
          return $inner[1] === 'app_url' ? $this->escape($values[$inner[1]]) : rawurlencode($values[$inner[1]]);
        }, $match[2]);
        return 'href=' . $match[1] . $target . $match[1];
      }
      $name = $match[3];
      if (isset($markup[$name])) {
        return $markup[$name];
      }
      return isset($values[$name]) ? $this->escape($values[$name]) : $match[0];
    }, $html);
  }

  //---------------------------------------------------------------------------
  /**
   * Reads a fragment of a language, or the English one if it does not exist.
   *
   * @param string $language Normalized language name
   * @param string $file     File name
   *
   * @return string
   *
   * @throws TemplateException If the English file is missing too
   */
  private function fragment(string $language, string $file): string {
    $path = $this->templateDir . '/' . $language . '/' . $file;
    if (!is_file($path)) {
      $path = $this->templateDir . '/' . self::DEFAULT_LANGUAGE . '/' . $file;
    }
    return trim($this->read($path));
  }

  //---------------------------------------------------------------------------
  /**
   * Reads the core.php of a language.
   *
   * @param string $language Normalized language name
   *
   * @return array<mixed> Empty if the language has no core.php
   */
  private function loadTexts(string $language): array {
    $file = $this->languageDir . '/' . $language . '/core.php';
    if (!is_file($file)) {
      return [];
    }
    // "include", not "include_once": the application or another renderer may have loaded the file before
    return (static function (string $file): array {
      $LANG = [];
      include $file;
      return $LANG;
    })($file);
  }

  //---------------------------------------------------------------------------
  /**
   * Checks a language name, which is part of file paths and comes from a user
   * option.
   *
   * @param string $language Language name
   *
   * @return string The name, or "english" if it is not a language folder
   */
  private function normalizeLanguage(string $language): string {
    return preg_match('/^[a-z]+$/D', $language) === 1 && is_dir($this->languageDir . '/' . $language) ? $language : self::DEFAULT_LANGUAGE;
  }

  //---------------------------------------------------------------------------
  /**
   * Replaces the placeholders of a plain text, e.g. a subject, in one pass.
   *
   * @param string                $text   Text with placeholders
   * @param array<string, string> $values Placeholder name => plain text
   *
   * @return string
   */
  private function plain(string $text, array $values): string {
    return (string) preg_replace_callback('/%([a-z0-9_]+)%/', static fn(array $match): string => $values[$match[1]] ?? $match[0], $text);
  }

  //---------------------------------------------------------------------------
  /**
   * Reads a template file without byte order mark.
   *
   * @param string $path File to read
   *
   * @return string
   *
   * @throws TemplateException If the file cannot be read
   */
  private function read(string $path): string {
    $content = is_file($path) ? file_get_contents($path) : false;
    if ($content === false) {
      throw new TemplateException("Missing template file: $path");
    }
    return str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
  }

  //---------------------------------------------------------------------------
  /**
   * The name used in the greeting: first and last name, else the username.
   *
   * @param array{username: string, firstname?: string, lastname?: string} $recipient The recipient
   *
   * @return string
   */
  private function recipientName(array $recipient): string {
    $name = trim(trim($recipient['firstname'] ?? '') . ' ' . trim($recipient['lastname'] ?? ''));
    return $name !== '' ? $name : $recipient['username'];
  }

  //---------------------------------------------------------------------------
  /**
   * Removes line breaks from a subject.
   *
   * @param string $text Subject
   *
   * @return string
   */
  private function singleLine(string $text): string {
    return trim((string) preg_replace('/[\r\n]+/', ' ', $text));
  }

  //---------------------------------------------------------------------------
  /**
   * Adds the inline styles to a fragment and builds its boxes, so that the
   * language files contain no styling.
   *
   * @param string $fragment Fragment as read from its file
   *
   * @return string
   */
  private function style(string $fragment): string {
    $fragment = (string) preg_replace_callback('/%box_start%(.*?)%box_end%/s', static function (array $match): string {
      return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr>'
        . '<td bgcolor="#252525" style="padding:12px 16px;background-color:#252525;border-left:3px solid #0d6efd;border-radius:4px;' . self::FONT . 'font-size:15px;line-height:1.6;color:#dee2e6;">'
        . str_replace('<p>', '<p style="margin:4px 0;">', $match[1])
        . '</td></tr></table>';
    }, $fragment);
    // A marker without its partner is dropped
    $fragment = str_replace(['%box_start%', '%box_end%', '<p>'], ['', '', '<p style="margin:0 0 16px;">'], $fragment);
    return (string) preg_replace('/<a\s(?![^>]*\bstyle=)([^>]*)>(.*?)<\/a>/is', '<a style="' . self::LINK_STYLE . '" $1>' . $this->colored('$2') . '</a>', $fragment);
  }

  //---------------------------------------------------------------------------
  /**
   * A text of the language files.
   *
   * @param array<mixed> $texts Language texts
   * @param string       $key   Language key
   *
   * @return string The key itself if there is no such text
   */
  private function text(array $texts, string $key): string {
    return isset($texts[$key]) && is_string($texts[$key]) ? $texts[$key] : $key;
  }

  //---------------------------------------------------------------------------
  /**
   * Turns the HTML of the email content into plain text. Link addresses are
   * kept: "label (address)", or the address alone if it is the label.
   *
   * @param string $html HTML content
   *
   * @return string
   */
  private function toPlainText(string $html): string {
    // Line breaks of the source files have no meaning in HTML
    $text = (string) preg_replace('/[ \t\r\n]+/', ' ', $html);
    $text = (string) preg_replace_callback('/<a\b[^>]*?\bhref=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', static function (array $match): string {
      $label = trim(strip_tags($match[3]));
      if ($label === '' || html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8') === html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')) {
        return $match[2];
      }
      return $label . ' (' . $match[2] . ')';
    }, $text);
    $text = (string) preg_replace('/<li\b[^>]*>/i', "\n- ", $text);
    $text = (string) preg_replace('/<br\b[^>]*>|<\/(tr|div)>/i', "\n", $text);
    $text = (string) preg_replace('/<\/(p|h[1-6]|table|ul|ol)>/i', "\n\n", $text);
    $text = (string) preg_replace('/<\/t[dh]>/i', ' ', $text);
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace("\u{00A0}", ' ', $text);
    $text = (string) preg_replace(['/[ \t]+/', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $text);
    return trim($text) . "\n";
  }
}
