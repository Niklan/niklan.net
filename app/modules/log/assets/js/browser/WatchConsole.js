((Drupal) => {
  const { limits } = Drupal.appLog.config;
  const { describe } = Drupal.appLog.text;

  /**
   * Reports console warnings and errors.
   *
   * @param {Drupal.appLog.Reporter} reporter The reporter.
   * @param {Drupal.appLog.Breadcrumbs} breadcrumbs Warnings are part of the
   *   story preceding an error too.
   */
  (Drupal.appLog ??= {}).watchConsole = (reporter, breadcrumbs) => {
    /* eslint-disable no-console */
    ['warn', 'error'].forEach((method) => {
      const original = console[method];

      try {
        // The console is wrapped on purpose: what it prints is the report.
        console[method] = (...args) => {
          original.apply(console, args);

          const message = args
            .map(describe)
            .join(' ')
            .slice(0, limits.consoleMessage);

          if (method === 'warn') {
            breadcrumbs.add('console', message);
          }

          reporter.report('console', {
            message,
            stack: new Error().stack ?? '',
          });
        };
      } catch {
        // Another script made the method read-only: leave it unwatched.
      }
    });
    /* eslint-enable no-console */
  };
})(Drupal);
