((Drupal) => {
  const { redact } = Drupal.appLog.text;

  const readRequestId = () => {
    const navigation = performance.getEntriesByType?.('navigation')[0];

    return (
      navigation?.serverTiming?.find(({ name }) => name === 'request-id')
        ?.description ?? ''
    );
  };

  /**
   * What the browser tells about itself and the page at the moment.
   */
  (Drupal.appLog ??= {}).PageContext = class PageContext {
    /**
     * The id of the last response received without reloading the page.
     *
     * @type {string}
     */
    previousRequestId = '';

    /**
     * The id of the request that served this page.
     *
     * Reports are sent under it, so the page response and the errors of the
     * page share one request id in the logs. Empty when the browser does not
     * tell it.
     *
     * @type {string}
     */
    requestId = readRequestId();

    #store;

    /**
     * @param {Drupal.appLog.SessionStore} store The storage of the tab session.
     */
    constructor(store) {
      this.#store = store;
    }

    /**
     * @return {string} A random id of the tab session, not tied to the user.
     */
    sessionId() {
      let id = this.#store.get('sid', '');

      if (id === '') {
        // randomUUID() exists in secure contexts only.
        id =
          window.crypto?.randomUUID?.() ??
          Math.random().toString(36).slice(2) + Date.now().toString(36);
        this.#store.set('sid', id);
      }

      return id;
    }

    /**
     * Remembers the id of a response that changed the page in place.
     *
     * @param {string} id The request id.
     */
    rememberRequestId(id) {
      this.previousRequestId = id;
    }

    /**
     * @return {object} The client context of a report.
     */
    snapshot() {
      return {
        viewport: `${window.innerWidth}x${window.innerHeight}`,
        dpr: window.devicePixelRatio ?? 1,
        language: navigator.language ?? '',
        // Network Information API: Chromium only.
        connection: navigator.connection?.effectiveType ?? '',
        saveData: navigator.connection?.saveData ?? false,
        colorScheme: window.matchMedia?.('(prefers-color-scheme: dark)')
          ?.matches
          ? 'dark'
          : 'light',
        visibility: document.visibilityState,
        online: navigator.onLine,
        uptimeMs: Math.round(performance.now()),
        loaded: document.readyState === 'complete',
        // Set by automation (Selenium, Playwright): this is not a visitor.
        webdriver: navigator.webdriver === true,
        referrer: redact(document.referrer),
        query: redact(window.location.search),
        sessionId: this.sessionId(),
        previousRequestId: this.previousRequestId,
      };
    }
  };
})(Drupal);
