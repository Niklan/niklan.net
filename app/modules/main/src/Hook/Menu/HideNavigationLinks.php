<?php

declare(strict_types=1);

namespace Drupal\app_main\Hook\Menu;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\OrderAfter;

/**
 * Removes the navigation sections that do not apply to this site.
 *
 * "Create" goes with its per-bundle children: publications are written in the
 * external content source and imported, so the node add forms under it are
 * never used from the sidebar. Media and files are managed by their own
 * modules, again not by hand — the overviews only add noise.
 *
 * Runs after navigation so the links it generates are already present.
 */
#[Hook('menu_links_discovered_alter', order: new OrderAfter(['navigation']))]
final readonly class HideNavigationLinks {

  /**
   * Top-level "content" menu links that must not be rendered.
   */
  private const array HIDDEN = [
    'navigation.create',
    'navigation.media',
    'navigation.files',
  ];

  /**
   * Bundle add links left behind by the hidden "Create" parent.
   *
   * Their ids do not share the parent's prefix, so menu tree storage would
   * keep them as orphans unless they are removed explicitly.
   */
  private const string ORPHANED_PREFIX = 'navigation.content.node_type.';

  public function __invoke(array &$links): void {
    $hidden = \array_filter(
      \array_keys($links),
      $this->isHidden(...),
    );

    foreach ($hidden as $link_id) {
      unset($links[$link_id]);
    }
  }

  private function isHidden(string $link_id): bool {
    return \in_array($link_id, self::HIDDEN, strict: TRUE)
      || \str_starts_with($link_id, self::ORPHANED_PREFIX);
  }

}
