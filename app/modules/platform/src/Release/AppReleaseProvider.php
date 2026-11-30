<?php

declare(strict_types=1);

namespace Drupal\app_platform\Release;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Drupal\Core\Cache\CacheBackendInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads the application release from the project root.
 *
 * Cached until the next cache rebuild, which every deploy does anyway. The
 * content repository is deployed independently and has its own provider.
 */
final readonly class AppReleaseProvider implements GitReleaseProvider {

  private const string CACHE_ID = 'app_platform.app_release';

  public function __construct(
    #[Autowire(service: 'cache.data')]
    private CacheBackendInterface $cache,
    #[Autowire('%app.root%')]
    private string $appRoot,
    private GitReleaseReader $reader,
  ) {}

  #[\Override]
  public function version(): ?string {
    return $this->cached('version', fn (): ?string => $this->reader->version($this->appRoot));
  }

  #[\Override]
  public function commitId(): ?string {
    return $this->cached('commit', fn (): ?string => $this->reader->commitId($this->appRoot));
  }

  /**
   * @param \Closure(): ?string $resolve
   */
  private function cached(string $kind, \Closure $resolve): ?string {
    $cid = self::CACHE_ID . '.' . $kind;
    $cached = $this->cache->get($cid);

    if ($cached !== FALSE) {
      $data = $cached->data;

      return \is_string($data) && $data !== '' ? $data : NULL;
    }

    $value = $resolve();
    // An empty string, not NULL, so a failed lookup is cached as well.
    $this->cache->set($cid, $value ?? '');

    return $value;
  }

}
