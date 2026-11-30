<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser\Filter;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Filter\BotFilter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(BotFilter::class)]
final class BotFilterTest extends UnitTestCase {

  public function testIgnoresBots(): void {
    $report = new BrowserReport(BrowserReportType::Error, userAgent: 'curl/8.5.0');

    self::assertTrue(new BotFilter()->isIgnored($report));
  }

  public function testKeepsRealBrowsers(): void {
    $report = new BrowserReport(
      BrowserReportType::Error,
      userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14.5; rv:131.0) Gecko/20100101 Firefox/131.0',
    );

    self::assertFalse(new BotFilter()->isIgnored($report));
  }

}
