<?php

declare(strict_types=1);

namespace Drupal\app_file\Logging;

use Drupal\app_contract\Logging\OperationLog;
use Psr\Log\LogLevel;

/**
 * Wide log of one file synchronization.
 *
 * `outcome` is `success` unless something went wrong; `action` tells what
 * happened to the file on success (reused, restored or created).
 */
final class FileSyncLog extends OperationLog {

  public const string MESSAGE = 'File: synchronization';

  public function withFileId(int $file_id): self {
    return $this->set('fid', $file_id);
  }

  public function withAction(string $action): self {
    return $this->set('action', $action);
  }

  public static function start(string $path): self {
    return new self([
      'operation' => 'file_sync',
      'path' => $path,
      'outcome' => 'success',
    ]);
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
    return match ($this->data['outcome'] ?? NULL) {
      // External URLs are an expected no-op, not a problem.
      'unsupported_external' => LogLevel::DEBUG,
      default => parent::level(),
    };
  }

}
