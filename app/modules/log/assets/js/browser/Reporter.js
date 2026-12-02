((Drupal) => {
  const { endpoint, limits, pageVersion, requestIdHeader } = Drupal.appLog.config;
  const { redact, fingerprint } = Drupal.appLog.text;

  /**
   * Builds reports and delivers them to the server.
   */
  (Drupal.appLog ??= {}).Reporter = class Reporter {
    #quota;

    #context;

    #breadcrumbs;

    /**
     * @param {Drupal.appLog.Quota} quota Decides what may be sent.
     * @param {Drupal.appLog.PageContext} context The page and the browser.
     * @param {Drupal.appLog.Breadcrumbs} breadcrumbs The last actions.
     */
    constructor(quota, context, breadcrumbs) {
      this.#quota = quota;
      this.#context = context;
      this.#breadcrumbs = breadcrumbs;
    }

    /**
     * Reports a problem, unless it was reported already.
     *
     * @param {string} type The report type, see BrowserReportType on the server.
     * @param {object} [data] The details: message, source, line, column,
     *   stack and `context` with what is specific to this report.
     */
    report(type, data = {}) {
      const report = { type, context: {}, ...data };
      const print = fingerprint(report);

      if (!this.#quota.claim(print)) {
        return;
      }

      const headers = { 'Content-Type': 'application/json' };

      if (this.#context.requestId !== '') {
        headers[requestIdHeader] = this.#context.requestId;
      }

      try {
        fetch(endpoint, {
          method: 'POST',
          body: JSON.stringify({
            ...report,
            message: redact(report.message),
            source: redact(report.source),
            stack: redact(report.stack).slice(0, limits.stack),
            page: redact(window.location.origin + window.location.pathname),
            pageVersion,
            context: {
              ...this.#context.snapshot(),
              ...report.context,
              fingerprint: print,
              breadcrumbs: this.#breadcrumbs.snapshot(),
            },
          }),
          headers,
          keepalive: true,
        })
          .then((response) =>
            this.#quota.answered(
              response.status,
              (Number(response.headers.get('Retry-After')) || 0) * 1000,
            ),
          )
          .catch(() => {});
      } catch {
        // fetch() throws right away, e.g. over the keepalive size limit.
      }
    }
  };
})(Drupal);
