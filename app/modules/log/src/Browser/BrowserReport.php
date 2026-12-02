<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

use Drupal\app_log\Exception\InvalidBrowserReportException;

final readonly class BrowserReport {

  public function __construct(
    public BrowserReportType $type,
    public string $message = '',
    public string $source = '',
    public int $line = 0,
    public int $column = 0,
    public string $stack = '',
    public string $page = '',
    public string $userAgent = '',
    public string $pageVersion = '',
    public BrowserContext $context = new BrowserContext(),
  ) {}

  /**
   * @throws \Drupal\app_log\Exception\InvalidBrowserReportException
   */
  public static function fromPayload(mixed $payload, string $user_agent): self {
    if (!\is_array($payload)) {
      throw new InvalidBrowserReportException('The payload must be an object.');
    }

    $raw_type = $payload['type'] ?? NULL;
    if (!\is_string($raw_type)) {
      throw new InvalidBrowserReportException('The payload must have a report type.');
    }

    $type = BrowserReportType::tryFrom($raw_type);
    if ($type === NULL) {
      throw new InvalidBrowserReportException(\sprintf('Unknown report type "%s".', $raw_type));
    }

    try {
      return new self(
        type: $type,
        message: self::readString($payload, 'message'),
        source: self::readString($payload, 'source'),
        line: self::readInt($payload, 'line'),
        column: self::readInt($payload, 'column'),
        stack: self::readString($payload, 'stack'),
        page: self::readString($payload, 'page'),
        userAgent: $user_agent,
        pageVersion: self::readString($payload, 'pageVersion'),
        context: BrowserContext::fromPayload($payload['context'] ?? NULL),
      );
    }
    catch (\TypeError $e) {
      throw new InvalidBrowserReportException('Invalid browser report: ' . $e->getMessage(), previous: $e);
    }
  }

  /**
   * @param array<mixed> $payload
   */
  private static function readString(array $payload, string $key): string {
    $value = $payload[$key] ?? '';

    if (!\is_string($value)) {
      throw new \TypeError(\sprintf('The "%s" field must be a string.', $key));
    }

    return $value;
  }

  /**
   * @param array<mixed> $payload
   */
  private static function readInt(array $payload, string $key): int {
    $value = $payload[$key] ?? 0;

    if (!\is_int($value)) {
      throw new \TypeError(\sprintf('The "%s" field must be an integer.', $key));
    }

    return $value;
  }

}
