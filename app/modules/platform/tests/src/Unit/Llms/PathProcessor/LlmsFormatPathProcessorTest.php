<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Llms\PathProcessor;

use Drupal\app_platform\Llms\LlmsRoutePolicy;
use Drupal\app_platform\Llms\PathProcessor\LlmsFormatPathProcessor;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Route;

#[CoversClass(LlmsFormatPathProcessor::class)]
final class LlmsFormatPathProcessorTest extends UnitTestCase {

  public function testContentRouteBecomesAbsoluteMarkdownLink(): void {
    $options = [
      'route' => new Route('/blog', options: ['_llms' => TRUE]),
      'route_name' => 'app_blog.blog_list',
    ];

    $this->createProcessor()->processOutbound('/blog', $options);

    self::assertSame('llms', $options['query']['_format']);
    self::assertTrue($options['absolute']);
  }

  public function testNonContentRouteKeepsOriginalUrl(): void {
    $options = [
      'route' => new Route('/user/login'),
      'route_name' => 'user.login',
    ];

    $this->createProcessor()->processOutbound('/user/login', $options);

    self::assertArrayNotHasKey('query', $options);
    self::assertArrayNotHasKey('absolute', $options);
  }

  public function testUnroutedUrlIsUntouched(): void {
    $options = [];

    $this->createProcessor()->processOutbound('/sites/default/files/report.pdf', $options);

    self::assertSame([], $options);
  }

  public function testHtmlRequestIsUntouched(): void {
    $options = [
      'route' => new Route('/blog', options: ['_llms' => TRUE]),
      'route_name' => 'app_blog.blog_list',
    ];

    $this->createProcessor(llms: FALSE)->processOutbound('/blog', $options);

    self::assertArrayNotHasKey('query', $options);
    self::assertArrayNotHasKey('absolute', $options);
  }

  private function createProcessor(bool $llms = TRUE): LlmsFormatPathProcessor {
    $request = Request::create('/blog');

    if ($llms) {
      $request->setRequestFormat('llms');
    }

    $request_stack = new RequestStack();
    $request_stack->push($request);

    return new LlmsFormatPathProcessor($request_stack, new LlmsRoutePolicy());
  }

}
