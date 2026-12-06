// cspell:ignore footnotes
((Drupal, once) => {

  // All lists are collapsed by default. Long ones get two columns when
  // expanded; short ones stay in a single column.
  const MULTI_COLUMN_THRESHOLD = 12;

  // The footnote a reference jumps to stays highlighted for this long: the CSS
  // fades it out afterwards, so the user has time to spot it in the list.
  const HIGHLIGHT_DURATION = 5000;
  const HIGHLIGHT_CLASS = 'footnotes__item--highlighted';

  let highlighted = null;
  let highlightTimer = null;

  const highlightFootnote = (target) => {
    clearTimeout(highlightTimer);

    if (highlighted && highlighted !== target) {
      highlighted.classList.remove(HIGHLIGHT_CLASS);
    }

    highlighted = target;
    target.classList.add(HIGHLIGHT_CLASS);
    highlightTimer = setTimeout(() => {
      highlightTimer = null;
      target.classList.remove(HIGHLIGHT_CLASS);
      highlighted = null;
    }, HIGHLIGHT_DURATION);
  };

  // A reference is an element of its own (#fn-ref-…), and its id starts with
  // #fn- as well, so only targets inside the footnote list may be highlighted:
  // clicking a reference must not paint the reference itself.
  const getFootnoteTarget = (id) => {
    const target = document.getElementById(id);
    return target?.closest('.footnotes') ? target : null;
  };

  const openFootnoteTarget = () => {
    const { hash } = window.location;
    if (!hash.startsWith('#fn-')) return;

    let id;
    try {
      id = decodeURIComponent(hash.slice(1));
    }
    catch (error) {
      return;
    }

    const target = getFootnoteTarget(id);
    const details = target?.closest('details.footnotes--collapsible');
    const wasCollapsed = Boolean(details && !details.open);
    if (details) details.open = true;

    if (target) {
      // A closed <details> hides the footnote list, so the browser cannot
      // scroll to a footnote inside it and a permalink lands at the top of
      // the document. Opening the list is what makes the footnote reachable,
      // so the scroll has to be repeated. Clicking a reference opens the list
      // before the browser scrolls, and wasCollapsed is false there.
      if (wasCollapsed) {
        target.scrollIntoView({ block: 'start', behavior: 'instant' });
      }
      highlightFootnote(target);
    }
  };

  const enhanceFootnotes = (footnotes) => {
    if (footnotes.classList.contains('footnotes--collapsible')) return;

    const list = footnotes.querySelector(':scope > ol');
    if (!list) return;

    const count = list.children.length;

    const details = document.createElement('details');
    Array.from(footnotes.attributes).forEach(({ name, value }) => {
      if (name !== 'class') details.setAttribute(name, value);
    });
    details.classList.add(...footnotes.classList, 'footnotes--collapsible');
    if (count > MULTI_COLUMN_THRESHOLD) {
      details.classList.add('footnotes--multi-column');
    }

    const summary = document.createElement('summary');
    summary.className = 'footnotes__summary';

    const label = document.createElement('span');
    label.className = 'footnotes__label';
    label.textContent = Drupal.t('Footnotes and sources');

    const counter = document.createElement('span');
    counter.className = 'footnotes__count';
    counter.textContent = String(count);

    const chevron = document.createElement('span');
    chevron.className = 'footnotes__chevron';
    chevron.setAttribute('aria-hidden', 'true');

    summary.append(label, counter, chevron);
    details.append(summary);

    while (footnotes.firstChild) {
      details.append(footnotes.firstChild);
    }
    footnotes.replaceWith(details);
  };

  Drupal.behaviors.niklanFootnoteList = {
    attach: (context) => {
      once('niklan-footnote-list', '.footnotes', context)
        .forEach(enhanceFootnotes);
      openFootnoteTarget();
    }
  };

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const link = event.target.closest('a[href^="#fn-"]');
    if (!link) return;

    const id = decodeURIComponent(link.getAttribute('href').slice(1));
    const target = getFootnoteTarget(id);
    const details = target?.closest('details.footnotes--collapsible');
    if (details) details.open = true;
    // Repeated clicks on the same reference do not change the hash, so the
    // highlight is started here as well instead of relying on hashchange only.
    if (target) highlightFootnote(target);
  });

  window.addEventListener('hashchange', openFootnoteTarget);

})(Drupal, once);
