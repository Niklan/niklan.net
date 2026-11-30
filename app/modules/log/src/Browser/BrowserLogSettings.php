<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

use Drupal\app_log\Exception\InvalidSettingException;
use Drupal\Core\Site\Settings;

/**
 * Browser logging settings from `$settings['app_log_browser_*']`.
 */
final readonly class BrowserLogSettings {

  public function __construct(
    public bool $enabled = FALSE,
    public int $limit = 30,
  ) {}

  /**
   * @throws \Drupal\app_log\Exception\InvalidSettingException
   */
  public static function fromSettings(Settings $settings): self {
    $enabled = $settings->get('app_log_browser_enabled', default: FALSE);
    if (!\is_bool($enabled)) {
      throw new InvalidSettingException('The app_log_browser_enabled setting must be a boolean.');
    }

    $limit = $settings->get('app_log_browser_limit', 30);
    if (!\is_int($limit)) {
      throw new InvalidSettingException('The app_log_browser_limit setting must be an integer.');
    }

    return new self($enabled, $limit);
  }

}
