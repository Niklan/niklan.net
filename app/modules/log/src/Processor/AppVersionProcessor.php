<?php

declare(strict_types=1);

namespace Drupal\app_log\Processor;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Stamps every log record with the version of the running application.
 */
final readonly class AppVersionProcessor implements ProcessorInterface {

  public function __construct(
    private GitReleaseProvider $appReleaseProvider,
  ) {}

  #[\Override]
  public function __invoke(LogRecord $record): LogRecord {
    $record->extra['app_version'] = $this->appReleaseProvider->version();

    return $record;
  }

}
