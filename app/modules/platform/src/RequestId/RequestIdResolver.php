<?php

declare(strict_types=1);

namespace Drupal\app_platform\RequestId;

use Drupal\app_contract\Contract\RequestId\RequestIdProvider;
use Drupal\Component\Uuid\UuidInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class RequestIdResolver implements RequestIdProvider {

  private ?string $generated = NULL;

  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly UuidInterface $uuid,
  ) {}

  #[\Override]
  public function get(): string {
    $request = $this->requestStack->getCurrentRequest();

    return $request instanceof Request
        ? $this->fromRequest($request)
        : $this->generated();
  }

  public function fromRequest(Request $request): string {
    $value = $request->headers->get(self::HEADER);

    // The header is client-controlled when no proxy overwrites it, so only a
    // short, plain token is trusted.
    return \is_string($value) && \preg_match('/^[\w.-]{1,64}$/', $value) === 1
        ? $value
        : $this->generated();
  }

  private function generated(): string {
    return $this->generated ??= $this->uuid->generate();
  }

}
