<?php

declare(strict_types=1);

namespace Drupal\app_log\Processor;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Adds how the code was invoked: the HTTP method and route, or the SAPI.
 *
 * The route name groups records better than `request_uri`, which varies with
 * query strings and path arguments; the parameters tell which entity it was.
 */
final readonly class RequestContextProcessor implements ProcessorInterface {

  public function __construct(
    private RequestStack $requestStack,
    private string $sapi = \PHP_SAPI,
  ) {}

  #[\Override]
  public function __invoke(LogRecord $record): LogRecord {
    $record->extra['sapi'] = $this->sapi;

    // Drush bootstraps a synthetic GET request; it says nothing about how the
    // code was really invoked.
    $request = $this->sapi === 'cli'
        ? NULL
        : $this->requestStack->getCurrentRequest();
    if ($request instanceof Request) {
      $record->extra['http_method'] = $request->getMethod();
      $record->extra['route'] = $request->attributes->get('_route');
      // Raw (string) values, as in the URL: the upcast attributes hold
      // entity objects that must not leak into a log record.
      $raw_variables = $request->attributes->get('_raw_variables');
      $record->extra['route_params'] = $raw_variables instanceof InputBag
          ? $raw_variables->all()
          : [];
    }

    return $record;
  }

}
