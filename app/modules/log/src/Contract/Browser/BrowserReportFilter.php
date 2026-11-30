<?php

declare(strict_types=1);

namespace Drupal\app_log\Contract\Browser;

use Drupal\app_log\Browser\BrowserReport;

/**
 * Drops browser reports that are not worth logging.
 */
interface BrowserReportFilter {

  public function isIgnored(BrowserReport $report): bool;

}
