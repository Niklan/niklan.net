<?php

declare(strict_types=1);

namespace Drupal\app_log\Hook;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Drupal\app_log\Browser\BrowserLogSettings;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;

#[Hook('page_attachments')]
final readonly class BrowserLogAttachments {

  public function __construct(
    private Settings $settings,
    private GitReleaseProvider $appReleaseProvider,
  ) {}

  /**
   * @param array<string, mixed> $attachments
   * @phpstan-param array{'#attached'?: array{library?: list<string>, drupalSettings?: array<string, mixed>, ...}, ...} $attachments
   */
  public function __invoke(array &$attachments): void {
    if (!BrowserLogSettings::fromSettings($this->settings)->enabled) {
      return;
    }

    $attachments['#attached']['library'][] = 'app_log/browser';
    $attachments['#attached']['drupalSettings']['appLog'] = [
      'endpoint' => Url::fromRoute('app_log.browser')->toString(collect_bubbleable_metadata: TRUE)->getGeneratedUrl(),
      // Cached with the page on purpose: tells reports from stale pages.
      'version' => $this->appReleaseProvider->version() ?? '',
    ];
  }

}
