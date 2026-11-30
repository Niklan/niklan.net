<?php

declare(strict_types=1);

namespace Drupal\app_log;

use Drupal\app_log\Browser\BrowserLogSettings;
use Drupal\app_log\Browser\BrowserReportLogger;
use Drupal\app_log\Browser\DefaultBrowserLogConfiguration;
use Drupal\app_log\Browser\Redactor;
use Drupal\app_log\Contract\Browser\BrowserLogConfiguration;
use Drupal\app_log\Controller\BrowserLogController;
use Drupal\app_log\Hook\BrowserLogAttachments;
use Drupal\app_log\Processor\AppVersionProcessor;
use Drupal\app_log\Processor\RequestContextProcessor;
use Drupal\app_log\Processor\RequestIdProcessor;
use Drupal\app_log\Processor\UtcTimezoneProcessor;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderInterface;
use Drupal\Core\Site\Settings;
use Symfony\Component\DependencyInjection\ChildDefinition;

final readonly class AppLogServiceProvider implements ServiceProviderInterface {

  private const string BROWSER_CHANNEL = 'app_log_browser';

  #[\Override]
  public function register(ContainerBuilder $container): void {
    // Fail the container build on a mistyped setting.
    BrowserLogSettings::fromSettings(Settings::getInstance());

    $autowire = static fn (string $class) => $container
      ->autowire($class)
      ->setPublic(boolean: TRUE)
      ->setAutoconfigured(autoconfigured: TRUE);

    $container->setDefinition(
      id: 'logger.channel.app_log_browser',
      definition: new ChildDefinition('logger.channel_base')->addArgument(self::BROWSER_CHANNEL),
    );

    $autowire(BrowserLogController::class);
    $container
      ->autowire(BrowserLogConfiguration::class, DefaultBrowserLogConfiguration::class)
      ->setPublic(boolean: TRUE);
    $autowire(BrowserReportLogger::class);
    $autowire(Redactor::class);

    // Monolog processors: drupal/monolog resolves them from the container by
    // the ids listed in `monolog.processors` (site's monolog.services.yml), so
    // they must stay public.
    $container->register('monolog.processor.utc', UtcTimezoneProcessor::class)->setPublic(boolean: TRUE);
    $container
      ->register('monolog.processor.app_version', AppVersionProcessor::class)
      ->setPublic(boolean: TRUE)
      ->setAutowired(autowired: TRUE);
    $container
      ->register('monolog.processor.request_id', RequestIdProcessor::class)
      ->setPublic(boolean: TRUE)
      ->setAutowired(autowired: TRUE);
    $container
      ->register('monolog.processor.request_context', RequestContextProcessor::class)
      ->setPublic(boolean: TRUE)
      ->setAutowired(autowired: TRUE);

    $autowire(BrowserLogAttachments::class);
  }

}
