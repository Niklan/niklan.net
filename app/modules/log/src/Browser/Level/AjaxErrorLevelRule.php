<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Contract\Browser\BrowserReportLevelRule;
use Monolog\Level;

/**
 * Drupal AJAX failures are already logged by the server, with more detail.
 */
final readonly class AjaxErrorLevelRule implements BrowserReportLevelRule {

  #[\Override]
  public function level(BrowserReport $report): ?Level {
    if (\str_contains($report->message, 'HTTP Result Code:')) {
      return Level::Warning;
    }

    return \str_contains($report->message, 'An AJAX HTTP request terminated abnormally.')
      ? Level::Notice
      : NULL;
  }

}
