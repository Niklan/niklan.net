<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser\Filter;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\Level\BotLevelRule;
use Drupal\app_log\Contract\Browser\BrowserReportFilter;

final readonly class BotFilter implements BrowserReportFilter {

  #[\Override]
  public function isIgnored(BrowserReport $report): bool {
    return new BotLevelRule()->level($report) !== NULL;
  }

}
