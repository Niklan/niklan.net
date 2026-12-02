<?php

declare(strict_types=1);

namespace Drupal\app_log\Contract\Browser;

interface BrowserLogConfiguration {

  /**
   * @return list<\Drupal\app_log\Contract\Browser\BrowserReportFilter>
   */
  public function filters(): array;

  /**
   * @return list<\Drupal\app_log\Contract\Browser\BrowserReportLevelRule>
   *   In order: the first rule returning a level wins.
   */
  public function levelRules(): array;

}
