<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

/**
 * The state of the browser at the moment of the report.
 *
 * Core fields are strict: a payload that does not fit them is a broken client.
 * Details of the browser and the page are best effort, because the browser is
 * allowed not to know them; a detail of an unexpected type is dropped alone
 * instead of costing the report.
 */
final readonly class BrowserContext {

  public const int MAX_BREADCRUMBS = 20;
  public const int MAX_BREADCRUMB_DETAIL = 300;
  private const int MAX_SHORT = 64;
  private const int MAX_URL = 500;

  /**
   * @param list<array{type: string, detail: string, at: int}> $breadcrumbs
   */
  public function __construct(
    public string $viewport = '',
    public string $language = '',
    public string $connection = '',
    public bool $online = TRUE,
    public string $visibility = '',
    public bool $loaded = FALSE,
    public int $uptimeMs = 0,
    public bool $webdriver = FALSE,
    public ?float $dpr = NULL,
    public ?bool $saveData = NULL,
    public string $colorScheme = '',
    public string $referrer = '',
    public string $query = '',
    public string $sessionId = '',
    public string $fingerprint = '',
    public string $previousRequestId = '',
    public string $initiatorType = '',
    public ?int $httpStatus = NULL,
    public string $metric = '',
    public ?float $metricValue = NULL,
    public array $breadcrumbs = [],
  ) {}

  /**
   * @return array<string, mixed>
   */
  public function toArray(): array {
    return [
      'viewport' => $this->viewport,
      'language' => $this->language,
      'connection' => $this->connection,
      'online' => $this->online,
      'visibility' => $this->visibility,
      'loaded' => $this->loaded,
      'uptime_ms' => $this->uptimeMs,
      'webdriver' => $this->webdriver,
    ] + \array_filter([
      'dpr' => $this->dpr,
      'save_data' => $this->saveData,
      'color_scheme' => $this->colorScheme,
      'referrer' => $this->referrer,
      'query' => $this->query,
      'session_id' => $this->sessionId,
      'fingerprint' => $this->fingerprint,
      'previous_request_id' => $this->previousRequestId,
      'initiator_type' => $this->initiatorType,
      'http_status' => $this->httpStatus,
      'metric' => $this->metric,
      'metric_value' => $this->metricValue,
      'breadcrumbs' => $this->breadcrumbs,
    ], static fn (mixed $value): bool => $value !== NULL && $value !== '' && $value !== []);
  }

  /**
   * @throws \TypeError
   */
  public static function fromPayload(mixed $payload): self {
    if ($payload === NULL) {
      return new self();
    }

    if (!\is_array($payload)) {
      throw new \TypeError('The context must be an object.');
    }

    return new self(
      viewport: self::readString($payload, 'viewport'),
      language: self::readString($payload, 'language'),
      connection: self::readString($payload, 'connection'),
      online: self::readBool($payload, 'online', default: TRUE),
      visibility: self::readString($payload, 'visibility'),
      loaded: self::readBool($payload, 'loaded', default: FALSE),
      uptimeMs: self::readInt($payload, 'uptimeMs'),
      webdriver: self::readBool($payload, 'webdriver', default: FALSE),
      dpr: self::optionalFloat($payload, 'dpr'),
      saveData: self::optionalBool($payload, 'saveData'),
      colorScheme: self::optionalString($payload, 'colorScheme', 10),
      referrer: self::optionalString($payload, 'referrer', self::MAX_URL),
      query: self::optionalString($payload, 'query', self::MAX_URL),
      sessionId: self::optionalString($payload, 'sessionId', self::MAX_SHORT),
      fingerprint: self::optionalString($payload, 'fingerprint', self::MAX_SHORT),
      previousRequestId: self::optionalString($payload, 'previousRequestId', self::MAX_SHORT),
      initiatorType: self::optionalString($payload, 'initiatorType', 20),
      httpStatus: self::optionalInt($payload, 'httpStatus'),
      metric: self::optionalString($payload, 'metric', 20),
      metricValue: self::optionalFloat($payload, 'metricValue'),
      breadcrumbs: self::breadcrumbs($payload['breadcrumbs'] ?? NULL),
    );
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

  /**
   * @param array<mixed> $payload
   */
  private static function readBool(array $payload, string $key, bool $default): bool {
    $value = $payload[$key] ?? $default;

    if (!\is_bool($value)) {
      throw new \TypeError(\sprintf('The "%s" field must be a boolean.', $key));
    }

    return $value;
  }

  /**
   * @param array<mixed> $payload
   */
  private static function optionalString(array $payload, string $key, int $max): string {
    $value = $payload[$key] ?? NULL;

    return \is_string($value) ? \mb_substr($value, 0, $max) : '';
  }

  /**
   * @param array<mixed> $payload
   */
  private static function optionalInt(array $payload, string $key): ?int {
    $value = $payload[$key] ?? NULL;

    return \is_int($value) ? $value : NULL;
  }

  /**
   * @param array<mixed> $payload
   */
  private static function optionalFloat(array $payload, string $key): ?float {
    $value = $payload[$key] ?? NULL;

    return \is_int($value) || \is_float($value) ? (float) $value : NULL;
  }

  /**
   * @param array<mixed> $payload
   */
  private static function optionalBool(array $payload, string $key): ?bool {
    $value = $payload[$key] ?? NULL;

    return \is_bool($value) ? $value : NULL;
  }

  /**
   * @return list<array{type: string, detail: string, at: int}>
   */
  private static function breadcrumbs(mixed $value): array {
    if (!\is_array($value)) {
      return [];
    }

    $breadcrumbs = \array_values(\array_filter(\array_map(self::breadcrumb(...), $value)));

    // The actions right before the failure matter most.
    return \array_slice($breadcrumbs, -self::MAX_BREADCRUMBS);
  }

  /**
   * @return array{type: string, detail: string, at: int}|null
   */
  private static function breadcrumb(mixed $crumb): ?array {
    if (!\is_array($crumb)) {
      return NULL;
    }

    $type = self::optionalString($crumb, 'type', 20);

    return $type === ''
      ? NULL
      : [
        'type' => $type,
        'detail' => self::optionalString($crumb, 'detail', self::MAX_BREADCRUMB_DETAIL),
        'at' => self::optionalInt($crumb, 'at') ?? 0,
      ];
  }

}
