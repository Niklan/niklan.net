<?php

declare(strict_types=1);

namespace Drupal\app_log\Processor;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Keeps log timestamps in UTC whatever timezone the request switched PHP to.
 */
final readonly class UtcTimezoneProcessor implements ProcessorInterface {

  public function __construct(
    private \DateTimeZone $utc = new \DateTimeZone('UTC'),
  ) {}

  #[\Override]
  public function __invoke(LogRecord $record): LogRecord {
    return $record->with(datetime: $record->datetime->setTimezone($this->utc));
  }

}
