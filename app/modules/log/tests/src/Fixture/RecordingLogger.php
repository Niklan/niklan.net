<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Fixture;

use Psr\Log\AbstractLogger;

final class RecordingLogger extends AbstractLogger {

  /**
   * @var list<array{level: mixed, message: string|\Stringable, context: array<mixed>}>
   */
  public array $records = [];

  #[\Override]
  public function log($level, \Stringable|string $message, array $context = []): void {
    $this->records[] = ['level' => $level, 'message' => $message, 'context' => $context];
  }

}
