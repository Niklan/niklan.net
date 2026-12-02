# App: Contract

Contracts, interfaces, DTOs and value objects shared by the `app_*` modules.

## Wide logs

A wide log (canonical log line) describes **one operation in one entry**,
instead of writing a line per step. Create it when the operation starts,
enrich it as the operation goes, and commit it exactly once in `finally`.

Base classes: `Drupal\app_contract\Logging\WideLog` (contract and emit) and
`Drupal\app_contract\Logging\OperationLog` (`outcome`, error helpers).

Rules:

- One entry per operation. Never log inside branches in addition to the
  commit, otherwise one operation produces several entries again.
- `getMessage()` returns one neutral `MESSAGE` constant. The string carries no
  result of its own: it is written for success and failure alike, the result
  is in `outcome` and in the level. Never build it from runtime values — a
  varying value (an error text, a path) belongs to a field.
- `outcome` is always set. The level is derived from it: `success` → info,
  anything else → error. Override `level()` for other mappings (e.g. `skipped`
  at notice).
- `duration_ms` is added by `commit()`; never measure time at the call site.
- Use `withError()` for the message and class, `withDetailedError()` to add the
  file and line.
- Use `set()` for one field and `merge()` when the entry is filled from a value
  object that already carries several fields.
- Keep command progress output separate: print it to the console, do not send
  it through the same log channel.

```php
final class ArticleSyncLog extends OperationLog {

  public const string MESSAGE = 'Blog: article sync';

  public static function start(string $externalId): self {
    return new self([
      'operation' => 'article_sync',
      'external_id' => $externalId,
    ]);
  }

  public function withAction(string $action): static {
    return $this->set('action', $action);
  }

  #[\Override]
  protected function getMessage(): string {
    return self::MESSAGE;
  }

  #[\Override]
  protected function level(): string {
    return match ($this->data['outcome'] ?? NULL) {
      'skipped' => LogLevel::NOTICE,
      default => parent::level(),
    };
  }

}

$log = ArticleSyncLog::start($article->id);
try {
  // ... business logic, enrich the log as you go ...
  $log->withOutcome('success')->withAction('updated');
}
catch (\Throwable $exception) {
  $log->withOutcome('exception')->withError($exception);
  throw $exception;
}
finally {
  $log->commit($this->logger);
}
```
