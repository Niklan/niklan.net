<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Level\ReportTypeLevelRule;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ReportTypeLevelRule::class)]
final class ReportTypeLevelRuleTest extends UnitTestCase {

  #[DataProvider('typeProvider')]
  public function testLevel(BrowserReportType $type, ?Level $level): void {
    self::assertSame($level, new ReportTypeLevelRule()->level(new BrowserReport($type)));
  }

  /**
   * @return iterable<string, array{\Drupal\app_log\Browser\BrowserReportType, ?\Monolog\Level}>
   */
  public static function typeProvider(): iterable {
    yield 'uncaught error' => [BrowserReportType::Error, NULL];
    yield 'unhandled rejection' => [BrowserReportType::UnhandledRejection, NULL];
    yield 'resource' => [BrowserReportType::Resource, Level::Warning];
    yield 'deprecation' => [BrowserReportType::Deprecation, Level::Warning];
    yield 'intervention' => [BrowserReportType::Intervention, Level::Warning];
    yield 'console' => [BrowserReportType::Console, Level::Warning];
    yield 'performance' => [BrowserReportType::Performance, Level::Notice];
  }

}
