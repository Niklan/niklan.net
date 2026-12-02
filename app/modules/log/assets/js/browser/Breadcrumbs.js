((Drupal) => {
  const { limits } = Drupal.appLog.config;
  const { redact } = Drupal.appLog.text;

  /**
   * The last actions on the page, as the story preceding an error.
   *
   * Only names and data attributes are recorded, never what the user typed.
   */
  (Drupal.appLog ??= {}).Breadcrumbs = class Breadcrumbs {
    #items = [];

    #startedAt = Date.now();

    /**
     * @param {string} type What kind of action it was: click, request, navigation, console.
     * @param {string} detail The action itself.
     */
    add(type, detail) {
      this.#items.push({
        type,
        detail: redact(detail).slice(0, limits.breadcrumbDetail),
        at: Date.now() - this.#startedAt,
      });

      if (this.#items.length > limits.breadcrumbs) {
        this.#items.shift();
      }
    }

    /**
     * @return {object[]} The breadcrumbs that fit the size limit, oldest first.
     */
    snapshot() {
      const items = [...this.#items];

      while (
        items.length > 0 &&
        JSON.stringify(items).length > limits.breadcrumbBytes
      ) {
        items.shift();
      }

      return items;
    }
  };
})(Drupal);
