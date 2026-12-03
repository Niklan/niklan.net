<?php

declare(strict_types=1);

namespace Drupal\app_main\Hook\Deploy;

use Drupal\app_main\StaticPage\About\Repository\AboutSettings;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adds the about page facts settings for every language.
 *
 * The settings live in a language-aware key/value store, so the values have to
 * be written for each language instead of relying on the code defaults. The
 * store is seeded once; afterwards the values are edited in the settings form.
 */
final readonly class Deploy0001 implements ContainerInjectionInterface {

  /**
   * The year the commercial career started.
   */
  private const int CAREER_START_YEAR = 2013;

  /**
   * The year the oldest client relationship started.
   */
  private const int OLDEST_CLIENT_SINCE = 2014;

  #[\Override]
  public static function create(ContainerInterface $container): self {
    $settings = $container->get(AboutSettings::class);
    \assert($settings instanceof AboutSettings);

    return new self(
      $settings,
      $container->get(LanguageManagerInterface::class),
    );
  }

  public function __construct(
    private AboutSettings $settings,
    private LanguageManagerInterface $languageManager,
  ) {}

  public function __invoke(): string {
    $count = 0;

    foreach ($this->languageManager->getLanguages() as $language) {
      $settings = $this->settings->changeLanguageCode($language->getId());
      \assert($settings instanceof AboutSettings);

      $settings->setCareerStartYear(self::CAREER_START_YEAR)->setOldestClientSince(self::OLDEST_CLIENT_SINCE);
      $count++;
    }

    return \sprintf('Added about page facts settings for %d languages.', $count);
  }

}
