<?php

declare(strict_types=1);

namespace Drupal\app_contract\Contract\RequestId;

/**
 * Tells the identifier of the current request (or CLI run).
 */
interface RequestIdProvider {

  public const string HEADER = 'X-Request-Id';

  public function get(): string;

}
