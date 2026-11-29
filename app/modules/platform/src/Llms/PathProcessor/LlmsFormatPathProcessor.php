<?php

declare(strict_types=1);

namespace Drupal\app_platform\Llms\PathProcessor;

use Drupal\app_platform\Llms\LlmsRoutePolicy;
use Drupal\Core\PathProcessor\OutboundPathProcessorInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Route;

#[AutoconfigureTag('path_processor_outbound')]
final readonly class LlmsFormatPathProcessor implements OutboundPathProcessorInterface {

  public function __construct(
    private RequestStack $requestStack,
    private LlmsRoutePolicy $llmsRoutePolicy,
  ) {}

  #[\Override]
  public function processOutbound($path, &$options = [], ?Request $request = NULL, ?BubbleableMetadata $bubbleable_metadata = NULL): string {
    if (!$this->isLlmsRequest() || !$this->isSupportedRoute($options)) {
      return $path;
    }

    // Absolute URLs stay valid when the Markdown document is copied out of
    // the site (chat clients, notes, archives). The generator adds the
    // `url.site` cache context for absolute URLs automatically.
    $options['query']['_format'] = 'llms';
    $options['absolute'] = TRUE;

    return $path;
  }

  private function isLlmsRequest(): bool {
    $request = $this->requestStack->getCurrentRequest();

    return $request !== NULL && $request->getRequestFormat() === 'llms';
  }

  /**
   * @param array<string, mixed> $options
   */
  private function isSupportedRoute(array $options): bool {
    $route = $options['route'] ?? NULL;

    // Unrouted URLs (static files, mailto and similar) have no Markdown
    // representation and must keep their original form.
    if (!$route instanceof Route) {
      return FALSE;
    }

    $route_name = $options['route_name'] ?? NULL;

    return $this->llmsRoutePolicy->isSupportedRoute($route, \is_string($route_name) ? $route_name : NULL);
  }

}
