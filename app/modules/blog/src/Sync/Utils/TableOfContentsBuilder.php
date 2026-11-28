<?php

declare(strict_types=1);

namespace Drupal\app_blog\Sync\Utils;

use Drupal\Component\Utility\Html;

final class TableOfContentsBuilder {

  /**
   * Builds the table of contents from the article's top-level headings.
   *
   * Only H2 headings are included. The table of contents is a compact
   * navigation aid, and nested levels make it noisy; the article structure
   * already groups the details under these sections.
   *
   * @return list<array{text: string, anchor: string}>
   *   The heading text and its permalink anchor.
   */
  public function build(string $html): array {
    if (!\str_contains($html, 'heading-permalink')) {
      return [];
    }

    return $this->collectHeadings(Html::load($html));
  }

  /**
   * @return list<array{text: string, anchor: string}>
   */
  private function collectHeadings(\DOMDocument $dom): array {
    $xpath = new \DOMXPath($dom);
    $links = $xpath->query('//a[@class="heading-permalink"]');

    if (!$links instanceof \DOMNodeList) {
      return [];
    }

    $headings = [];
    foreach ($links as $link) {
      \assert($link instanceof \DOMElement);
      $heading = $link->parentNode;

      if (!$heading instanceof \DOMElement || $heading->tagName !== 'h2') {
        continue;
      }

      $headings[] = [
        'text' => $this->extractHeadingText($heading),
        'anchor' => $link->getAttribute('href'),
      ];
    }

    return $headings;
  }

  private function extractHeadingText(\DOMElement $heading): string {
    $text = '';
    foreach ($heading->childNodes as $child) {
      if ($child->nodeType !== \XML_TEXT_NODE) {
        continue;
      }

      $text .= $child->textContent;
    }
    return \trim($text);
  }

}
