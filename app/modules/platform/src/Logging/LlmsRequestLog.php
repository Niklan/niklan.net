<?php

declare(strict_types=1);

namespace Drupal\app_platform\Logging;

use Drupal\app_contract\Logging\OperationLog;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Request;

/**
 * Wide log of one request for LLMS content.
 *
 * The outcome follows the status: a served request is a success, a client
 * error is a warning (bots ask for paths that never existed), a server error
 * stays an error.
 */
final class LlmsRequestLog extends OperationLog {

  public const string MESSAGE = 'Platform: LLMS request';

  public function withResponse(int $status, string $cache): self {
    $this->set('status', $status);
    $this->set('cache', $cache);

    return $this->withOutcome(match (TRUE) {
      $status >= 500 => 'server_error',
      $status >= 400 => 'client_error',
      default => 'success',
    });
  }

  public static function start(Request $request): self {
    return new self([
      'operation' => 'llms_request',
      'path' => $request->getPathInfo(),
      'query' => $request->server->getString('QUERY_STRING'),
      'ip' => $request->getClientIp() ?? '',
      'user_agent' => $request->headers->get('User-Agent') ?? '',
      'referer' => $request->headers->get('Referer') ?? '',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function getMessage(): string {
    return self::MESSAGE;
  }

  /**
   * {@inheritdoc}
   */
  protected function level(): string {
    return match ($this->data['outcome'] ?? NULL) {
      'client_error' => LogLevel::WARNING,
      default => parent::level(),
    };
  }

}
