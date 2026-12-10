<?php

declare(strict_types=1);

namespace Drupal\app_comment\Comment;

use Drupal\comment\CommentInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Counts comments waiting for approval.
 *
 * Mirrors the filter of the "Unapproved comments" overview
 * (core's CommentAdminOverview with type "approval"), so the counter and the
 * page it links to can never disagree.
 */
final readonly class UnapprovedComments {

  /**
   * Invalidated whenever the queue may have changed.
   *
   * Core offers no list cache tag for comments (the entity type declares no
   * `list_cache_tags`), so the badge owns its tag and invalidates it from the
   * comment entity hooks.
   */
  public const string CACHE_TAG = 'app_comment:unapproved_comments';

  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public function count(): int {
    return (int) $this->entityTypeManager
      ->getStorage('comment')
      ->getQuery()
      ->accessCheck(access_check: TRUE)
      ->condition('status', CommentInterface::NOT_PUBLISHED)
      ->count()
      ->execute();
  }

}
