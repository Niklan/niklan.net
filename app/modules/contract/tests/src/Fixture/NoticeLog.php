<?php

declare(strict_types=1);

namespace Drupal\Tests\app_contract\Fixture;

use Drupal\app_contract\Logging\OperationLog;
use Psr\Log\LogLevel;

/**
 * Concrete wide log with a non-default level mapping for tests.
 */
final class NoticeLog extends OperationLog {

  public const string MESSAGE = 'Test: notice operation';

  /**
   * @param array<string, mixed> $data
   */
  public static function start(array $data = []): self {
    return new self(['operation' => 'test_notice'] + $data);
  }

  /**
   * {@inheritdoc}
   */
  protected function getMessage(): string {
    return self::MESSAGE;
  }

  /**
   * {@inheritdoc}
   */
  protected function level(): string {
    return LogLevel::NOTICE;
  }

}
