<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

/**
 * Hides personal data and secrets in text sent by the browser.
 */
final readonly class Redactor {

  private const string SENSITIVE_PARAMETER = '/(^|[?&;\s])([^=&\s#"\']*(?:token|key|pass|secret|auth|session|sid|jwt|code|mail|phone)[^=&\s#"\']*)=([^&\s#"\']*)/i';
  private const string EMAIL = '/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/';

  public function redact(string $text): string {
    $text = (string) \preg_replace(self::SENSITIVE_PARAMETER, '$1$2=[redacted]', $text);

    return (string) \preg_replace(self::EMAIL, '[email]', $text);
  }

}
