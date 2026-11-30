<?php

declare(strict_types=1);

namespace Drupal\app_log\Controller;

use Drupal\app_log\Browser\BrowserLogSettings;
use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportLogger;
use Drupal\app_log\Exception\InvalidBrowserReportException;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Site\Settings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Accepts reports from the browser.
 *
 * Telemetry comes from anonymous visitors, so the route has no permission and
 * no CSRF token; abuse is limited by the flood control and the body size.
 */
#[Route(
  path: '/api/log/browser',
  name: 'app_log.browser',
  requirements: ['_access' => 'TRUE'],
  options: ['no_cache' => TRUE],
  methods: ['POST'],
)]
final readonly class BrowserLogController {

  public const string FLOOD_EVENT = 'app_log.browser';
  private const int FLOOD_WINDOW = 60;
  private const int MAX_BYTES = 32_768;

  public function __construct(
    private Settings $settings,
    private FloodInterface $flood,
    private BrowserReportLogger $browserReportLogger,
  ) {}

  public function __invoke(Request $request): Response {
    $settings = BrowserLogSettings::fromSettings($this->settings);

    // The endpoint pretends not to exist, so the client stops sending.
    if (!$settings->enabled) {
      return new Response(status: Response::HTTP_NOT_FOUND);
    }

    if (!$this->flood->isAllowed(self::FLOOD_EVENT, $settings->limit, self::FLOOD_WINDOW)) {
      return new Response(
        status: Response::HTTP_TOO_MANY_REQUESTS,
        headers: ['Retry-After' => (string) self::FLOOD_WINDOW],
      );
    }

    $this->flood->register(self::FLOOD_EVENT, self::FLOOD_WINDOW);

    $content = (string) $request->getContent();

    if (\strlen($content) > self::MAX_BYTES) {
      return new Response(status: Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
    }

    try {
      $report = BrowserReport::fromPayload(
        \json_decode($content, associative: TRUE, flags: \JSON_THROW_ON_ERROR),
        (string) $request->headers->get('User-Agent'),
      );
    }
    catch (\JsonException | InvalidBrowserReportException) {
      return new Response(status: Response::HTTP_BAD_REQUEST);
    }

    $this->browserReportLogger->log($report);

    return new Response(status: Response::HTTP_NO_CONTENT);
  }

}
