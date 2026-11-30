<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Contract\Browser\BrowserReportLevelRule;
use Monolog\Level;

/**
 * Cross-origin scripts only expose "Script error." and are not our code.
 */
final readonly class ForeignScriptLevelRule implements BrowserReportLevelRule {

  #[\Override]
  public function level(BrowserReport $report): ?Level {
    return $this->isMuted($report) || $this->isForeign($report)
        ? Level::Warning
        : NULL;
  }

  private function isMuted(BrowserReport $report): bool {
    return $report->type === BrowserReportType::Error
      && $report->source === ''
      && $report->stack === ''
      && $report->line === 0;
  }

  private function isForeign(BrowserReport $report): bool {
    $script = $report->source;
    if ($script === '' && \preg_match('/\bhttps?:\/\/[^\s)]+/', $report->stack, $matches) === 1) {
      $script = $matches[0];
    }

    $script_origin = $this->origin($script);

    return $script_origin !== NULL && $script_origin !== $this->origin($report->page);
  }

  private function origin(string $url): ?string {
    $parts = \parse_url($url);

    return isset($parts['scheme'], $parts['host'])
      ? $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')
      : NULL;
  }

}
