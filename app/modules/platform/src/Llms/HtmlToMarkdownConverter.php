<?php

declare(strict_types=1);

namespace Drupal\app_platform\Llms;

use Drupal\Component\Utility\Html;
use League\HTMLToMarkdown\HtmlConverter;

final readonly class HtmlToMarkdownConverter {

  /**
   * Converts HTML into Markdown.
   *
   * @param string $html
   *   The HTML to convert.
   * @param string|null $base_url
   *   Absolute base URL used to make root-relative links and images absolute,
   *   for example `https://niklan.net`. When omitted, URLs are left as is.
   */
  public function convert(string $html, ?string $base_url = NULL): string {
    $converter = new HtmlConverter([
      'strip_tags' => TRUE,
      'header_style' => 'atx',
      // Buttons never carry content an agent can act upon, but their labels
      // ("Copy", "Expand") otherwise leak into the Markdown output.
      'remove_nodes' => 'script style nav form iframe button',
    ]);

    return $converter->convert($this->prepareHtml($html, $base_url));
  }

  /**
   * Removes browser-only markup and makes URLs independent of the site.
   *
   * Drupal-generated links already go through the outbound path processor,
   * but links and images stored in content are plain HTML attributes. Without
   * this pass they stay relative and break once the Markdown document is
   * copied out of the site (chat clients, notes, archives).
   */
  private function prepareHtml(string $html, ?string $base_url): string {
    $has_permalinks = \str_contains($html, 'heading-permalink');

    if (!$has_permalinks && $base_url === NULL) {
      return $html;
    }

    $document = Html::load($html);
    $xpath = new \DOMXPath($document);

    if ($has_permalinks) {
      $this->removeHeadingPermalinks($xpath);
    }

    if ($base_url !== NULL) {
      $this->makeUrlsAbsolute($xpath, \rtrim($base_url, '/'));
    }

    return Html::serialize($document);
  }

  /**
   * Removes the visual permalink anchors from headings.
   *
   * The anchors are added at content sync time and only make sense in a
   * browser, where they are used for copy-link behavior. `remove_nodes` only
   * accepts tag names, so elements targeted by class are stripped here.
   */
  private function removeHeadingPermalinks(\DOMXPath $xpath): void {
    $links = $xpath->query('//a[@class="heading-permalink"]');

    if (!$links instanceof \DOMNodeList) {
      return;
    }

    foreach ($links as $link) {
      \assert($link instanceof \DOMElement);
      $link->parentNode?->removeChild($link);
    }
  }

  private function makeUrlsAbsolute(\DOMXPath $xpath, string $base_url): void {
    $attributes = [
      'a' => 'href',
      'img' => 'src',
    ];

    foreach ($attributes as $tag => $attribute) {
      $this->makeAttributeAbsolute($xpath, $tag, $attribute, $base_url);
    }
  }

  private function makeAttributeAbsolute(\DOMXPath $xpath, string $tag, string $attribute, string $base_url): void {
    $nodes = $xpath->query("//{$tag}[@{$attribute}]");

    if (!$nodes instanceof \DOMNodeList) {
      return;
    }

    foreach ($nodes as $node) {
      \assert($node instanceof \DOMElement);
      $url = $node->getAttribute($attribute);

      if (!$this->isRootRelative($url)) {
        continue;
      }

      $node->setAttribute($attribute, $base_url . $url);
    }
  }

  private function isRootRelative(string $url): bool {
    return \str_starts_with($url, '/') && !\str_starts_with($url, '//');
  }

}
