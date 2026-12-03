<?php

declare(strict_types=1);

namespace Drupal\app_main\Hook\Cron;

use Drupal\app_main\StaticPage\About\Repository\AboutSettings;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;

/**
 * Invalidates the about page cache when the calculated facts change.
 *
 * The "13 лет" and "12 лет" facts are computed from the current year, so they
 * change on January 1 without any content edit. The controller sets a max age
 * until the next year, which expires the render and dynamic page caches, but
 * the internal page cache stores complete responses permanently and only
 * respects cache tags. This hook drops those responses on the first cron run
 * after the year changes, so the next request recalculates the counters.
 */
#[Hook('cron')]
final readonly class Cron {

  /**
   * The state key that stores the year of the last invalidation.
   */
  private const string YEAR_STATE_KEY = 'app_main.about_facts_year';

  public function __construct(
    private StateInterface $state,
    private CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    private AboutSettings $aboutSettings,
  ) {}

  public function __invoke(): void {
    $year = (int) \date('Y');
    $last_year = $this->state->get(self::YEAR_STATE_KEY);

    // Invalidate once per year, not on every cron run: otherwise the page
    // cache would be dropped every few minutes and never stay warm.
    if (\is_int($last_year) && $last_year === $year) {
      return;
    }

    $this->cacheTagsInvalidator->invalidateTags($this->aboutSettings->getCacheTags());
    $this->state->set(self::YEAR_STATE_KEY, $year);
  }

}
