<?php

declare(strict_types=1);

namespace Drupal\Tests\app_contract\Fixture;

use Psr\Log\AbstractLogger;

/**
 * Records every log call instead of discarding it.
 */
final class RecordingLogger extends AbstractLogger {

  /**
   * @var list<array{level: mixed, message: string, context: array<mixed, mixed>}>
   */
  public array $records = [];

  /**
   * {@inheritdoc}
   */
  public function log(mixed $level, string|\Stringable $message, array $context = []): void {
    $this->records[] = [
      'level' => $level,
      'message' => (string) $message,
      'context' => $context,
    ];
  }

}
