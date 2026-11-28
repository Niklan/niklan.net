// cspell:ignore footnotes
((Drupal, once) => {

  // All lists are collapsed by default. Long ones get two columns when
  // expanded; short ones stay in a single column.
  const MULTI_COLUMN_THRESHOLD = 12;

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

    const target = document.getElementById(id);
    const details = target?.closest('details.footnotes--collapsible');
    if (details) details.open = true;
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
    const target = document.getElementById(id);
    const details = target?.closest('details.footnotes--collapsible');
    if (details) details.open = true;
  });

  window.addEventListener('hashchange', openFootnoteTarget);

})(Drupal, once);
