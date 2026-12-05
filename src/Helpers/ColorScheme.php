<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Color Scheme
 *
 * Single source of truth for the available color schemes and for resolving
 * which one applies to a request. The site-wide default lives in the
 * `colorScheme` config key; a valid per-user override wins over it.
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 6.3.0
 */
final class ColorScheme
{
  public const CLASSIC = 'classic';
  public const SUBTLE  = 'subtle';

  /** @var list<string> */
  private const SCHEMES = [self::CLASSIC, self::SUBTLE];

  //---------------------------------------------------------------------------
  /**
   * All registered color scheme identifiers.
   *
   * @return list<string>
   */
  public static function all(): array {
    return self::SCHEMES;
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the given identifier is a registered color scheme.
   *
   * @param string $scheme Scheme identifier to check
   *
   * @return bool True if the scheme is registered
   */
  public static function isValid(string $scheme): bool {
    return in_array($scheme, self::SCHEMES, true);
  }

  //---------------------------------------------------------------------------
  /**
   * Resolve the effective color scheme.
   *
   * A valid user override wins over the site-wide default. Empty or unknown
   * values fall through to the next level, and Classic is the final fallback,
   * so an existing installation without the config key keeps its appearance.
   *
   * @param string|null $userScheme   Per-user override, if any
   * @param string|null $globalScheme Site-wide default, if any
   *
   * @return string Effective scheme identifier
   */
  public static function resolve(?string $userScheme, ?string $globalScheme): string {
    if ($userScheme !== null && self::isValid($userScheme)) {
      return $userScheme;
    }
    if ($globalScheme !== null && self::isValid($globalScheme)) {
      return $globalScheme;
    }
    return self::CLASSIC;
  }
}
