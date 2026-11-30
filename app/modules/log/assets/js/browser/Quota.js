((Drupal) => {
  const { limits } = Drupal.appLog.config;

  /**
   * Decides whether a report may be sent.
   *
   * The state lives in the tab session, so a failure reported on one page is
   * not reported again on the next, and a pause keeps working across pages.
   */
  (Drupal.appLog ??= {}).Quota = class Quota {
    #store;

    /**
     * @param {Drupal.appLog.SessionStore} store Where the state lives.
     */
    constructor(store) {
      this.#store = store;
    }

    /**
     * @param {string} print The fingerprint of the report.
     *
     * @return {boolean} FALSE when the report must be dropped, not queued.
     */
    claim(print) {
      const { sent, pausedUntil, disabled } = this.#state();

      if (
        disabled ||
        sent.includes(print) ||
        sent.length >= limits.reports ||
        Date.now() < pausedUntil
      ) {
        return false;
      }

      this.#store.set('quota', { ...this.#state(), sent: [...sent, print] });

      return true;
    }

    /**
     * Remembers how the server answered.
     *
     * 404 means the endpoint is switched off, so the session stops sending.
     * 429 pauses the client, doubling the delay on repeated refusals, and an
     * acceptance resets both.
     *
     * @param {number} status The response status.
     * @param {number} retryAfterMs The Retry-After header in milliseconds.
     */
    answered(status, retryAfterMs) {
      if (status === 404) {
        this.#store.set('quota', { ...this.#state(), disabled: true });

        return;
      }

      if (status !== 429) {
        if (this.#state().failures > 0) {
          this.#store.set('quota', {
            ...this.#state(),
            failures: 0,
            pausedUntil: 0,
          });
        }

        return;
      }

      const failures = this.#state().failures + 1;
      const delay = Math.min(
        Math.max(retryAfterMs, 1000 * 2 ** failures),
        limits.backoffMs,
      );

      this.#store.set('quota', {
        ...this.#state(),
        failures,
        pausedUntil: Date.now() + delay,
      });
    }

    #state() {
      return {
        sent: [],
        failures: 0,
        pausedUntil: 0,
        disabled: false,
        ...this.#store.get('quota', {}),
      };
    }
  };
})(Drupal);
