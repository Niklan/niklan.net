<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Logging;

use Drupal\app_log\Browser\BrowserContext;
use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Browser\Redactor;
use Drupal\app_log\Logging\BrowserReportLog;
use Drupal\Tests\app_log\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;

#[CoversClass(BrowserReportLog::class)]
final class BrowserReportLogTest extends UnitTestCase {

  public function testEntryMapsReportAndRedacts(): void {
    $logger = new RecordingLogger();

    BrowserReportLog::start(new BrowserReport(
      BrowserReportType::Error,
      'Failed for jane@example.com at https://example.com/reset?token=abc123',
      source: 'https://example.com/app.js?token=abc123',
      line: 10,
      column: 5,
      stack: 'TypeError for jane@example.com',
      page: 'https://example.com/node/1?session=xyz',
      userAgent: 'test-agent',
      pageVersion: '26.11.2',
      context: new BrowserContext(viewport: '1280x720', uptimeMs: 1500),
    ), new Redactor())->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(BrowserReportLog::MESSAGE, $logger->records[0]['message']);
    // With no level rule applied, the base mapping falls back to error.
    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);

    $context = $logger->records[0]['context'];
    self::assertSame('browser_report', $context['operation']);
    self::assertSame('error', $context['kind']);
    self::assertSame('Failed for [email] at https://example.com/reset?token=[redacted]', $context['message']);
    self::assertSame('https://example.com/app.js?token=[redacted]', $context['source']);
    self::assertSame(10, $context['line']);
    self::assertSame(5, $context['column']);
    self::assertSame('TypeError for [email]', $context['stack']);
    self::assertSame('https://example.com/node/1?session=[redacted]', $context['page']);
    self::assertSame('test-agent', $context['user_agent']);
    self::assertSame('26.11.2', $context['page_version']);
    self::assertSame(new BrowserContext(viewport: '1280x720', uptimeMs: 1500)->toArray(), $context['browser']);
  }

  public function testRedactsBrowserDetails(): void {
    $logger = new RecordingLogger();

    BrowserReportLog::start(new BrowserReport(
      BrowserReportType::Error,
      context: new BrowserContext(
        referrer: 'https://example.com/?token=abc',
        query: '?session=xyz&q=jane@example.com',
        breadcrumbs: [
          ['type' => 'request', 'detail' => 'GET /api?token=abc', 'at' => 5],
        ],
      ),
    ), new Redactor())->commit($logger);

    $browser = $logger->records[0]['context']['browser'];
    self::assertSame('https://example.com/?token=[redacted]', $browser['referrer']);
    self::assertSame('?session=[redacted]&q=[email]', $browser['query']);
    self::assertSame([
      ['type' => 'request', 'detail' => 'GET /api?token=[redacted]', 'at' => 5],
    ], $browser['breadcrumbs']);
  }

  public function testPerformanceReportHasNoMessage(): void {
    $logger = new RecordingLogger();

    BrowserReportLog::start(new BrowserReport(
      BrowserReportType::Performance,
      context: new BrowserContext(metric: 'lcp', metricValue: 4200.4),
    ), new Redactor())->commit($logger);

    $context = $logger->records[0]['context'];
    self::assertSame('performance', $context['kind']);
    // The browser produced no message here; the metric is a field.
    self::assertSame('', $context['message']);
    self::assertSame('lcp', $context['browser']['metric']);
    self::assertSame(4200.4, $context['browser']['metric_value']);
  }

  public function testResolvedLevelIsUsed(): void {
    $logger = new RecordingLogger();

    BrowserReportLog::start(new BrowserReport(BrowserReportType::Error), new Redactor())
      ->withLevel(LogLevel::DEBUG)
      ->commit($logger);

    self::assertSame(LogLevel::DEBUG, $logger->records[0]['level']);
  }

}
