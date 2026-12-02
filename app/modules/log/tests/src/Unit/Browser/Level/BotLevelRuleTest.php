<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser\Level;

use Drupal\app_log\Browser\BrowserContext;
use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Level\BotLevelRule;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(BotLevelRule::class)]
final class BotLevelRuleTest extends UnitTestCase {

  private const string CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';

  #[DataProvider('userAgentProvider')]
  public function testUserAgent(string $user_agent, ?Level $level): void {
    $report = new BrowserReport(BrowserReportType::Error, userAgent: $user_agent);

    self::assertSame($level, new BotLevelRule()->level($report));
  }

  public function testAutomatedBrowserWithNormalUserAgent(): void {
    $report = new BrowserReport(BrowserReportType::Error, userAgent: self::CHROME, context: new BrowserContext(webdriver: TRUE));

    self::assertSame(Level::Debug, new BotLevelRule()->level($report));
  }

  /**
   * @return iterable<string, array{string, ?\Monolog\Level}>
   */
  public static function userAgentProvider(): iterable {
    yield 'Googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', Level::Debug];
    yield 'AhrefsBot' => ['Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)', Level::Debug];
    yield 'headless Chrome' => [
      'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/127.0.0.0 Safari/537.36',
      Level::Debug,
    ];
    yield 'Lighthouse' => [
      'Mozilla/5.0 (Linux; Android 11) Chrome/120.0.0.0 Mobile Safari/537.36 Chrome-Lighthouse',
      Level::Debug,
    ];
    yield 'curl' => ['curl/8.5.0', Level::Debug];
    yield 'Python requests' => ['python-requests/2.31.0', Level::Debug];
    yield 'no user agent' => ['', Level::Debug];
    yield 'Chrome' => [self::CHROME, NULL];
    yield 'Firefox' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14.5; rv:131.0) Gecko/20100101 Firefox/131.0', NULL];
    yield 'Safari on iPhone' => [
      'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1',
      NULL,
    ];
  }

}
