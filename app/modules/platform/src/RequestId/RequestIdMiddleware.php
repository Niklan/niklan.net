<?php

declare(strict_types=1);

namespace Drupal\app_platform\RequestId;

use Drupal\app_contract\Contract\RequestId\RequestIdProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Exposes the request id to the caller and to the page.
 *
 * Runs above the page cache (priority 250) so a cached response is stamped
 * with the id of the request that is being answered, not of the one that
 * filled the cache.
 */
final readonly class RequestIdMiddleware implements HttpKernelInterface {

  public function __construct(
    private HttpKernelInterface $httpKernel,
    private RequestIdResolver $requestIdResolver,
  ) {}

  #[\Override]
  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    if ($type !== self::MAIN_REQUEST) {
      return $this->httpKernel->handle($request, $type, $catch);
    }

    $request_id = $this->requestIdResolver->fromRequest($request);
    $request->headers->set(RequestIdProvider::HEADER, $request_id);

    $response = $this->httpKernel->handle($request, $type, $catch);
    $response->headers->set(RequestIdProvider::HEADER, $request_id);
    $response->headers->set('Server-Timing', \sprintf('request-id;desc="%s"', $request_id), replace: FALSE);

    return $response;
  }

}
