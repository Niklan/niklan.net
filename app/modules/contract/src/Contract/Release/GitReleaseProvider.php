<?php

declare(strict_types=1);

namespace Drupal\app_contract\Contract\Release;

/**
 * Tells which build of a Git checkout is running.
 *
 * Each implementation is bound to one repository: the site has an application
 * checkout and a separately deployed content checkout, with different caching
 * needs, so the repository is part of the service identity rather than a
 * method argument.
 */
interface GitReleaseProvider {

  /**
   * @return string|null
   *   A release tag (`26.10.1`), a tag plus the distance to it and the commit
   *   (`26.10.1-3-g1a2b3c4`), or just the short commit hash while the project
   *   has no tags yet. NULL when it cannot be determined.
   */
  public function version(): ?string;

  /**
   * @return string|null
   *   The full commit hash, or NULL when it cannot be determined.
   */
  public function commitId(): ?string;

}
