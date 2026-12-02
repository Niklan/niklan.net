<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser;

use Drupal\app_log\Browser\BrowserContext;
use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportLogger;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Redactor;
use Drupal\app_log\Contract\Browser\BrowserLogConfiguration;
use Drupal\app_log\Contract\Browser\BrowserReportFilter;
use Drupal\app_log\Contract\Browser\BrowserReportLevelRule;
use Drupal\app_log\Logging\BrowserReportLog;
use Drupal\Tests\app_log\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Log\LogLevel;

#[CoversClass(BrowserReportLogger::class)]
final class BrowserReportLoggerTest extends UnitTestCase {

  use ProphecyTrait;

  private RecordingLogger $logger;

  public function testLogsWithContext(): void {
    $this->browserReportLogger()->log(new BrowserReport(
      BrowserReportType::Error,
      "Uncaught TypeError:\n  x is undefined",
      userAgent: 'test-agent',
    ));

    self::assertCount(1, $this->logger->records);
    ['level' => $level, 'message' => $message, 'context' => $context] = $this->logger->records[0];
    self::assertSame(LogLevel::ERROR, $level);
    self::assertSame(BrowserReportLog::MESSAGE, $message);
    self::assertSame("Uncaught TypeError:\n  x is undefined", $context['message']);
    self::assertSame('test-agent', $context['user_agent']);
    self::assertSame('browser_report', $context['operation']);
    self::assertSame('error', $context['kind']);
  }

  public function testRedactsAndAddsPageDetails(): void {
    $this->browserReportLogger()->log(new BrowserReport(
      BrowserReportType::Error,
      'Failed for jane@example.com',
      source: 'https://example.com/reset?token=abc123',
      line: 10,
      column: 5,
      stack: 'TypeError: x is undefined',
      page: 'https://example.com/reset?token=abc123',
      pageVersion: '26.10.1',
      context: new BrowserContext(viewport: '1280x720', uptimeMs: 1500),
    ));

    ['message' => $message, 'context' => $context] = $this->logger->records[0];
    self::assertSame(BrowserReportLog::MESSAGE, $message);
    self::assertSame('Failed for [email]', $context['message']);
    self::assertSame('https://example.com/reset?token=[redacted]', $context['source']);
    self::assertSame('https://example.com/reset?token=[redacted]', $context['page']);
    self::assertSame(10, $context['line']);
    self::assertSame(5, $context['column']);
    self::assertSame('26.10.1', $context['page_version']);
    self::assertSame(new BrowserContext(viewport: '1280x720', uptimeMs: 1500)->toArray(), $context['browser']);
  }

  public function testMessageWithoutErrorText(): void {
    $this->browserReportLogger()->log(new BrowserReport(BrowserReportType::Error));

    self::assertSame(BrowserReportLog::MESSAGE, $this->logger->records[0]['message']);
    self::assertSame('', $this->logger->records[0]['context']['message']);
  }

  public function testSkipsIgnoredErrors(): void {
    $this->browserReportLogger(filters: [$this->filter(ignored: FALSE), $this->filter(ignored: TRUE)])->log(new BrowserReport(BrowserReportType::Error));

    self::assertSame([], $this->logger->records);
  }

  public function testFirstRuleWithLevelWins(): void {
    $rules = [$this->rule(level: NULL), $this->rule(Level::Notice), $this->rule(Level::Critical)];

    $this->browserReportLogger(rules: $rules)->log(new BrowserReport(BrowserReportType::Error));

    self::assertSame(LogLevel::NOTICE, $this->logger->records[0]['level']);
  }

  public function testDefaultsToError(): void {
    $this->browserReportLogger(rules: [$this->rule(level: NULL)])->log(new BrowserReport(BrowserReportType::Error));

    self::assertSame(LogLevel::ERROR, $this->logger->records[0]['level']);
  }

  /**
   * @param list<\Drupal\app_log\Contract\Browser\BrowserReportFilter> $filters
   * @param list<\Drupal\app_log\Contract\Browser\BrowserReportLevelRule> $rules
   */
  private function browserReportLogger(array $filters = [], array $rules = []): BrowserReportLogger {
    $this->logger = new RecordingLogger();

    $configuration = $this->prophesize(BrowserLogConfiguration::class);
    $configuration->filters()->willReturn($filters);
    $configuration->levelRules()->willReturn($rules);

    return new BrowserReportLogger($this->logger, $configuration->reveal(), new Redactor());
  }

  private function filter(bool $ignored): BrowserReportFilter {
    $filter = $this->prophesize(BrowserReportFilter::class);
    $filter->isIgnored(Argument::type(BrowserReport::class))->willReturn($ignored);

    return $filter->reveal();
  }

  private function rule(?Level $level): BrowserReportLevelRule {
    $rule = $this->prophesize(BrowserReportLevelRule::class);
    $rule->level(Argument::type(BrowserReport::class))->willReturn($level);

    return $rule->reveal();
  }

}
