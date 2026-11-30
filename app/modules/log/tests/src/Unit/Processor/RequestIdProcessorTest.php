<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Processor;

use Drupal\app_contract\Contract\RequestId\RequestIdProvider;
use Drupal\app_log\Processor\RequestIdProcessor;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\PhpUnit\ProphecyTrait;

#[CoversClass(RequestIdProcessor::class)]
final class RequestIdProcessorTest extends UnitTestCase {

  use ProphecyTrait;

  public function testAddsRequestId(): void {
    $request_id = $this->prophesize(RequestIdProvider::class);
    $request_id->get()->willReturn('abc-123');

    $record = new RequestIdProcessor($request_id->reveal())(new LogRecord(new \DateTimeImmutable(), 'test', Level::Info, 'message'));

    self::assertSame('abc-123', $record->extra['request_id']);
  }

}
