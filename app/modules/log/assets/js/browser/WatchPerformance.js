((Drupal) => {
  const { thresholds } = Drupal.appLog.config;

  /**
   * Reports slow pages.
   *
   * LCP, CLS and INP are final only once the page is left, long tasks are
   * reported as they happen. Each metric once per page, and only when bad.
   *
   * @param {Drupal.appLog.Reporter} reporter The reporter.
   */
  (Drupal.appLog ??= {}).watchPerformance = (reporter) => {
    if (!('PerformanceObserver' in window)) {
      return;
    }

    const reported = new Set();
    const metrics = { LCP: 0, CLS: 0, INP: 0 };

    const check = (metric, value) => {
      if (reported.has(metric) || value <= thresholds[metric]) {
        return;
      }

      reported.add(metric);
      // No message: the browser produced none here, and "Slow LCP" would be a
      // generated label duplicating the metric field.
      reporter.report('performance', {
        context: { metric: metric.toLowerCase(), metricValue: Math.round(value * 100) / 100 },
      });
    };

    const observe = (type, onEntry, options = {}) => {
      try {
        new PerformanceObserver((list) =>
          list.getEntries().forEach(onEntry),
        ).observe({
          type,
          buffered: true,
          ...options,
        });
      } catch {
        // The browser does not support this entry type.
      }
    };

    observe('largest-contentful-paint', ({ startTime }) => {
      metrics.LCP = startTime;
    });
    observe('layout-shift', ({ hadRecentInput, value }) => {
      if (!hadRecentInput) {
        metrics.CLS += value;
      }
    });
    observe(
      'event',
      ({ duration }) => {
        metrics.INP = Math.max(metrics.INP, duration);
      },
      { durationThreshold: 40 },
    );
    observe('longtask', ({ duration }) => check('longtask', duration));

    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') {
        Object.entries(metrics).forEach(([metric, value]) => {
          check(metric, value);
        });
      }
    });
  };
})(Drupal);
