<?php

declare(strict_types=1);

namespace Drupal\app_comment\Hook\Entity;

use Drupal\app_comment\Comment\UnapprovedComments;
use Drupal\comment\CommentInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Drops the navigation counter cache whenever a comment may have changed.
 *
 * This is the only thing that makes UnapprovedComments::CACHE_TAG work: core
 * never invalidates a comment list tag on its own.
 */
final readonly class InvalidateUnapprovedCommentsCache {

  #[Hook('comment_insert')]
  #[Hook('comment_update')]
  #[Hook('comment_delete')]
  public function __invoke(CommentInterface $comment): void {
    Cache::invalidateTags([UnapprovedComments::CACHE_TAG]);
  }

}
