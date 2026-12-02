<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser\Level;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Level\ForeignScriptLevelRule;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ForeignScriptLevelRule::class)]
final class ForeignScriptLevelRuleTest extends UnitTestCase {

  private const string PAGE = 'https://example.com/node/1';

  #[DataProvider('errorProvider')]
  public function testLevel(BrowserReport $error, ?Level $level): void {
    self::assertSame($level, new ForeignScriptLevelRule()->level($error));
  }

  /**
   * @return iterable<string, array{\Drupal\app_log\Browser\BrowserReport, ?\Monolog\Level}>
   */
  public static function errorProvider(): iterable {
    yield 'own script' => [self::error(source: 'https://example.com/app.js', line: 1), NULL];
    yield 'no source but own stack' => [self::error(line: 3, stack: 'ReferenceError: x'), NULL];
    yield 'own script in a rejection stack' => [
      self::error(BrowserReportType::UnhandledRejection, stack: "Error: x\n    at f (https://example.com/app.js:1:2)"),
      NULL,
    ];
    yield 'rejection without stack' => [self::error(BrowserReportType::UnhandledRejection), NULL];
    yield 'foreign script' => [self::error(source: 'https://js.stripe.com/v3/', line: 1), Level::Warning];
    yield 'foreign script in a rejection stack' => [
      self::error(BrowserReportType::UnhandledRejection, stack: "Error: x\n    at f (https://js.stripe.com/v3/:1:2)"),
      Level::Warning,
    ];
    yield 'muted cross-origin error' => [self::error(), Level::Warning];
  }

  private static function error(BrowserReportType $type = BrowserReportType::Error, string $source = '', int $line = 0, string $stack = ''): BrowserReport {
    return new BrowserReport($type, 'Script error.', $source, $line, stack: $stack, page: self::PAGE);
  }

}
