<?php

declare(strict_types=1);

namespace Drupal\Tests\app_blog\Unit\Sync\Html;

use Drupal\app_blog\Sync\Domain\ArticleProcessingContext;
use Drupal\app_blog\Sync\Domain\ArticleTranslation;
use Drupal\app_blog\Sync\Html\FootnoteRefsProcessor;
use Drupal\Component\Utility\Html;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FootnoteRefsProcessor::class)]
final class FootnoteRefsProcessorTest extends UnitTestCase {

  private FootnoteRefsProcessor $processor;
  private ArticleProcessingContext $context;

  #[\Override]
  protected function setUp(): void {
    parent::setUp();

    $this->processor = new FootnoteRefsProcessor();
    $this->context = new ArticleProcessingContext(
      new ArticleTranslation(
        sourcePath: 'article.ru.md',
        language: 'ru',
        title: 'Test',
        description: 'Test',
        posterPath: 'poster.png',
        contentDirectory: '/content/blog/article',
      ),
      '/content',
    );
  }

  public function testAdjacentReferencesGrouped(): void {
    $dom = Html::load($this->reference(1) . $this->reference(2) . $this->reference(3));

    $this->processor->process($dom, $this->context);

    self::assertSame([3], $this->groupSizes($dom));
  }

  public function testSeparatedReferencesNotGrouped(): void {
    $html = '<p>Text' . $this->reference(1) . ' or higher' . $this->reference(2) . '.</p>';
    $dom = Html::load($html);

    $this->processor->process($dom, $this->context);

    self::assertSame([], $this->groupSizes($dom));
  }

  public function testReferenceSeparatedBySpaceNotGrouped(): void {
    $dom = Html::load('<p>' . $this->reference(1) . ' ' . $this->reference(2) . '</p>');

    $this->processor->process($dom, $this->context);

    self::assertSame([], $this->groupSizes($dom));
  }

  public function testSingleReferenceNotGrouped(): void {
    $dom = Html::load('<p>Text' . $this->reference(1) . '.</p>');

    $this->processor->process($dom, $this->context);

    self::assertSame([], $this->groupSizes($dom));
  }

  public function testReferencesInDifferentParentsNotGrouped(): void {
    $dom = Html::load(
      '<p>' . $this->reference(1) . '</p><p>' . $this->reference(2) . '</p>',
    );

    $this->processor->process($dom, $this->context);

    self::assertSame([], $this->groupSizes($dom));
  }

  public function testGroupEndsAtSeparatedReference(): void {
    $html = '<p>'
      . $this->reference(1) . $this->reference(2) . ' and '
      . $this->reference(3) . $this->reference(4)
      . '</p>';
    $dom = Html::load($html);

    $this->processor->process($dom, $this->context);

    self::assertSame([2, 2], $this->groupSizes($dom));
    self::assertSame(['1', '2', '3', '4'], $this->numbers($dom));
  }

  public function testSuperscriptWithoutReferenceIgnored(): void {
    $dom = Html::load('<p><sup>2</sup>' . $this->reference(1) . $this->reference(2) . '</p>');

    $this->processor->process($dom, $this->context);

    self::assertSame([2], $this->groupSizes($dom));
    self::assertStringContainsString('<sup>2</sup>', Html::serialize($dom));
  }

  /**
   * Returns the number of references in each cluster, in document order.
   *
   * @return list<int>
   */
  private function groupSizes(\DOMDocument $dom): array {
    $sizes = [];
    foreach ($this->query($dom, '//span[@class="footnote-refs"]') as $group) {
      $sizes[] = $group instanceof \DOMElement
        ? $group->getElementsByTagName('sup')->length
        : 0;
    }

    return $sizes;
  }

  /**
   * @return list<string>
   */
  private function numbers(\DOMDocument $dom): array {
    $numbers = [];
    foreach ($this->query($dom, '//sup/a[@class="footnote-ref"]') as $reference) {
      $numbers[] = $reference->textContent;
    }

    return $numbers;
  }

  /**
   * @return \DOMNodeList<\DOMNode>
   */
  private function query(\DOMDocument $dom, string $expression): \DOMNodeList {
    $result = (new \DOMXPath($dom))->query($expression);
    \assert($result instanceof \DOMNodeList);

    return $result;
  }

  private function reference(int $number): string {
    return \sprintf(
      '<sup id="fn-ref-%1$d"><a class="footnote-ref" href="#fn-%1$d" role="doc-noteref">%1$d</a></sup>',
      $number,
    );
  }

}
