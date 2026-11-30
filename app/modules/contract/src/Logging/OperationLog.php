<?php

declare(strict_types=1);

namespace Drupal\app_contract\Logging;

/**
 * Wide log with the fields shared by operations that can fail.
 *
 * `outcome` is always set and is what {@see WideLog::level()} maps to a
 * level; `error_*` fields are added only when something actually failed, so
 * a successful entry does not carry empty noise.
 */
abstract class OperationLog extends WideLog {

  public function withOutcome(string $outcome): static {
    return $this->set('outcome', $outcome);
  }

  public function withError(\Throwable $exception): static {
    return $this->set('error_message', $exception->getMessage())->set('error_type', $exception::class);
  }

  /**
   * Same as {@see withError()}, plus where the exception was thrown.
   */
  public function withDetailedError(\Throwable $exception): static {
    return $this->withError($exception)
      ->set('error_file', $exception->getFile())
      ->set('error_line', $exception->getLine());
  }

}
