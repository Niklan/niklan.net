<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Level\ExtensionLevelRule;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ExtensionLevelRule::class)]
final class ExtensionLevelRuleTest extends UnitTestCase {

  #[DataProvider('errorProvider')]
  public function testLevel(string $source, string $stack, ?Level $level): void {
    $error = new BrowserReport(BrowserReportType::Error, source: $source, stack: $stack);

    self::assertSame($level, new ExtensionLevelRule()->level($error));
  }

  /**
   * @return iterable<string, array{string, string, ?\Monolog\Level}>
   */
  public static function errorProvider(): iterable {
    yield 'Chrome extension source' => ['chrome-extension://abc/content.js', '', Level::Info];
    yield 'Firefox extension in stack' => ['', "Error\n    at moz-extension://abc/content.js:1:2", Level::Info];
    yield 'Safari extension source' => ['safari-web-extension://abc/content.js', '', Level::Info];
    yield 'own script' => ['https://example.com/app.js', '', NULL];
  }

}
