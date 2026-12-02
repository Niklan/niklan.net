<?php

declare(strict_types=1);

namespace Drupal\app_platform;

use Drupal\app_contract\Contract\Console\Git;
use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Drupal\app_contract\Contract\RequestId\RequestIdProvider;
use Drupal\app_contract\Contract\SiteMap\SiteMapBuilder;
use Drupal\app_platform\Console\Process\ProcessGit;
use Drupal\app_platform\Console\Process\ProcessTerminal;
use Drupal\app_platform\Hook\Asset\CacheBustingQuerySetting;
use Drupal\app_platform\Hook\Core\LlmsPageAttachments;
use Drupal\app_platform\Hook\Theme\LibraryInfoAlter;
use Drupal\app_platform\Http\DateHeaderMiddleware;
use Drupal\app_platform\Http\ErrorPageDetector;
use Drupal\app_platform\LanguageAwareStore\EventSubscriber\LanguageAwareSettingsRoutes;
use Drupal\app_platform\LanguageAwareStore\Factory\DatabaseLanguageAwareFactory;
use Drupal\app_platform\LanguageAwareStore\Factory\ServiceContainerLanguageAwareFactory;
use Drupal\app_platform\Llms\EventSubscriber\LlmsFooterSubscriber;
use Drupal\app_platform\Llms\EventSubscriber\LlmsViewSubscriber;
use Drupal\app_platform\Llms\EventSubscriber\PagerLlmsSubscriber;
use Drupal\app_platform\Llms\HtmlToMarkdownConverter;
use Drupal\app_platform\Llms\LlmsRenderer;
use Drupal\app_platform\Llms\LlmsRoutePolicy;
use Drupal\app_platform\Llms\Middleware\LlmsRequestLogger;
use Drupal\app_platform\Llms\PathProcessor\LlmsFormatPathProcessor;
use Drupal\app_platform\Pager\FirstPageRedirect;
use Drupal\app_platform\Pager\InvalidPageNotFound;
use Drupal\app_platform\Pager\PageNumberPathProcessor;
use Drupal\app_platform\Pager\PageSuffixTitleResolver;
use Drupal\app_platform\Pager\RangeCheckedPagerManager;
use Drupal\app_platform\Release\AppReleaseProvider;
use Drupal\app_platform\Release\ContentReleaseProvider;
use Drupal\app_platform\Release\GitReleaseReader;
use Drupal\app_platform\RequestId\RequestIdMiddleware;
use Drupal\app_platform\RequestId\RequestIdResolver;
use Drupal\app_platform\SiteMap\Structure\SiteMapManager;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderInterface;
use Drupal\Core\Site\Settings;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Reference;

final readonly class AppPlatformServiceProvider implements ServiceProviderInterface {

  #[\Override]
  public function register(ContainerBuilder $container): void {
    $autowire = static fn (string $class) => $container
      ->autowire($class)
      ->setPublic(boolean: TRUE)
      ->setAutoconfigured(autoconfigured: TRUE);

    $container
      ->register('app_platform.date_header_middleware', DateHeaderMiddleware::class)
      ->setPublic(boolean: TRUE)
      ->addTag('http_middleware', ['priority' => 201]);
    $autowire(ErrorPageDetector::class);

    // Request id.
    $autowire(RequestIdResolver::class);
    $container->setAlias(RequestIdProvider::class, RequestIdResolver::class)->setPublic(boolean: TRUE);
    // The inner kernel is prepended by Drupal's StackedKernelPass, which does
    // not mix with autowiring.
    $container
      ->register(RequestIdMiddleware::class)
      ->addArgument(new Reference(RequestIdResolver::class))
      ->addTag('http_middleware', ['priority' => 250]);

    // Console.
    $container->autowire('app_platform.process.terminal', ProcessTerminal::class)->setPublic(boolean: TRUE);
    $autowire(ProcessGit::class);
    $container->setAlias(Git::class, ProcessGit::class);

    // Release.
    $autowire(GitReleaseReader::class);
    $autowire(AppReleaseProvider::class);
    $content_directory = Settings::get('content_directory', '');
    \assert(\is_string($content_directory));
    $autowire(ContentReleaseProvider::class)->setArgument('$contentDirectory', $content_directory);
    // The default provider describes the application; the content repository
    // is injected by its own type.
    $container->setAlias(GitReleaseProvider::class, AppReleaseProvider::class)->setPublic(boolean: TRUE);

    // LanguageAwareStore.
    $autowire(ServiceContainerLanguageAwareFactory::class);
    $container->setAlias('keyvalue.language_aware', ServiceContainerLanguageAwareFactory::class);
    $autowire(DatabaseLanguageAwareFactory::class);
    $container->setAlias('keyvalue.language_aware.database', DatabaseLanguageAwareFactory::class);

    $autowire(LanguageAwareSettingsRoutes::class)
      ->addTag('event_subscriber');

    // SiteMap.
    $autowire(SiteMapManager::class);
    $container->setAlias(SiteMapBuilder::class, SiteMapManager::class);

    // Pager.
    $autowire(PageNumberPathProcessor::class);
    $autowire(FirstPageRedirect::class);
    $autowire(InvalidPageNotFound::class);
    $autowire(RangeCheckedPagerManager::class);
    $autowire(PageSuffixTitleResolver::class);

    // Logger channels.
    $container->setDefinition(
      id: 'logger.channel.app_platform',
      definition: new ChildDefinition('logger.channel_base')->addArgument('app_platform'),
    );
    $container->setDefinition(
      id: 'logger.channel.app_platform.llms',
      definition: new ChildDefinition('logger.channel_base')->addArgument('app_platform.llms'),
    );

    // Llms.
    $autowire(HtmlToMarkdownConverter::class);
    $autowire(LlmsRoutePolicy::class);
    $autowire(LlmsRenderer::class);
    $autowire(LlmsViewSubscriber::class);
    $autowire(PagerLlmsSubscriber::class);
    $autowire(LlmsFooterSubscriber::class);
    $autowire(LlmsFormatPathProcessor::class);
    $autowire(LlmsRequestLogger::class);

    // Hooks.
    $autowire(CacheBustingQuerySetting::class);
    $autowire(LibraryInfoAlter::class);
    $autowire(LlmsPageAttachments::class);

  }

}
