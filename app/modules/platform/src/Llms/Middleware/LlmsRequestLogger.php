<?php

declare(strict_types=1);

namespace Drupal\app_platform\Llms\Middleware;

use Drupal\app_platform\Logging\LlmsRequestLog;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[AutoconfigureTag('http_middleware', ['priority' => 210])]
final readonly class LlmsRequestLogger implements HttpKernelInterface {

  public function __construct(
    private HttpKernelInterface $httpKernel,
    #[Autowire(service: 'logger.channel.app_platform.llms')]
    private LoggerInterface $logger,
  ) {}

  #[\Override]
  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    $log = LlmsRequestLog::start($request);
    $is_llms = $type === self::MAIN_REQUEST && $request->getRequestFormat() === 'llms';

    try {
      $response = $this->httpKernel->handle($request, $type, $catch);

      if ($is_llms) {
        $log->withResponse(
          status: $response->getStatusCode(),
          cache: (string) $response->headers->get('X-Drupal-Cache', 'NONE'),
        );
      }

      return $response;
    }
    catch (\Throwable $exception) {
      $log->withOutcome('exception')->withError($exception);
      throw $exception;
    }
    finally {
      if ($is_llms) {
        $log->commit($this->logger);
      }
    }
  }

}
