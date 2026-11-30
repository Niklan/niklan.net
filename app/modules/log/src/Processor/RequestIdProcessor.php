<?php

declare(strict_types=1);

namespace Drupal\app_log\Processor;

use Drupal\app_contract\Contract\RequestId\RequestIdProvider;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Stamps every log record with the id of the current request (or CLI run).
 */
final readonly class RequestIdProcessor implements ProcessorInterface {

  public function __construct(
    private RequestIdProvider $requestIdProvider,
  ) {}

  #[\Override]
  public function __invoke(LogRecord $record): LogRecord {
    $record->extra['request_id'] = $this->requestIdProvider->get();

    return $record;
  }

}
