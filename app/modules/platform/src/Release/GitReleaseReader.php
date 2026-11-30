<?php

declare(strict_types=1);

namespace Drupal\app_platform\Release;

use Drupal\app_contract\Contract\Console\Git;
use Symfony\Component\Process\Process;

/**
 * Reads release information from a Git checkout.
 *
 * Knows nothing about caching or which repository it is asked about; the
 * providers that implement GitReleaseProvider bind it to a directory.
 */
final readonly class GitReleaseReader {

  private const int TIMEOUT = 2;

  public function __construct(
    private Git $git,
  ) {}

  public function version(string $directory): ?string {
    // `Git::describeTags()` has no `--always`, so a repository without tags
    // falls back to the last commit hash here.
    return $this->run($this->git->describeTags($directory))
      ?? $this->run($this->git->getLastCommitId($directory));
  }

  public function commitId(string $directory): ?string {
    return $this->run($this->git->getLastCommitId($directory));
  }

  private function run(Process $process): ?string {
    $process->setTimeout((float) self::TIMEOUT);

    try {
      $process->run();
    }
    catch (\Throwable) {
      return NULL;
    }

    // `getLastCommitId()` wraps the hash in quotes because of its
    // `--format="%H"` argument, so a fallback to it must be unwrapped.
    $output = \str_replace('"', '', \trim($process->getOutput()));

    return $process->isSuccessful() && $output !== '' ? $output : NULL;
  }

}
