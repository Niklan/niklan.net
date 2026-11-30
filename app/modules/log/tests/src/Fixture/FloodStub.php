<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Fixture;

use Drupal\Core\Flood\FloodInterface;

/**
 * Counts flood events in memory.
 */
final class FloodStub implements FloodInterface {

  private int $registered = 0;

  #[\Override]
  public function register($name, $window = 3600, $identifier = NULL): void {
    $this->registered++;
  }

  #[\Override]
  public function clear($name, $identifier = NULL): void {
    // Nothing is stored elsewhere, so there is nothing to clear.
  }

  #[\Override]
  public function isAllowed($name, $threshold, $window = 3600, $identifier = NULL): bool {
    return $this->registered < $threshold;
  }

  #[\Override]
  public function garbageCollection(): void {
    // Nothing expires in memory.
  }

}
