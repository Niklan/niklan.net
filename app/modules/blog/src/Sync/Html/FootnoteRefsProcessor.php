<?php

declare(strict_types=1);

namespace Drupal\app_blog\Sync\Html;

use Drupal\app_blog\Sync\Contract\HtmlContentProcessor;
use Drupal\app_blog\Sync\Domain\ArticleProcessingContext;

/**
 * Groups footnote references that directly follow each other.
 *
 * CommonMark renders every reference as a separate sup with no whitespace in
 * between, while references that only share a line are separated by text. CSS
 * sibling combinators ignore text nodes, so they cannot tell those cases apart
 * and would merge unrelated references. A wrapper element gives the theme a
 * reliable hook to draw a cluster of references as one capsule.
 */
final readonly class FootnoteRefsProcessor implements HtmlContentProcessor {

  /**
   * Class of the element that wraps a cluster of references.
   */
  public const string GROUP_CLASS = 'footnote-refs';

  #[\Override]
  public function process(\DOMDocument $dom, ArticleProcessingContext $context): void {
    foreach ($this->collectRuns($this->findReferences($dom)) as $run) {
      $this->group($dom, $run);
    }
  }

  /**
   * Finds all footnote reference superscripts in document order.
   *
   * @return list<\DOMElement>
   */
  private function findReferences(\DOMDocument $dom): array {
    $nodes = (new \DOMXPath($dom))->query(
      "//sup[a[contains(concat(' ', normalize-space(@class), ' '), ' footnote-ref ')]]",
    );
    if (!$nodes instanceof \DOMNodeList) {
      return [];
    }

    $references = [];
    foreach ($nodes as $node) {
      if (!($node instanceof \DOMElement)) {
        continue;
      }

      $references[] = $node;
    }

    return $references;
  }

  /**
   * Splits references into runs of directly following siblings.
   *
   * @param list<\DOMElement> $references
   *
   * @return list<list<\DOMElement>>
   */
  private function collectRuns(array $references): array {
    $runs = [];
    $run = [];
    $previous = NULL;

    foreach ($references as $reference) {
      if ($previous !== NULL && !$this->areAdjacent($previous, $reference)) {
        $runs[] = $run;
        $run = [];
      }

      $run[] = $reference;
      $previous = $reference;
    }
    $runs[] = $run;

    return \array_values(\array_filter($runs, static fn (array $run): bool => \count($run) > 1));
  }

  /**
   * Checks that two references are siblings with no content between them.
   */
  private function areAdjacent(\DOMElement $left, \DOMElement $right): bool {
    if ($left->parentNode !== $right->parentNode) {
      return FALSE;
    }

    // Only empty text nodes are skipped: any rendered character between the
    // references means the author kept them apart.
    $between = $left->nextSibling;
    while ($between instanceof \DOMText && $between->data === '') {
      $between = $between->nextSibling;
    }

    return $between === $right;
  }

  /**
   * @param list<\DOMElement> $run
   */
  private function group(\DOMDocument $dom, array $run): void {
    $wrapper = $dom->createElement('span');
    $wrapper->setAttribute('class', self::GROUP_CLASS);

    $run[0]->parentNode?->insertBefore($wrapper, $run[0]);

    foreach ($run as $reference) {
      $wrapper->appendChild($reference);
    }
  }

}
