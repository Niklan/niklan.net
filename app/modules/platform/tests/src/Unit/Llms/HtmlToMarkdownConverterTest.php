<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Llms;

use Drupal\app_platform\Llms\HtmlToMarkdownConverter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(HtmlToMarkdownConverter::class)]
final class HtmlToMarkdownConverterTest extends UnitTestCase {

  public function testHeadingPermalinksAreRemoved(): void {
    $html = '<h2>Installation<a class="heading-permalink" href="#installation" title="Permalink">¶</a></h2><p>Text.</p>';

    $markdown = new HtmlToMarkdownConverter()->convert($html);

    self::assertStringNotContainsString('¶', $markdown);
    self::assertStringNotContainsString('Permalink', $markdown);
    self::assertStringContainsString('## Installation', $markdown);
    self::assertStringContainsString('Text.', $markdown);
  }

  public function testButtonLabelsAreRemoved(): void {
    $html = '<div class="code-block__actions"><button>Copy</button><button>Expand</button></div>'
      . '<pre><code>drush cron</code></pre>';

    $markdown = new HtmlToMarkdownConverter()->convert($html);

    self::assertStringNotContainsString('Copy', $markdown);
    self::assertStringNotContainsString('Expand', $markdown);
    self::assertStringContainsString('drush cron', $markdown);
  }

  public function testLinksArePreserved(): void {
    $markdown = new HtmlToMarkdownConverter()->convert('<p><a href="/blog">Blog</a></p>');

    self::assertStringContainsString('[Blog](/blog)', $markdown);
  }

  public function testRootRelativeUrlsBecomeAbsolute(): void {
    $html = '<p><a href="/blog">Blog</a> <img src="/image.png" alt="Image"></p>';

    $markdown = new HtmlToMarkdownConverter()->convert($html, 'https://niklan.test/');

    self::assertStringContainsString('(https://niklan.test/blog)', $markdown);
    self::assertStringContainsString('(https://niklan.test/image.png)', $markdown);
  }

  public function testAbsoluteUrlsArePreserved(): void {
    $html = '<p><a href="https://example.com">External</a> <a href="#top">Top</a>'
      . ' <img src="//cdn.example.com/image.png" alt="CDN"></p>';

    $markdown = new HtmlToMarkdownConverter()->convert($html, 'https://niklan.test');

    self::assertStringContainsString('(https://example.com)', $markdown);
    self::assertStringContainsString('(#top)', $markdown);
    self::assertStringContainsString('(//cdn.example.com/image.png)', $markdown);
  }

}
