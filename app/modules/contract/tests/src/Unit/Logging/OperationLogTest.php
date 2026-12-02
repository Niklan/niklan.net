<?php

declare(strict_types=1);

namespace Drupal\Tests\app_contract\Unit\Logging;

use Drupal\app_contract\Logging\OperationLog;
use Drupal\Tests\app_contract\Fixture\TestLog;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(OperationLog::class)]
final class OperationLogTest extends UnitTestCase {

  public function testOutcomeIsStored(): void {
    $log = TestLog::start()->withOutcome('created');

    self::assertSame('created', $log->toArray()['outcome']);
  }

  public function testErrorAddsMessageAndType(): void {
    $log = TestLog::start()->withError(new \RuntimeException('boom'));

    $data = $log->toArray();
    self::assertSame('boom', $data['error_message']);
    self::assertSame(\RuntimeException::class, $data['error_type']);
    self::assertArrayNotHasKey('error_file', $data);
  }

  public function testDetailedErrorAddsLocation(): void {
    $exception = new \RuntimeException('boom');

    $data = TestLog::start()->withDetailedError($exception)->toArray();

    self::assertSame(__FILE__, $data['error_file']);
    self::assertSame($exception->getLine(), $data['error_line']);
  }

}
