<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Llms;

use Drupal\app_platform\Llms\HtmlToMarkdownConverter;
use Drupal\app_platform\Llms\LlmsRenderer;
use Drupal\Core\Cache\Context\CacheContextsManager;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Render\RenderContext;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

#[CoversClass(LlmsRenderer::class)]
final class LlmsRendererTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // CacheableMetadata::addCacheContexts() validates tokens through the
    // container, so the renderer needs a minimal container even in a unit
    // test.
    $contexts_manager = $this->createMock(CacheContextsManager::class);
    $contexts_manager->method('assertValidTokens')->willReturn(TRUE);

    $container = new ContainerBuilder();
    $container->set('cache_contexts_manager', $contexts_manager);
    \Drupal::setContainer($container);
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    \Drupal::unsetContainer();

    parent::tearDown();
  }

  public function testTitleMarkupIsStripped(): void {
    $markdown = $this->render(
      '<p>Comment body.</p>',
      '<em class="placeholder">Article title</em>',
    );

    self::assertStringStartsWith("# Article title\n\n", $markdown);
    self::assertStringNotContainsString('<em', $markdown);
  }

  public function testTitleIsNotPrependedWhenContentStartsWithH1(): void {
    $markdown = $this->render('<h1>Article title</h1><p>Body.</p>', 'Article title');

    self::assertSame(1, \substr_count($markdown, '# Article title'));
  }

  public function testTitleEntitiesAreDecoded(): void {
    $markdown = $this->render('<p>Body.</p>', 'Drupal &amp; PHP');

    self::assertStringStartsWith("# Drupal & PHP\n\n", $markdown);
  }

  private function render(string $html, string $title): string {
    $title_resolver = $this->createMock(TitleResolverInterface::class);
    $title_resolver->method('getTitle')->willReturn($title);

    $renderer = $this->createMock(RendererInterface::class);
    $renderer->method('executeInRenderContext')->willReturnCallback(
      static fn (RenderContext $context, callable $callback) => $callback(),
    );
    $renderer->method('render')->willReturn($html);

    $event_dispatcher = $this->createMock(EventDispatcherInterface::class);
    $event_dispatcher->method('dispatch')->willReturnArgument(0);

    $route_match = $this->createMock(RouteMatchInterface::class);
    $route_match->method('getRouteObject')->willReturn(new Route('/node/1'));
    $route_match->method('getRouteName')->willReturn('entity.node.canonical');

    $llms_renderer = new LlmsRenderer(
      $title_resolver,
      $renderer,
      new HtmlToMarkdownConverter(),
      $event_dispatcher,
    );

    return (string) $llms_renderer
      ->renderResponse(['#markup' => ''], Request::create('/node/1'), $route_match)
      ->getContent();
  }

}
