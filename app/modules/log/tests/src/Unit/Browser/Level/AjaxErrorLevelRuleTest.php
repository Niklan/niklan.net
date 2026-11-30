<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Level\AjaxErrorLevelRule;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(AjaxErrorLevelRule::class)]
final class AjaxErrorLevelRuleTest extends UnitTestCase {

  private const string AJAX_ERROR = "Uncaught AjaxError: \nAn AJAX HTTP error occurred.\nHTTP Result Code: ";

  #[DataProvider('messageProvider')]
  public function testLevelFromStatus(string $message, ?Level $level): void {
    self::assertSame($level, new AjaxErrorLevelRule()->level(new BrowserReport(BrowserReportType::Error, $message)));
  }

  /**
   * @return iterable<string, array{string, ?\Monolog\Level}>
   */
  public static function messageProvider(): iterable {
    yield 'server error' => [self::AJAX_ERROR . '500', Level::Warning];
    yield 'client error' => [self::AJAX_ERROR . '422', Level::Warning];
    yield 'aborted' => ["Uncaught AjaxError: \nAn AJAX HTTP request terminated abnormally.", Level::Notice];
    yield 'not an AJAX error' => ['Uncaught TypeError: x is undefined', NULL];
  }

}
