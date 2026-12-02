<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

use Drupal\app_log\Browser\Level\AjaxErrorLevelRule;
use Drupal\app_log\Browser\Level\BotLevelRule;
use Drupal\app_log\Browser\Level\ExtensionLevelRule;
use Drupal\app_log\Browser\Level\ForeignScriptLevelRule;
use Drupal\app_log\Browser\Level\ReportTypeLevelRule;
use Drupal\app_log\Contract\Browser\BrowserLogConfiguration;

final readonly class DefaultBrowserLogConfiguration implements BrowserLogConfiguration {

  #[\Override]
  public function filters(): array {
    return [];
  }

  #[\Override]
  public function levelRules(): array {
    return [
      new BotLevelRule(),
      new ExtensionLevelRule(),
      new AjaxErrorLevelRule(),
      new ForeignScriptLevelRule(),
      new ReportTypeLevelRule(),
    ];
  }

}
