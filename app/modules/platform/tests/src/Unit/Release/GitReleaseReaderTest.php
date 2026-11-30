<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Release;

use Drupal\app_contract\Contract\Console\Git;
use Drupal\app_platform\Release\GitReleaseReader;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Process\Process;

#[CoversClass(GitReleaseReader::class)]
final class GitReleaseReaderTest extends UnitTestCase {

  use ProphecyTrait;

  private const string ROOT = '/nonexistent';

  public function testVersionUsesDescribe(): void {
    $git = $this->prophesize(Git::class);
    $git->describeTags(self::ROOT)->willReturn($this->process('26.10.1-3-g1a2b3c4'));
    $git->getLastCommitId(Argument::any())->shouldNotBeCalled();

    self::assertSame('26.10.1-3-g1a2b3c4', new GitReleaseReader($git->reveal())->version(self::ROOT));
  }

  public function testVersionFallsBackToCommitHash(): void {
    $git = $this->prophesize(Git::class);
    $git->describeTags(self::ROOT)->willReturn($this->process('', success: FALSE));
    // `git log --format="%H"` outputs the hash with quotes.
    $git->getLastCommitId(self::ROOT)->willReturn($this->process('"abc1234"'));

    self::assertSame('abc1234', new GitReleaseReader($git->reveal())->version(self::ROOT));
  }

  public function testVersionIsNullOnFailure(): void {
    $git = $this->prophesize(Git::class);
    $git->describeTags(self::ROOT)->willReturn($this->process('', success: FALSE));
    $git->getLastCommitId(self::ROOT)->willReturn($this->process('', success: FALSE));

    self::assertNull(new GitReleaseReader($git->reveal())->version(self::ROOT));
  }

  public function testCommitIdStripsQuotes(): void {
    $git = $this->prophesize(Git::class);
    $git->getLastCommitId(self::ROOT)->willReturn($this->process('"abc1234"'));

    self::assertSame('abc1234', new GitReleaseReader($git->reveal())->commitId(self::ROOT));
  }

  public function testCommitIdIsNullOnFailure(): void {
    $git = $this->prophesize(Git::class);
    $git->getLastCommitId(self::ROOT)->willReturn($this->process('', success: FALSE));

    self::assertNull(new GitReleaseReader($git->reveal())->commitId(self::ROOT));
  }

  private function process(string $output, bool $success = TRUE): Process {
    $script = $success
      ? \sprintf('echo %s;', \escapeshellarg($output))
      : 'exit(1);';

    return new Process([\PHP_BINARY, '-r', $script]);
  }

}
