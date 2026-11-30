<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Release;

use Drupal\app_contract\Contract\Console\Git;
use Drupal\app_platform\Release\AppReleaseProvider;
use Drupal\app_platform\Release\GitReleaseReader;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Process\Process;

#[CoversClass(AppReleaseProvider::class)]
final class AppReleaseProviderTest extends UnitTestCase {

  use ProphecyTrait;

  private const string ROOT = '/nonexistent';

  public function testReturnsCachedVersion(): void {
    $cache = $this->prophesize(CacheBackendInterface::class);
    $cache->get('app_platform.app_release.version')->willReturn((object) ['data' => '26.10.1']);
    $cache->set(Argument::cetera())->shouldNotBeCalled();
    $git = $this->prophesize(Git::class);
    $git->describeTags(Argument::any())->shouldNotBeCalled();

    self::assertSame('26.10.1', $this->provider($cache->reveal(), $git->reveal())->version());
  }

  public function testCachedFailureIsNull(): void {
    $cache = $this->prophesize(CacheBackendInterface::class);
    $cache->get('app_platform.app_release.version')->willReturn((object) ['data' => '']);

    self::assertNull($this->provider($cache->reveal(), $this->prophesize(Git::class)->reveal())->version());
  }

  public function testCachesDescribedVersion(): void {
    $cache = $this->prophesize(CacheBackendInterface::class);
    $cache->get('app_platform.app_release.version')->willReturn(FALSE);
    $cache->set('app_platform.app_release.version', '26.10.1-3-g1a2b3c4')->shouldBeCalledOnce();

    $git = $this->prophesize(Git::class);
    $git->describeTags(self::ROOT)->willReturn($this->process('26.10.1-3-g1a2b3c4'));
    $git->getLastCommitId(Argument::any())->shouldNotBeCalled();

    self::assertSame('26.10.1-3-g1a2b3c4', $this->provider($cache->reveal(), $git->reveal())->version());
  }

  public function testCachesCommitId(): void {
    $cache = $this->prophesize(CacheBackendInterface::class);
    $cache->get('app_platform.app_release.commit')->willReturn(FALSE);
    $cache->set('app_platform.app_release.commit', 'abc1234')->shouldBeCalledOnce();

    $git = $this->prophesize(Git::class);
    // `git log --format="%H"` outputs the hash with quotes.
    $git->getLastCommitId(self::ROOT)->willReturn($this->process('"abc1234"'));

    self::assertSame('abc1234', $this->provider($cache->reveal(), $git->reveal())->commitId());
  }

  public function testReturnsCachedCommitId(): void {
    $cache = $this->prophesize(CacheBackendInterface::class);
    $cache->get('app_platform.app_release.commit')->willReturn((object) ['data' => 'abc1234']);
    $cache->set(Argument::cetera())->shouldNotBeCalled();
    $git = $this->prophesize(Git::class);
    $git->getLastCommitId(Argument::any())->shouldNotBeCalled();

    self::assertSame('abc1234', $this->provider($cache->reveal(), $git->reveal())->commitId());
  }

  public function testCachesFailedLookup(): void {
    $cache = $this->prophesize(CacheBackendInterface::class);
    $cache->get('app_platform.app_release.version')->willReturn(FALSE);
    $cache->set('app_platform.app_release.version', '')->shouldBeCalledOnce();

    $git = $this->prophesize(Git::class);
    $git->describeTags(self::ROOT)->willReturn($this->process('', success: FALSE));
    $git->getLastCommitId(self::ROOT)->willReturn($this->process('', success: FALSE));

    self::assertNull($this->provider($cache->reveal(), $git->reveal())->version());
  }

  private function provider(CacheBackendInterface $cache, Git $git): AppReleaseProvider {
    return new AppReleaseProvider($cache, self::ROOT, new GitReleaseReader($git));
  }

  private function process(string $output, bool $success = TRUE): Process {
    $script = $success
      ? \sprintf('echo %s;', \escapeshellarg($output))
      : 'exit(1);';

    return new Process([\PHP_BINARY, '-r', $script]);
  }

}
