((Drupal, once) => {
  const observers = new WeakMap();
  const DEFAULT_CONFIG = {
    collapsedClass: 'is-collapsed',
    baseHeight: 400,
    buttonMargin: 60,
    observerRootMargin: '200px 0px'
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
    label: block.querySelector('[data-toggle-label]'),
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

  // Expanding reveals the whole block: the fade is gone, so the control that
  // was tied to it goes away too. The code is never collapsed back.
  const expand = (block, elements) => {
    const { collapsedClass } = getConfig(block);

    block.classList.remove(collapsedClass);
    elements.toggle.hidden = true;
  };

  const prepareCollapsed = (block, elements) => {
    const { collapsedClass } = getConfig(block);
    const label = Drupal.formatPlural(
      elements.hiddenLines,
      '@count more line',
      '@count more lines'
    );

    block.classList.add(collapsedClass);
    elements.toggle.hidden = false;
    elements.toggle.setAttribute('aria-expanded', 'false');
    // The accessible name keeps the visible label, as voice control expects.
    elements.toggle.setAttribute(
      'aria-label',
      `${label}. ${Drupal.t('Expand code block')}`
    );
    elements.label.textContent = label;
  };

  const handleIntersection = (block, entries) => {
    entries
      .filter((entry) => entry.isIntersecting)
      .forEach(() => {
        const observer = observers.get(block);
        observer?.unobserve(block);

        const elements = getElements(block);
        if (!elements.code || !elements.toggle || !elements.label) {
          return;
        }

        const { collapsedClass, collapsedHeight, buttonMargin } =
          getConfig(block);
        const contentHeight = elements.code.scrollHeight;

        // Short blocks have no fade, so they get neither the counter nor the
        // expand control: only the header with copy stays.
        if (contentHeight - buttonMargin <= collapsedHeight) {
          block.classList.remove(collapsedClass);
          elements.toggle.hidden = true;
          return;
        }

        elements.hiddenLines = countHiddenLines(block, elements);
        prepareCollapsed(block, elements);

        elements.toggle.addEventListener('click', () => {
          expand(block, elements);
        });

        // The fade opens the code as well: the header control is not the only
        // way in, and the hint stays free of extra text.
        elements.fade?.addEventListener('click', () => {
          expand(block, elements);
        });
      });
  };

  const initCodeBlock = (block) => {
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
