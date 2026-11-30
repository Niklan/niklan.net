<?php

declare(strict_types=1);

namespace Drupal\laszlo\Hook\Theme\PropsAlter;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Drupal\app_platform\Release\ContentReleaseProvider;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Site\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

final readonly class PageFooterPropsAlter implements ContainerInjectionInterface {

  #[\Override]
  public static function create(ContainerInterface $container): self {
    $app_release = $container->get(GitReleaseProvider::class);
    \assert($app_release instanceof GitReleaseProvider);
    $content_release = $container->get(ContentReleaseProvider::class);
    \assert($content_release instanceof ContentReleaseProvider);

    return new self($app_release, $content_release);
  }

  public function __construct(
    private GitReleaseProvider $appReleaseProvider,
    private ContentReleaseProvider $contentReleaseProvider,
  ) {}

  public function __invoke(array $props): array {
    $content_repository_url = Settings::get('content_repository_url');
    \assert(\is_string($content_repository_url));
    $website_repository_url = Settings::get('website_repository_url');
    \assert(\is_string($website_repository_url));

    $props['versions'] = [
      'content' => $this->buildVersionInfo($this->contentReleaseProvider, $content_repository_url),
      'website' => $this->buildVersionInfo($this->appReleaseProvider, $website_repository_url),
    ];

    return $props;
  }

  private function buildVersionInfo(GitReleaseProvider $provider, string $repository_url): array {
    $commit_id = $provider->commitId() ?? '';

    return [
      'commit_id' => $commit_id,
      'commit_id_short' => \substr($commit_id, 0, 7),
      'version' => $provider->version() ?? '',
      'source_url' => "$repository_url/tree/$commit_id",
    ];
  }

}
