<?php

declare(strict_types=1);

namespace Drupal\app_blog\Command;

use Drupal\app_blog\Logging\SyncRunLog;
use Drupal\app_blog\Sync\ArticleSynchronizer;
use Drupal\app_blog\Sync\Domain\SyncContext;
use Drupal\app_platform\Console\Log\ConsoleLogger;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Site\Settings;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
  name: 'app:blog:sync',
  description: 'Sync blog articles.',
  aliases: ['niklan:blog:sync'],
)]
final class Sync extends Command {

  public const string CACHE_TAG = 'app_blog:content_sync';

  public function __construct(
    #[Autowire(service: 'logger.channel.app_blog.sync')]
    private readonly LoggerInterface $logger,
    private readonly ArticleSynchronizer $articleSynchronizer,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {
    parent::__construct();
  }

  protected function configure(): void {
    $this->addArgument(
      name: 'source-uri',
      mode: InputArgument::OPTIONAL,
      description: 'Absolute path or path relative to the content root. If omitted, the content root is used.',
    );

    $this->addOption(
      name: 'force',
      shortcut: 'f',
      mode: InputOption::VALUE_NONE,
      description: 'Force sync even if up-to-date.',
    );

    $this->addOption(
      name: 'remove-missing',
      mode: InputOption::VALUE_NONE,
      description: 'Remove articles that no longer exist in the content source. Works only for a full sync.',
    );
  }

  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln('Start syncing...');
    // Progress goes to the console only; the run and the articles are written
    // as wide logs to the channel logger.
    $progress = new ConsoleLogger(new NullLogger(), $output);

    $content_root = Settings::get('content_directory');
    \assert(\is_string($content_root));
    $source_uri = $input->getArgument('source-uri');
    \assert(\is_string($source_uri) || \is_null($source_uri));
    $working_directory = match (TRUE) {
      $source_uri === NULL => $content_root,
      // Resolve relative paths against the content root.
      !\str_starts_with($source_uri, '/') && !\str_contains($source_uri, '://') => $content_root . '/' . $source_uri,
      default => $source_uri,
    };

    $force = (bool) $input->getOption('force');
    $remove_missing = (bool) $input->getOption('remove-missing');

    $log = SyncRunLog::start($working_directory, force: $force, remove_missing: $remove_missing);
    try {
      $context = new SyncContext($working_directory, $content_root, $progress);
      $context->setForceStatus($force);
      $context->setRemoveMissing($remove_missing);
      $result = $this->articleSynchronizer->sync($context);
      $this->cacheTagsInvalidator->invalidateTags([self::CACHE_TAG]);
      $log->withResult($result)->withOutcome('success');
    }
    catch (\Throwable $exception) {
      $log->withOutcome('exception')->withDetailedError($exception);
      throw $exception;
    }
    finally {
      $log->commit($this->logger);
    }

    return self::SUCCESS;
  }

}
