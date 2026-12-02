<?php

declare(strict_types=1);

namespace Drupal\app_log\Browser;

enum BrowserReportType: string {

  case Error = 'error';
  case UnhandledRejection = 'unhandledrejection';
  case Resource = 'resource';
  case Deprecation = 'deprecation';
  case Intervention = 'intervention';
  case Console = 'console';
  case Performance = 'performance';

}
