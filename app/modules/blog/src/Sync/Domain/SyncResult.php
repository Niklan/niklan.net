<?php

declare(strict_types=1);

namespace Drupal\app_blog\Sync\Domain;

/**
 * What one blog sync run did.
 *
 * The synchronizer reports, the command writes: this class collects the run's
 * numbers while the content is walked, and the run log is built from it at the
 * end. It knows nothing about the log schema, so the counts can be asserted in
 * tests without a logger.
 */
final class SyncResult {

  private int $found = 0;
  private int $created = 0;
  private int $updated = 0;
  private int $skipped = 0;
  private int $failed = 0;
  private ?string $removalSkipped = NULL;

  /**
   * @var list<int>
   */
  private array $removed = [];

  /**
   * @var list<array{nid: int, error: string}>
   */
  private array $removalFailures = [];

  public function setFound(int $count): void {
    $this->found = $count;
  }

  /**
   * Counts one article by the values its own log reports.
   *
   * These are the same `outcome` and `action` values the synchronizer writes
   * into the per-article entry, so the run counts and the entries cannot
   * disagree.
   */
  public function addArticle(string $outcome, ?string $action = NULL): void {
    if ($outcome === 'exception') {
      $this->failed++;
      return;
    }

    if ($outcome === 'skipped') {
      $this->skipped++;
      return;
    }

    if ($action === 'created') {
      $this->created++;
      return;
    }

    $this->updated++;
  }

  public function addRemoved(int $nid): void {
    $this->removed[] = $nid;
  }

  public function addRemovalFailure(int $nid, string $error): void {
    $this->removalFailures[] = ['nid' => $nid, 'error' => $error];
  }

  /**
   * Records why disappeared articles were kept instead of removed.
   */
  public function skipRemoval(string $reason): void {
    $this->removalSkipped = $reason;
  }

  public function found(): int {
    return $this->found;
  }

  public function created(): int {
    return $this->created;
  }

  public function updated(): int {
    return $this->updated;
  }

  public function skipped(): int {
    return $this->skipped;
  }

  public function failed(): int {
    return $this->failed;
  }

  /**
   * @return list<int>
   */
  public function removed(): array {
    return $this->removed;
  }

  /**
   * @return list<array{nid: int, error: string}>
   */
  public function removalFailures(): array {
    return $this->removalFailures;
  }

  public function removalSkipped(): ?string {
    return $this->removalSkipped;
  }

}
