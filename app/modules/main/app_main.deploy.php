<?php

declare(strict_types=1);

/**
 * @file
 * Deploy hooks for app_main module.
 */

use Drupal\app_main\Hook\Deploy\Deploy0001;

/**
 * Adds the about page facts settings for every language.
 */
function app_main_deploy_0001(): string {
  return \Drupal::classResolver(Deploy0001::class)();
}
