<?php

declare(strict_types=1);

namespace Drupal\app_blog\Logging;

use Drupal\app_blog\Sync\Domain\SyncResult;
use Drupal\app_contract\Logging\OperationLog;

/**
 * Wide log of one blog sync run.
 *
 * The per-article entries say what happened to each article; this one is the
 * run's report: the counts and the removal details. It is written once by the
 * command from the {@see SyncResult} returned by the synchronizer, so it never
 * accumulates state while articles are processed.
 */
final class SyncRunLog extends OperationLog {

  public const string MESSAGE = 'Blog: sync run';

  /**
   * Adds the counts and the removal details of the run.
   */
  public function withResult(SyncResult $result): self {
    $this->merge([
      'articles_found' => $result->found(),
      'articles_created' => $result->created(),
      'articles_updated' => $result->updated(),
      'articles_skipped' => $result->skipped(),
      'articles_failed' => $result->failed(),
      'articles_removed' => \count($result->removed()),
    ]);

    // Optional keys are added only when they carry something: an empty list in
    // every regular run is noise.
    if ($result->removed() !== []) {
      $this->set('removed_ids', $result->removed());
    }

    if ($result->removalFailures() !== []) {
      $this->set('removal_failures', $result->removalFailures());
    }

    if ($result->removalSkipped() !== NULL) {
      $this->set('removal_skipped', $result->removalSkipped());
    }

    return $this;
  }

  public static function start(string $working_directory, bool $force, bool $remove_missing): self {
    return new self([
      'operation' => 'blog_sync',
      'working_directory' => $working_directory,
      'force' => $force,
      'remove_missing' => $remove_missing,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function getMessage(): string {
    return self::MESSAGE;
  }

}
