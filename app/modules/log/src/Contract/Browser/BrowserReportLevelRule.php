<?php

declare(strict_types=1);

namespace Drupal\app_log\Contract\Browser;

use Drupal\app_log\Browser\BrowserReport;
use Monolog\Level;

/**
 * Picks the log level of a browser report.
 */
interface BrowserReportLevelRule {

  public function level(BrowserReport $report): ?Level;

}
