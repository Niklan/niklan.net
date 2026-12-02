<?php

declare(strict_types=1);

namespace Drupal\app_platform\Release;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;

/**
 * Reads the release of the separately deployed content repository.
 *
 * Not cached: content changes between deploys, and the footer's render cache
 * already handles invalidation through the content sync tag.
 */
final readonly class ContentReleaseProvider implements GitReleaseProvider {

  public function __construct(
    private GitReleaseReader $reader,
    private string $contentDirectory,
  ) {}

  #[\Override]
  public function version(): ?string {
    $directory = $this->directory();

    return $directory === NULL ? NULL : $this->reader->version($directory);
  }

  #[\Override]
  public function commitId(): ?string {
    $directory = $this->directory();

    return $directory === NULL ? NULL : $this->reader->commitId($directory);
  }

  /**
   * An unset content directory must not fall back to the current directory.
   */
  private function directory(): ?string {
    return $this->contentDirectory !== '' ? $this->contentDirectory : NULL;
  }

}
