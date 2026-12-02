<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Contract\Browser\BrowserReportLevelRule;
use Monolog\Level;

/**
 * Browser extensions are not our code, whatever went wrong in them.
 */
final readonly class ExtensionLevelRule implements BrowserReportLevelRule {

  #[\Override]
  public function level(BrowserReport $report): ?Level {
    return \preg_match('/\b[a-z-]+-extension:\/\//', $report->source . ' ' . $report->stack) === 1
      ? Level::Info
      : NULL;
  }

}
