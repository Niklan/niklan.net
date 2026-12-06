((Drupal, once) => {
  const observers = new WeakMap();
  const prefersReducedMotion = window.matchMedia(
    '(prefers-reduced-motion: reduce)'
  );
  const DEFAULT_CONFIG = {
    collapsedClass: 'is-collapsed',
    baseHeight: 400,
    buttonMargin: 60,
    observerRootMargin: '200px 0px'
  };

  // Markdown info strings carry file names ("dummy.module") as often as human
  // labels ("Drupal 8"), so only the former can name the downloaded file.
  const FILENAME_PATTERN = /^\S+\.[A-Za-z0-9]{1,10}$/;
  const DEFAULT_EXTENSION = 'txt';
  const EXTENSIONS = {
    bash: 'sh',
    console: 'sh',
    sh: 'sh',
    shell: 'sh',
    css: 'css',
    html: 'html',
    javascript: 'js',
    js: 'js',
    json: 'json',
    markdown: 'md',
    md: 'md',
    php: 'php',
    py: 'py',
    python: 'py',
    sql: 'sql',
    ts: 'ts',
    twig: 'twig',
    typescript: 'ts',
    xml: 'xml',
    yaml: 'yml',
    yml: 'yml'
  };

  const getConfig = (block) => ({
    collapsedClass: block.dataset.collapsedClass || DEFAULT_CONFIG.collapsedClass,
    collapsedHeight: parseInt(
      block.dataset.collapsedHeight || DEFAULT_CONFIG.baseHeight,
      10
    ),
    buttonMargin: parseInt(
      block.dataset.buttonMargin || DEFAULT_CONFIG.buttonMargin,
      10
    )
  });

  const getElements = (block) => ({
    code: block.querySelector('[data-code]'),
    toggle: block.querySelector('[data-code-toggle]'),
    fade: block.querySelector('.code-block__fade')
  });

  const countHiddenLines = (block, elements) => {
    const { collapsedHeight } = getConfig(block);
    const lineHeight = parseFloat(getComputedStyle(elements.code).lineHeight);

    return Math.max(
      Math.ceil((elements.code.scrollHeight - collapsedHeight) / lineHeight),
      1
    );
  };

  // The button is icon-only, so the accessible name carries what the label
  // used to say: how much is hidden, then what the click does.
  const setExpanded = (block, elements, expanded) => {
    const { collapsedClass } = getConfig(block);

    block.classList.toggle(collapsedClass, !expanded);
    // The toggle ships hidden because only tall blocks ever need it.
    elements.toggle.hidden = false;
    elements.toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');

    if (expanded) {
      elements.toggle.setAttribute(
        'aria-label',
        Drupal.t('Collapse code block')
      );
      return;
    }

    const label = Drupal.formatPlural(
      elements.hiddenLines,
      '@count more line',
      '@count more lines'
    );

    elements.toggle.setAttribute(
      'aria-label',
      `${label}. ${Drupal.t('Expand code block')}`
    );
  };

  const getDownloadName = (block) => {
    const button = block.querySelector('[data-code-download]');
    const heading = (button?.dataset.filename || '').trim();

    if (heading && FILENAME_PATTERN.test(heading)) {
      return heading.split('/').pop();
    }

    const language = block.querySelector('[data-code]')?.closest('pre')?.dataset
      .language;
    const extension = EXTENSIONS[(language || '').toLowerCase()];

    return `snippet.${extension || DEFAULT_EXTENSION}`;
  };

  // The snippet only exists as markup, so it is rebuilt into a file on click
  // instead of being fetched from a URL.
  const downloadCode = (block) => {
    const code = block.querySelector('[data-code]');

    if (!code) {
      return;
    }

    const url = URL.createObjectURL(
      new Blob([code.textContent], { type: 'text/plain;charset=utf-8' })
    );
    const link = document.createElement('a');

    link.href = url;
    link.download = getDownloadName(block);
    link.hidden = true;
    document.body.append(link);
    link.click();
    link.remove();
    // The click reads the URL synchronously; revoking it later is safer in
    // Safari, which may still be resolving the download.
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  };

  const handleIntersection = (block, entries) => {
    entries
      .filter((entry) => entry.isIntersecting)
      .forEach(() => {
        const observer = observers.get(block);
        observer?.unobserve(block);

        const elements = getElements(block);
        if (!elements.code || !elements.toggle) {
          return;
        }

        const { collapsedClass, collapsedHeight, buttonMargin } =
          getConfig(block);
        const contentHeight = elements.code.scrollHeight;

        // Short blocks have no fade, so they get neither the collapse control
        // nor the toggle: only the header with copy and download stays.
        if (contentHeight - buttonMargin <= collapsedHeight) {
          block.classList.remove(collapsedClass);
          elements.toggle.hidden = true;
          return;
        }

        elements.hiddenLines = countHiddenLines(block, elements);
        setExpanded(block, elements, false);

        elements.toggle.addEventListener('click', () => {
          const expanded = block.classList.contains(collapsedClass);

          setExpanded(block, elements, expanded);

          // Collapsing a block whose header is out of view would otherwise
          // leave the user looking at a part of the page that just moved up.
          // This must stay out of setExpanded(): it also runs when the block
          // is initialized lazily, and scrolling there hijacked any scroll
          // that was passing the block, such as an anchor navigation.
          if (!expanded && block.getBoundingClientRect().top < 0) {
            block.scrollIntoView({
              behavior: prefersReducedMotion.matches ? 'auto' : 'smooth',
              block: 'start'
            });
          }
        });

        // The fade opens the code as well: the header control is not the only
        // way in, and the hint stays free of extra text.
        elements.fade?.addEventListener('click', () => {
          setExpanded(block, elements, true);
        });
      });
  };

  const initCodeBlock = (block) => {
    const download = block.querySelector('[data-code-download]');

    download?.addEventListener('click', () => downloadCode(block));

    const observer = new IntersectionObserver(
      (entries) => handleIntersection(block, entries),
      { rootMargin: DEFAULT_CONFIG.observerRootMargin }
    );

    observers.set(block, observer);
    observer.observe(block);
  };

  Drupal.behaviors.codeBlock = {
    attach(context) {
      once('code-block', '[data-selector="code-block"]', context).forEach(
        initCodeBlock
      );
    },
    detach(context) {
      once.remove('code-block', '[data-selector="code-block"]', context)
        .forEach((block) => {
          observers.get(block)?.disconnect();
          observers.delete(block);
        });
    }
  };
})(Drupal, once);
