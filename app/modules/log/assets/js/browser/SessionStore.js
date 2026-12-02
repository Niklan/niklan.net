((Drupal) => {
  const { storageKey } = Drupal.appLog.config;

  /**
   * Keeps values in sessionStorage, so they survive the pages of a tab.
   *
   * sessionStorage may be blocked or full, then values live in memory and are
   * lost with the page.
   */
  (Drupal.appLog ??= {}).SessionStore = class SessionStore {
    #memory = {};

    get(key, fallback) {
      try {
        const raw = window.sessionStorage.getItem(`${storageKey}.${key}`);

        if (raw !== null) {
          return JSON.parse(raw);
        }
      } catch {
        // Blocked (private mode, cookies off) or full: memory only.
      }

      return this.#memory[key] ?? fallback;
    }

    set(key, value) {
      this.#memory[key] = value;

      try {
        window.sessionStorage.setItem(
          `${storageKey}.${key}`,
          JSON.stringify(value),
        );
      } catch {
        // Kept in memory only, see get().
      }
    }
  };
})(Drupal);
