<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Llms\EventSubscriber;

use Drupal\app_platform\Llms\EventSubscriber\LlmsFooterSubscriber;
use Drupal\app_platform\Llms\LlmsResponseAlterEvent;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(LlmsFooterSubscriber::class)]
final class LlmsFooterSubscriberTest extends UnitTestCase {

  public function testLinksAreAbsoluteAndDropMarkdownFormat(): void {
    $markdown = $this->appendFooter('https://niklan.test/blog?page=2&_format=llms');

    self::assertStringContainsString('- [View page](https://niklan.test/blog?page=2)', $markdown);
    self::assertStringContainsString('- [Site index](https://niklan.test/llms.txt)', $markdown);
  }

  public function testFrontPageCanonicalLink(): void {
    $markdown = $this->appendFooter('https://niklan.test/?_format=llms');

    self::assertStringContainsString('- [View page](https://niklan.test/)', $markdown);
  }

  private function appendFooter(string $uri): string {
    $event = new LlmsResponseAlterEvent(
      'Body.',
      Request::create($uri),
      $this->createMock(RouteMatchInterface::class),
    );

    new LlmsFooterSubscriber($this->getStringTranslationStub())->onAlter($event);

    return $event->getMarkdown();
  }

}
