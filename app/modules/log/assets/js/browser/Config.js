((Drupal, drupalSettings) => {
  const settings = drupalSettings.appLog;

  // The hook attaches the library and its settings together; without them
  // nothing below can work.
  if (!settings) {
    return;
  }

  (Drupal.appLog ??= {}).config = Object.freeze({
    endpoint: settings.endpoint,
    pageVersion: settings.version ?? '',
    requestIdHeader: 'X-Request-Id',
    storageKey: 'appLog',
    // The budget is per tab session, not per page: a repeated error is one
    // problem, wherever it surfaces in the tab.
    limits: Object.freeze({
      reports: 20,
      consoleMessage: 1000,
      stack: 4000,
      breadcrumbs: 20,
      breadcrumbDetail: 300,
      breadcrumbBytes: 8000,
      backoffMs: 300000,
    }),
    // A metric worse than this is worth a report.
    thresholds: Object.freeze({
      LCP: 4000,
      CLS: 0.25,
      INP: 500,
      longtask: 200,
    }),
  });
})(Drupal, drupalSettings);
