<?php

declare(strict_types=1);

namespace Drupal\app_blog\Sync\Domain;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class SyncContext {

  private bool $isForced = FALSE;
  private bool $removeMissing = FALSE;

  /**
   * @param \Psr\Log\LoggerInterface $progress
   *   Human-readable progress for the console. Structured results are written
   *   by the wide logs of the run and of each article, never through this
   *   logger, so progress output is not duplicated into the log channel.
   */
  public function __construct(
    public readonly string $workingDirectory,
    public readonly string $contentRoot,
    public readonly LoggerInterface $progress = new NullLogger(),
  ) {}

  public function setRemoveMissing(bool $status): void {
    $this->removeMissing = $status;
  }

  public function shouldRemoveMissing(): bool {
    return $this->removeMissing;
  }

  public function setForceStatus(bool $status): void {
    $this->isForced = $status;
  }

  public function isForced(): bool {
    return $this->isForced;
  }

}
