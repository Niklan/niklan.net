<?php

declare(strict_types=1);

namespace Drupal\app_main\StaticPage\About\Controller;

use Drupal\app_contract\Utils\MediaHelper;
use Drupal\app_main\StaticPage\About\Repository\AboutSettings;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\filter\Plugin\FilterInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final readonly class About implements ContainerInjectionInterface {

  #[\Override]
  public static function create(ContainerInterface $container): self {
    $settings = $container->get(AboutSettings::class);
    \assert($settings instanceof AboutSettings);

    return new self(
      $settings,
      $container->get(EntityTypeManagerInterface::class),
      $container->get(TranslationInterface::class),
    );
  }

  public function __construct(
    private AboutSettings $settings,
    private EntityTypeManagerInterface $entityTypeManager,
    private TranslationInterface $translation,
  ) {}

  public function __invoke(): array {
    $build = [
      '#theme' => 'app_main_about',
      '#photo_uri' => $this->preparePhotoUri(),
      '#heading' => $this->settings->getTitle(),
      '#subtitle' => [
        '#type' => 'processed_text',
        '#text' => $this->settings->getSubtitle(),
        '#format' => AboutSettings::TEXT_FORMAT,
        '#filter_types_to_skip' => [
          FilterInterface::TYPE_MARKUP_LANGUAGE,
        ],
      ],
      '#summary' => [
        '#type' => 'processed_text',
        '#text' => $this->settings->getSummary(),
        '#format' => AboutSettings::TEXT_FORMAT,
      ],
      '#experience' => $this->translation->formatPlural(
        $this->getYearsOfExperience(),
        '@count year',
        '@count years',
      ),
      '#longest_cooperation' => $this->translation->formatPlural(
        $this->getYearsSince($this->settings->getOldestClientSince()),
        '@count year',
        '@count years',
      ),
      '#description' => [
        '#type' => 'processed_text',
        '#text' => $this->settings->getDescription(),
        '#format' => AboutSettings::TEXT_FORMAT,
      ],
    ];

    $cache = new CacheableMetadata();
    $cache->addCacheableDependency($this->settings);
    // The first fact is a year count, so the page has to expire on January 1.
    $cache->setCacheMaxAge($this->getSecondsUntilNextYear());
    $cache->applyTo($build);

    return $build;
  }

  private function getYearsOfExperience(): int {
    return $this->getYearsSince($this->settings->getCareerStartYear());
  }

  private function getYearsSince(int $year): int {
    return \max(0, (int) \date('Y') - $year);
  }

  private function getSecondsUntilNextYear(): int {
    $next_year = new \DateTimeImmutable('first day of January next year');

    return \max(0, $next_year->getTimestamp() - \time());
  }

  private function preparePhotoUri(): ?string {
    $id = $this->settings->getPhotoMediaId();
    if (!\is_string($id)) {
      return NULL;
    }

    $media = $this->entityTypeManager->getStorage('media')->load($id);
    return MediaHelper::getFileUri($media);
  }

}
