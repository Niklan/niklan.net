<?php

declare(strict_types=1);

namespace Drupal\app_log\Logging;

use Drupal\app_contract\Logging\WideLog;
use Drupal\app_log\Browser\BrowserContext;
use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\Redactor;

/**
 * Wide log of one report sent by the browser.
 *
 * The entry is the report as the server understood it. Redaction happens here,
 * at the point where the data is mapped, so a call site cannot accidentally
 * write an unmasked address or token. A browser report has no outcome, so the
 * level does not come from the data: the endpoint's level rules resolve it and
 * pass it in.
 */
final class BrowserReportLog extends WideLog {

  public const string MESSAGE = 'Browser: report';

  private ?string $psrLevel = NULL;

  public function withLevel(string $psr_level): self {
    $this->psrLevel = $psr_level;

    return $this;
  }

  public static function start(BrowserReport $report, Redactor $redactor): self {
    return new self([
      'operation' => 'browser_report',
      // The report type is the variant of this class's event, not an
      // operation: it varies per entry, so it is `kind`.
      'kind' => $report->type->value,
      'message' => $redactor->redact($report->message),
      'source' => $redactor->redact($report->source),
      'line' => $report->line,
      'column' => $report->column,
      'stack' => $redactor->redact($report->stack),
      'page' => $redactor->redact($report->page),
      'page_version' => $report->pageVersion,
      'user_agent' => $report->userAgent,
      'browser' => self::browser($report->context, $redactor),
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
    return $this->psrLevel ?? parent::level();
  }

  /**
   * @return array<string, mixed>
   */
  private static function browser(BrowserContext $context, Redactor $redactor): array {
    $browser = $context->toArray();

    if ($context->referrer !== '') {
      $browser['referrer'] = $redactor->redact($context->referrer);
    }

    if ($context->query !== '') {
      $browser['query'] = $redactor->redact($context->query);
    }

    if ($context->breadcrumbs === []) {
      return $browser;
    }

    $browser['breadcrumbs'] = \array_map(
      static fn (array $crumb): array => [...$crumb, 'detail' => $redactor->redact($crumb['detail'])],
      $context->breadcrumbs,
    );

    return $browser;
  }

}
