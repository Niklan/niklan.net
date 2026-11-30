<?php

declare(strict_types=1);

namespace Drupal\app_contract\Logging;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Base class for wide logs (canonical log lines).
 *
 * A wide log describes one operation in one context-rich entry. Every
 * concrete log class is created when the operation starts, enriched as it
 * goes, and written once by commit(): the message and the level are resolved
 * here, and the elapsed time is added automatically. Branches must not log
 * separately, otherwise one operation produces several entries again.
 *
 * @see https://loggingsucks.com
 * @see https://stripe.com/blog/canonical-log-lines
 */
abstract class WideLog {

  private readonly float $startTime;

  /**
   * @param array<string, mixed> $data
   */
  protected function __construct(
    protected array $data,
  ) {
    $this->startTime = \hrtime(as_number: TRUE);
  }

  /**
   * Returns the log data with the elapsed time in milliseconds.
   *
   * @return array<string, mixed>
   */
  public function toArray(): array {
    $duration_ms = (int) ((\hrtime(as_number: TRUE) - $this->startTime) / 1_000_000);

    return [...$this->data, 'duration_ms' => $duration_ms];
  }

  /**
   * Writes this entry through the logger.
   *
   * The only place where a wide log reaches a logger, so an operation cannot
   * accidentally produce two entries. Calls the level as a named method
   * rather than log(): PSR-3 level constants are literal method names, and
   * that is what callers and tests observe.
   */
  public function commit(LoggerInterface $logger): void {
    $level = $this->level();
    $logger->$level($this->getMessage(), $this->toArray());
  }

  /**
   * Sets a value in the log data.
   */
  protected function set(string $key, mixed $value): static {
    $this->data[$key] = $value;

    return $this;
  }

  /**
   * Merges several values into the log data at once.
   *
   * Useful when the entry is built from a value object that already carries
   * many fields, so the concrete log maps them in one place.
   *
   * @param array<string, mixed> $data
   */
  protected function merge(array $data): static {
    $this->data = [...$this->data, ...$data];

    return $this;
  }

  /**
   * Returns the PSR-3 level of this entry.
   *
   * Defaults to `success → info`, anything else → `error`. Override when an
   * operation needs other levels, e.g. `skipped` at notice.
   */
  protected function level(): string {
    return ($this->data['outcome'] ?? NULL) === 'success'
      ? LogLevel::INFO
      : LogLevel::ERROR;
  }

  /**
   * Returns the PSR-3 message used by {@see commit()}.
   *
   * PSR-3 requires a message, but for a wide log it carries no result of its
   * own: the same string is written on success, early exit and exception, and
   * the real result lives in the data (especially `outcome`) and in
   * {@see level()}. Return a neutral, operation-naming constant.
   */
  abstract protected function getMessage(): string;

}
