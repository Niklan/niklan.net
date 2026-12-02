/* global ReportingObserver */
((Drupal) => {
  /**
   * Reports uncaught errors, rejected promises, failed resources and browser
   * deprecation and intervention reports.
   *
   * @param {Drupal.appLog.Reporter} reporter The reporter.
   */
  (Drupal.appLog ??= {}).watchErrors = (reporter) => {
    // A failed Drupal AJAX request throws a Drupal.AjaxError from the AJAX
    // complete handler, so it arrives here as an uncaught error as well.
    window.addEventListener('error', (event) => {
      reporter.report('error', {
        message: event.message,
        source: event.filename,
        line: event.lineno,
        column: event.colno,
        stack: event.error?.stack ?? '',
      });
    });

    window.addEventListener('unhandledrejection', ({ reason }) => {
      const isError = reason instanceof Error;

      reporter.report('unhandledrejection', {
        message: isError ? reason.message : String(reason),
        stack: isError ? (reason.stack ?? '') : '',
      });
    });

    // Load errors of <img>, <script>, <link> and media do not bubble.
    window.addEventListener(
      'error',
      ({ target }) => {
        if (!(target instanceof Element)) {
          return;
        }

        const source = target.currentSrc || target.src || target.href || '';
        // Chromium only; 0 when unknown, e.g. blocked before a response.
        const timing = performance.getEntriesByName?.(source).pop();

        reporter.report('resource', {
          message: `Failed to load ${target.tagName.toLowerCase()}`,
          source,
          context: {
            initiatorType: timing?.initiatorType ?? target.tagName.toLowerCase(),
            httpStatus: timing?.responseStatus || undefined,
          },
        });
      },
      true,
    );

    document.fonts?.addEventListener('loadingerror', ({ fontfaces }) => {
      fontfaces.forEach((font) => {
        reporter.report('resource', {
          message: `Failed to load font ${font.family}`,
          context: { initiatorType: 'font' },
        });
      });
    });

    if ('ReportingObserver' in window) {
      new ReportingObserver(
        (reports) => {
          reports.forEach(({ type, body }) => {
            reporter.report(type, {
              message: body.message ?? '',
              source: body.sourceFile ?? '',
              line: body.lineNumber ?? 0,
              column: body.columnNumber ?? 0,
            });
          });
        },
        { types: ['deprecation', 'intervention'], buffered: true },
      ).observe();
    }
  };
})(Drupal);
