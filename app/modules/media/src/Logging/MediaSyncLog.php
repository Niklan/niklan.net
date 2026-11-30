<?php

declare(strict_types=1);

namespace Drupal\app_media\Logging;

use Drupal\app_contract\Logging\OperationLog;
use Psr\Log\LogLevel;

/**
 * Wide log of one media synchronization.
 *
 * `outcome` is `success` unless something went wrong; `action` tells whether
 * an existing media entity was reused or a new one was created.
 */
final class MediaSyncLog extends OperationLog {

  public const string MESSAGE = 'Media: synchronization';

  public function withMediaId(int $media_id): self {
    return $this->set('mid', $media_id);
  }

  public function withFileId(int $file_id): self {
    return $this->set('fid', $file_id);
  }

  public function withMime(string $mime_type): self {
    return $this->set('mime', $mime_type);
  }

  public function withMediaType(string $media_type): self {
    return $this->set('media_type', $media_type);
  }

  public function withAction(string $action): self {
    return $this->set('action', $action);
  }

  public static function start(string $path): self {
    return new self([
      'operation' => 'media_sync',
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
      // Known limitations and bad input, not failures of the operation.
      'unsupported_external', 'unsupported_type', 'invalid_youtube_url' => LogLevel::WARNING,
      default => parent::level(),
    };
  }

}
