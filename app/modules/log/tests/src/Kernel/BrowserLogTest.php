<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Kernel;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Drupal\app_contract\Contract\RequestId\RequestIdProvider;
use Drupal\app_log\Browser\BrowserContext;
use Drupal\app_log\Controller\BrowserLogController;
use Drupal\app_log\Hook\BrowserLogAttachments;
use Drupal\app_log\Logging\BrowserReportLog;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\app_log\Fixture\FloodStub;
use Drupal\Tests\app_log\Fixture\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[RunTestsInSeparateProcesses]
#[CoversClass(BrowserLogController::class)]
#[CoversClass(BrowserLogAttachments::class)]
final class BrowserLogTest extends KernelTestBase {

  /**
   * @var array<string>
   */
  // phpcs:ignore SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
  protected static $modules = [
    'system',
    'app_contract',
    'app_platform',
    'app_log',
  ];
  private RecordingLogger $logger;

  #[\Override]
  protected function setUp(): void {
    parent::setUp();

    $this->logger = new RecordingLogger();
    $this->container->get('logger.channel.app_log_browser')->addLogger($this->logger);
    $this->container->set('flood', new FloodStub());
  }

  public function testDisabledByDefault(): void {
    self::assertSame(Response::HTTP_NOT_FOUND, $this->post(['type' => 'error'])->getStatusCode());
    self::assertSame([], $this->attachments());
  }

  public function testAttachesLibraryWhenEnabled(): void {
    $this->setSetting('app_log_browser_enabled', TRUE);

    $attachments = $this->attachments();
    $app_release = $this->container->get(GitReleaseProvider::class);
    self::assertInstanceOf(GitReleaseProvider::class, $app_release);

    self::assertSame(['app_log/browser'], $attachments['#attached']['library'] ?? NULL);
    self::assertSame(
      [
        'endpoint' => Url::fromRoute('app_log.browser')->toString(),
        'version' => $app_release->version() ?? '',
      ],
      $attachments['#attached']['drupalSettings']['appLog'] ?? NULL,
    );
  }

  public function testLogsReportedError(): void {
    $this->setSetting('app_log_browser_enabled', TRUE);

    $response = $this->post([
      'type' => 'error',
      'message' => 'Uncaught TypeError: x is undefined',
      'source' => 'https://example.com/app.js',
      'line' => 10,
      'column' => 5,
      'stack' => 'TypeError: x is undefined',
      'page' => 'https://example.com/node/1',
      'pageVersion' => '26.10.1',
      'context' => ['viewport' => '1280x720', 'online' => FALSE, 'unknown' => 'dropped'],
      'unknown' => 'dropped',
    ]);

    self::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
    self::assertCount(1, $this->logger->records);
    ['level' => $level, 'message' => $message, 'context' => $context] = $this->logger->records[0];
    self::assertSame(RfcLogLevel::ERROR, $level);
    self::assertSame(BrowserReportLog::MESSAGE, $message);
    self::assertSame('Uncaught TypeError: x is undefined', $context['message']);
    self::assertSame(10, $context['line']);
    self::assertSame('test-agent', $context['user_agent']);
    self::assertArrayNotHasKey('unknown', $context);
    self::assertSame('26.10.1', $context['page_version']);
    self::assertSame(new BrowserContext(viewport: '1280x720', online: FALSE)->toArray(), $context['browser']);
  }

  public function testLogsBotsAsDebug(): void {
    $this->setSetting('app_log_browser_enabled', TRUE);

    $this->post(['type' => 'error'], request_id: NULL, user_agent: 'Mozilla/5.0 (compatible; Googlebot/2.1)');

    self::assertSame(RfcLogLevel::DEBUG, $this->logger->records[0]['level'] ?? NULL);
  }

  public function testLogsUnderPageRequestId(): void {
    $this->setSetting('app_log_browser_enabled', TRUE);

    $response = $this->post(['type' => 'error'], 'page-request-1');

    self::assertSame('page-request-1', $response->headers->get(RequestIdProvider::HEADER));
  }

  public function testRejectsInvalidPayload(): void {
    $this->setSetting('app_log_browser_enabled', TRUE);

    self::assertSame(Response::HTTP_BAD_REQUEST, $this->post(['type' => 'other'])->getStatusCode());
    self::assertSame(Response::HTTP_BAD_REQUEST, $this->post('not json')->getStatusCode());
    $too_large = ['type' => 'error', 'stack' => \str_repeat('a', 40_000)];
    self::assertSame(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, $this->post($too_large)->getStatusCode());
    self::assertSame([], $this->logger->records);
  }

  public function testLimitsReportsPerIp(): void {
    $this->setSetting('app_log_browser_enabled', TRUE);
    $this->setSetting('app_log_browser_limit', 2);

    $responses = \array_map(
      fn (): Response => $this->post(['type' => 'error']),
      [1, 2, 3],
    );

    self::assertSame([
      Response::HTTP_NO_CONTENT,
      Response::HTTP_NO_CONTENT,
      Response::HTTP_TOO_MANY_REQUESTS,
    ], \array_map(static fn (Response $response): int => $response->getStatusCode(), $responses));
    self::assertSame('60', $responses[2]->headers->get('Retry-After'));
  }

  /**
   * @param array<string, mixed>|string $payload
   */
  private function post(array|string $payload, ?string $request_id = NULL, string $user_agent = 'test-agent'): Response {
    $request = Request::create(
      uri: '/api/log/browser',
      method: 'POST',
      server: ['HTTP_USER_AGENT' => $user_agent],
      content: \is_string($payload) ? $payload : \json_encode($payload, \JSON_THROW_ON_ERROR),
    );
    if ($request_id !== NULL) {
      $request->headers->set(RequestIdProvider::HEADER, $request_id);
    }

    return $this->container->get('http_kernel')->handle($request);
  }

  /**
   * @return array{'#attached'?: array{library?: list<string>, drupalSettings?: array<string, mixed>}}
   */
  private function attachments(): array {
    $attachments = [];
    $this->container->get(BrowserLogAttachments::class)->__invoke($attachments);

    return $attachments;
  }

}
