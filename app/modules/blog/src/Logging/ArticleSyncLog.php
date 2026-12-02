<?php

declare(strict_types=1);

namespace Drupal\app_blog\Logging;

use Drupal\app_contract\Logging\OperationLog;
use Psr\Log\LogLevel;

/**
 * Wide log of one article sync.
 *
 * `outcome` describes the result (success, skipped, exception), `action` is
 * set only when the article was actually persisted (created or updated), and
 * `languages` lists every translation the article carries.
 */
final class ArticleSyncLog extends OperationLog {

  public const string MESSAGE = 'Blog: article sync';

  public function withNodeId(int $node_id): self {
    return $this->set('nid', $node_id);
  }

  public function withAction(string $action): self {
    return $this->set('action', $action);
  }

  /**
   * @param list<string> $languages
   */
  public function withLanguages(array $languages): self {
    return $this->set('languages', $languages);
  }

  public static function start(string $external_id): self {
    return new self([
      'operation' => 'article_sync',
      'external_id' => $external_id,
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
      'skipped' => LogLevel::NOTICE,
      default => parent::level(),
    };
  }

}
