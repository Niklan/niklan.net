<?php

declare(strict_types=1);

namespace Drupal\app_platform\Llms;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Render\MainContent\MainContentRendererInterface;
use Drupal\Core\Render\RenderContext;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final readonly class LlmsRenderer implements MainContentRendererInterface {

  public function __construct(
    private TitleResolverInterface $titleResolver,
    private RendererInterface $renderer,
    private HtmlToMarkdownConverter $htmlToMarkdownConverter,
    private EventDispatcherInterface $eventDispatcher,
  ) {}

  #[\Override]
  public function renderResponse(array $main_content, Request $request, RouteMatchInterface $route_match): CacheableResponse {
    $render_event = new LlmsRenderEvent($main_content, $request, $route_match);
    $this->eventDispatcher->dispatch($render_event);

    $cacheable_metadata = CacheableMetadata::createFromRenderArray($main_content);

    $cacheable_metadata = $cacheable_metadata->merge($render_event->getCacheableMetadata());

    if ($render_event->hasCustomMarkdown()) {
      $markdown = $render_event->getMarkdown() ?? '';
    }
    else {
      $render_context = new RenderContext();
      $rendered = $this->renderer->executeInRenderContext($render_context, function () use (&$main_content): string {
        return (string) $this->renderer->render($main_content);
      });
      \assert(\is_string($rendered));
      $markup = $rendered;

      if (!$render_context->isEmpty()) {
        $bubbleable = $render_context->pop();
        \assert($bubbleable instanceof CacheableMetadata);
        $cacheable_metadata = $cacheable_metadata->merge($bubbleable);
      }

      $markdown = $this->htmlToMarkdownConverter->convert($markup, $request->getSchemeAndHttpHost() . $request->getBasePath());
    }

    $title = $render_event->getTitle() ?? $this->resolveTitle($main_content, $request, $route_match);
    $markdown = $this->prependTitle($markdown, $this->normalizeTitle($title));

    $alter_event = new LlmsResponseAlterEvent($markdown, $request, $route_match);
    $this->eventDispatcher->dispatch($alter_event);

    $cacheable_metadata = $cacheable_metadata->merge($alter_event->getCacheableMetadata());

    // Absolute URLs (including the footer links) depend on the request host.
    $cacheable_metadata->addCacheContexts(['url.site']);

    $response = new CacheableResponse($alter_event->getMarkdown(), 200, [
      'Content-Type' => 'text/markdown; charset=UTF-8',
      'X-Robots-Tag' => 'noindex',
    ]);
    $response->addCacheableDependency($cacheable_metadata);

    return $response;
  }

  private function resolveTitle(array $main_content, Request $request, RouteMatchInterface $route_match): string {
    $route = $route_match->getRouteObject();

    if ($route === NULL) {
      return '';
    }

    $title = $this->titleResolver->getTitle($request, $route);

    if ($title === NULL || \is_array($title)) {
      return '';
    }

    return (string) $title;
  }

  /**
   * Adds the page title as the top-level heading when the content has none.
   *
   * Static pages and articles already render their own H1, so prepending the
   * resolved title there would duplicate the heading.
   */
  private function prependTitle(string $markdown, string $title): string {
    if ($title === '' || \str_starts_with(\ltrim($markdown), '# ')) {
      return $markdown;
    }

    return "# {$title}\n\n{$markdown}";
  }

  /**
   * Converts a resolved title into plain text.
   *
   * Title resolvers return formattable markup, so placeholders arrive as
   * HTML (for example `<em class="placeholder">`), which is not valid
   * Markdown.
   */
  private function normalizeTitle(string $title): string {
    $title = \strip_tags($title);
    $title = \html_entity_decode($title, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

    return \trim($title);
  }

}
