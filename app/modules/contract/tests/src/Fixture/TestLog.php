<?php

declare(strict_types=1);

namespace Drupal\Tests\app_contract\Fixture;

use Drupal\app_contract\Logging\OperationLog;

/**
 * Concrete wide log for tests.
 */
final class TestLog extends OperationLog {

  public const string MESSAGE = 'Test: operation';

  /**
   * @param array<string, mixed> $data
   */
  public static function start(array $data = []): static {
    return new static(['operation' => 'test'] + $data);
  }

  /**
   * {@inheritdoc}
   */
  protected function getMessage(): string {
    return self::MESSAGE;
  }

}
