<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Release;

use Drupal\app_contract\Contract\Console\Git;
use Drupal\app_platform\Release\ContentReleaseProvider;
use Drupal\app_platform\Release\GitReleaseReader;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Process\Process;

#[CoversClass(ContentReleaseProvider::class)]
final class ContentReleaseProviderTest extends UnitTestCase {

  use ProphecyTrait;

  private const string DIRECTORY = '/content';

  public function testReadsVersionFromContentDirectory(): void {
    $git = $this->prophesize(Git::class);
    $git->describeTags(self::DIRECTORY)->willReturn($this->process('25.7.0-262-gf79130a'));

    self::assertSame(
      '25.7.0-262-gf79130a',
      $this->provider($git->reveal())->version(),
    );
  }

  public function testReadsCommitIdFromContentDirectory(): void {
    $git = $this->prophesize(Git::class);
    $git->getLastCommitId(self::DIRECTORY)->willReturn($this->process('"f79130a"'));

    self::assertSame('f79130a', $this->provider($git->reveal())->commitId());
  }

  public function testUnsetDirectoryReturnsNullWithoutGit(): void {
    $git = $this->prophesize(Git::class);
    $git->describeTags(Argument::any())->shouldNotBeCalled();
    $git->getLastCommitId(Argument::any())->shouldNotBeCalled();

    $provider = new ContentReleaseProvider(new GitReleaseReader($git->reveal()), '');

    self::assertNull($provider->version());
    self::assertNull($provider->commitId());
  }

  private function provider(Git $git): ContentReleaseProvider {
    return new ContentReleaseProvider(new GitReleaseReader($git), self::DIRECTORY);
  }

  private function process(string $output, bool $success = TRUE): Process {
    $script = $success
      ? \sprintf('echo %s;', \escapeshellarg($output))
      : 'exit(1);';

    return new Process([\PHP_BINARY, '-r', $script]);
  }

}
