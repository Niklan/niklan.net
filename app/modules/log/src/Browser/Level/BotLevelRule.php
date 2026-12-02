<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Contract\Browser\BrowserReportLevelRule;
use Monolog\Level;

/**
 * Crawlers, scanners and automated browsers.
 *
 * They load scripts in odd ways and report errors a real visitor never sees.
 */
final readonly class BotLevelRule implements BrowserReportLevelRule {

  private const string USER_AGENT = '/bot|crawl|spider|slurp|headless|lighthouse|pagespeed|phantomjs|facebookexternalhit|scan|python|curl|wget|httpclient|okhttp|go-http|java\/|scrapy|axios|node-fetch/i';

  #[\Override]
  public function level(BrowserReport $report): ?Level {
    return $report->context->webdriver
      || $report->userAgent === ''
      || \preg_match(self::USER_AGENT, $report->userAgent) === 1
      ? Level::Debug
      : NULL;
  }

}
