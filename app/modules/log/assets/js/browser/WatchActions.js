((Drupal) => {
  const { endpoint, requestIdHeader } = Drupal.appLog.config;

  /** What a user clicks: the click itself usually lands on an inner span or svg. */
  const INTERACTIVE =
    'button, a, input, select, textarea, summary, label, [role="button"]';
  const FORM_FIELDS = ['INPUT', 'TEXTAREA', 'SELECT'];
  const MAX_XPATH_DEPTH = 6;

  const hasDataAncestor = (start) => {
    for (let node = start; node && node !== document.body; node = node.parentElement) {
      if (Object.keys(node.dataset ?? {}).length > 0) {
        return true;
      }
    }

    return false;
  };

  const quote = (value) =>
    `"${String(value).replaceAll('"', '').slice(0, 50)}"`;

  /**
   * Gets the XPath predicates that identify an element without relying on its
   * position: id, the first data attribute, aria-label and name.
   *
   * dataset camelCases the attribute name, the path shows the attribute. The
   * value of a data attribute of a form field is what the user typed, so it is
   * never recorded; text, value and placeholder are left out too.
   *
   * @param {HTMLElement} element The element.
   *
   * @return {{predicates: string, anchor: boolean}} The predicates and
   *   whether they are enough to start the path from here.
   */
  const identify = (element) => {
    const predicates = [];
    const [key] = Object.keys(element.dataset ?? {});

    if (element.id) {
      predicates.push(`@id=${quote(element.id)}`);
    }

    if (key !== undefined && !FORM_FIELDS.includes(element.tagName)) {
      const name = key.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`);

      predicates.push(`@data-${name}=${quote(element.dataset[key])}`);
    }

    const anchor = predicates.length > 0;

    ['aria-label', 'name'].forEach((name) => {
      if (element.hasAttribute(name)) {
        predicates.push(`@${name}=${quote(element.getAttribute(name))}`);
      }
    });

    return {
      predicates: predicates.map((item) => `[${item}]`).join(''),
      anchor,
    };
  };

  /**
   * Builds the XPath of an element, to find it on the page with the browser
   * search ($x() or Ctrl+F in the Elements panel).
   *
   * The path starts at the nearest element with an id or a data attribute:
   * `//div[@data-sku="DEMO-5"]/button[@aria-label="Add one"]`. Without one, it
   * goes up a few levels and uses positions among siblings.
   *
   * @param {HTMLElement} element The element.
   *
   * @return {string} The XPath.
   */
  const xpath = (element) => {
    const steps = [];

    for (
      let node = element;
      node && steps.length < MAX_XPATH_DEPTH;
      node = node.parentElement
    ) {
      const tag = node.tagName.toLowerCase();
      const { predicates, anchor } = identify(node);
      const siblings = [...(node.parentElement?.children ?? [])].filter(
        (item) => item.tagName === node.tagName,
      );
      const position =
        predicates === '' && siblings.length > 1
          ? `[${siblings.indexOf(node) + 1}]`
          : '';

      steps.unshift(`${tag}${predicates}${position}`);

      if (anchor) {
        break;
      }
    }

    return `//${steps.join('/')}`;
  };

  /**
   * Describes the click as the XPath of what was clicked.
   *
   * @param {Element} target The event target.
   *
   * @return {string} The XPath, or an empty string for a click that tells
   *   nothing.
   */
  const describeClick = (target) => {
    const interactive = target.closest(INTERACTIVE);

    // A click on bare text or an empty area tells nothing.
    if (!interactive && !hasDataAncestor(target)) {
      return '';
    }

    return xpath(interactive ?? target);
  };

  /**
   * Records requests of the page (XHR and fetch), except the reports.
   *
   * The request id of the last response is the closest thing to "what the page
   * was doing" before a swap that never reloaded the page.
   *
   * @param {Drupal.appLog.Breadcrumbs} breadcrumbs The breadcrumbs.
   * @param {Drupal.appLog.PageContext} context The page context.
   */
  const watchRequests = (breadcrumbs, context) => {
    const own = new URL(endpoint, window.location.origin).href;

    const record = (method, url, status, requestId) => {
      try {
        const { href, pathname } = new URL(url, window.location.origin);

        if (href === own) {
          return;
        }

        breadcrumbs.add('request', `${method} ${pathname} ${status}`);

        if (requestId) {
          context.rememberRequestId(requestId);
        }
      } catch {
        // Not a URL: nothing to tell.
      }
    };

    const { open, send } = XMLHttpRequest.prototype;

    XMLHttpRequest.prototype.open = function patchedOpen(method, url, ...rest) {
      this.appLogRequest = { method, url };

      return open.call(this, method, url, ...rest);
    };

    XMLHttpRequest.prototype.send = function patchedSend(...args) {
      this.addEventListener('loadend', () => {
        const { method, url } = this.appLogRequest ?? {};

        if (url) {
          record(
            method,
            url,
            this.status,
            this.getResponseHeader?.(requestIdHeader),
          );
        }
      });

      return send.apply(this, args);
    };

    const { fetch: nativeFetch } = window;

    window.fetch = function patchedFetch(input, init) {
      const method = init?.method ?? input?.method ?? 'GET';
      const url = input?.url ?? input;

      return nativeFetch.call(this, input, init).then(
        (response) => {
          record(
            method,
            url,
            response.status,
            response.headers.get(requestIdHeader),
          );

          return response;
        },
        (error) => {
          record(method, url, 'failed', '');

          throw error;
        },
      );
    };
  };

  /**
   * Records clicks, requests and navigation as breadcrumbs.
   *
   * @param {Drupal.appLog.Breadcrumbs} breadcrumbs The breadcrumbs.
   * @param {Drupal.appLog.PageContext} context The page context.
   */
  (Drupal.appLog ??= {}).watchActions = (breadcrumbs, context) => {
    document.addEventListener(
      'click',
      ({ target }) => {
        const description =
          target instanceof Element ? describeClick(target) : '';

        if (description !== '') {
          breadcrumbs.add('click', description);
        }
      },
      true,
    );

    const navigated = () =>
      breadcrumbs.add('navigation', window.location.pathname);

    window.addEventListener('popstate', navigated);
    window.addEventListener('hashchange', navigated);

    watchRequests(breadcrumbs, context);
  };
})(Drupal);
