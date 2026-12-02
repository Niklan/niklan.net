<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Contract\Browser\BrowserReportLevelRule;
use Monolog\Level;

/**
 * Everything but uncaught errors is a warning: the page keeps working.
 *
 * A slow page is not broken, so it is a notice: worth seeing, below a warning.
 */
final readonly class ReportTypeLevelRule implements BrowserReportLevelRule {

  #[\Override]
  public function level(BrowserReport $report): ?Level {
    return match ($report->type) {
      BrowserReportType::Error, BrowserReportType::UnhandledRejection => NULL,
      BrowserReportType::Performance => Level::Notice,
      default => Level::Warning,
    };
  }

}
