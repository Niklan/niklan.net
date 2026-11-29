<?php

declare(strict_types=1);

namespace Drupal\app_platform\Llms;

use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\Routing\Route;

/**
 * Decides which routes have a Markdown representation for LLM agents.
 *
 * Exposing Markdown on every route makes crawlers fetch thousands of pages
 * that carry no content after HTML conversion (comment forms, login pages,
 * error pages). Routes therefore opt in explicitly with the `_llms` route
 * option, which keeps the decision next to the route definition. Canonical
 * entity routes are allowed by name because their options belong to core and
 * cannot be altered at the definition site.
 */
final readonly class LlmsRoutePolicy {

  /**
   * Core routes that always expose rendered content.
   */
  private const array CONTENT_ROUTES = [
    'entity.node.canonical',
    'entity.taxonomy_term.canonical',
  ];

  public function isSupported(RouteMatchInterface $route_match): bool {
    $route = $route_match->getRouteObject();

    if ($route === NULL) {
      return FALSE;
    }

    return $this->isSupportedRoute($route, $route_match->getRouteName());
  }

  public function isSupportedRoute(Route $route, ?string $route_name): bool {
    $option = $route->getOption('_llms');

    if ($option !== NULL) {
      return (bool) $option;
    }

    return $route_name !== NULL && \in_array($route_name, self::CONTENT_ROUTES, strict: TRUE);
  }

}
