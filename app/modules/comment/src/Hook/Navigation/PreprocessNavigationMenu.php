<?php

declare(strict_types=1);

namespace Drupal\app_comment\Hook\Navigation;

use Drupal\app_comment\Comment\UnapprovedComments;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Adds the approval counter to the "Comments" navigation link.
 *
 * The count lands in an `item.badge` variable that the theme's
 * navigation-menu.html.twig renders; on its own the link stays a plain item.
 */
final readonly class PreprocessNavigationMenu {

  private const string LINK_ID = 'app_comment.comments';

  /**
   * Larger queues are shown as "9+" to keep the pill on the icon.
   */
  private const int MAX_COUNT = 9;

  public function __construct(
    private UnapprovedComments $unapprovedComments,
  ) {}

  #[Hook('preprocess_navigation_menu')]
  public function preprocess(array &$variables): void {
    $variables['#cache'] = $this->withCacheMetadata($variables['#cache'] ?? NULL);

    if (!isset($variables['items'][self::LINK_ID])) {
      return;
    }

    $count = $this->unapprovedComments->count();
    if ($count === 0) {
      return;
    }

    $variables['items'][self::LINK_ID]['badge'] = $count > self::MAX_COUNT
      ? self::MAX_COUNT . '+'
      : (string) $count;
  }

  /**
   * The block caches its build before the preprocess runs, so the badge's
   * cacheability has to be attached here as well or the pill sticks to a
   * stale count.
   */
  #[Hook('block_view_navigation_menu_alter')]
  public function blockViewAlter(array &$build): void {
    $build['#cache'] = $this->withCacheMetadata($build['#cache'] ?? NULL);
  }

  private function withCacheMetadata(?array $cache): array {
    $cache ??= [];
    $cache['tags'][] = UnapprovedComments::CACHE_TAG;
    // The query runs with access checks, so the count is per user.
    $cache['contexts'][] = 'user';
    return $cache;
  }

}
