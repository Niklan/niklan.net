<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

use Drupal\app_log\Contract\Browser\BrowserLogConfiguration;
use Drupal\app_log\Logging\BrowserReportLog;
use Monolog\Level;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Filters browser reports, resolves their level and commits the wide log.
 */
final readonly class BrowserReportLogger {

  public function __construct(
    #[Autowire(service: 'logger.channel.app_log_browser')]
    private LoggerInterface $logger,
    private BrowserLogConfiguration $configuration,
    private Redactor $redactor,
  ) {}

  public function log(BrowserReport $report): void {
    foreach ($this->configuration->filters() as $filter) {
      if ($filter->isIgnored($report)) {
        return;
      }
    }

    BrowserReportLog::start($report, $this->redactor)
      ->withLevel($this->level($report)->toPsrLogLevel())
      ->commit($this->logger);
  }

  private function level(BrowserReport $report): Level {
    foreach ($this->configuration->levelRules() as $rule) {
      $level = $rule->level($report);
      if ($level !== NULL) {
        return $level;
      }
    }

    return Level::Error;
  }

}
