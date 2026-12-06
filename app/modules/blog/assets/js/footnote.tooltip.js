// cspell:ignore UIDOM
((Drupal, once, { computePosition, offset, shift, flip, inline }) => {

  // A short delay filters out references the pointer only passes over.
  const SHOW_DELAY = 220;
  // Grace period that lets the pointer leave a reference and cross the 16px gap
  // to the tooltip, which is interactive: it can be hovered, selected and
  // clicked. Moving to another reference still hides the old tooltip at once,
  // so sweeping across several of them never stacks tooltips.
  const HIDE_DELAY = 280;
  // Keep in sync with the opacity transition of .tooltip.
  const HIDE_DURATION = 240;

  // A single tooltip element is reused for every reference: the new content
  // replaces the old one instead of creating a second layer.
  let tooltip = null;
  let showTimer = null;
  let hideTimer = null;
  let removeTimer = null;
  let activeLink = null;

  const clearShowTimer = () => {
    clearTimeout(showTimer);
    showTimer = null;
  };

  const clearHideTimer = () => {
    clearTimeout(hideTimer);
    hideTimer = null;
  };

  const clearRemoveTimer = () => {
    clearTimeout(removeTimer);
    removeTimer = null;
  };

  // Hides the tooltip at once and forgets the reference it belongs to. The
  // element stays in the DOM for HIDE_DURATION so the fade-out can finish and
  // ensureTooltip() can reuse it instead of creating a second layer.
  const hide = () => {
    activeLink = null;
    clearShowTimer();
    clearHideTimer();
    if (!tooltip) return;

    tooltip.classList.remove('is-visible');
    clearRemoveTimer();
    removeTimer = setTimeout(() => {
      tooltip?.remove();
      tooltip = null;
      removeTimer = null;
    }, HIDE_DURATION);
  };

  // Delayed hide gives the pointer time to reach the tooltip; entering it
  // cancels the timer. A pending show is dropped, otherwise the tooltip would
  // flash up right before the pointer is gone for good.
  const scheduleHide = () => {
    clearShowTimer();
    clearHideTimer();
    hideTimer = setTimeout(() => {
      hideTimer = null;
      hide();
    }, HIDE_DELAY);
  };

  const getFootnote = (link, context) => {
    const href = link.getAttribute('href') || '';
    if (!href.startsWith('#')) return null;

    const id = `#${CSS.escape(href.substring(1))}`;
    return document.querySelector(id) || context.querySelector(id);
  };

  const ensureTooltip = () => {
    clearHideTimer();
    clearRemoveTimer();
    if (tooltip) return tooltip;

    const wrapper = document.createElement('div');
    wrapper.innerHTML = Drupal.theme.niklanFootnoteTooltipWrapper();
    tooltip = wrapper.firstElementChild;

    // The pointer may travel from the reference into the tooltip, and the
    // content inside can be focused and clicked: a pending hide is cancelled
    // until the pointer or focus leaves the tooltip.
    tooltip.addEventListener('mouseenter', clearHideTimer);
    tooltip.addEventListener('mouseleave', scheduleHide);
    tooltip.addEventListener('focusin', clearHideTimer);
    tooltip.addEventListener('focusout', (event) => {
      const next = event.relatedTarget;
      if (next && !tooltip.contains(next) && next !== activeLink) hide();
    });

    document.body.appendChild(tooltip);

    return tooltip;
  };

  const updateContent = (footnote) => {
    tooltip.querySelector('.tooltip__content').innerHTML = footnote.innerHTML;
  };

  const updatePosition = async (link) => {
    const { x, y, placement } = await computePosition(link, tooltip, {
      strategy: 'absolute',
      placement: 'top',
      middleware: [inline(), flip({ padding: 16 }), offset(16), shift({ padding: 16 })],
    });

    Object.assign(tooltip.style, {
      left: `${x}px`,
      top: `${y}px`,
    });

    // The scale animation grows from the reference, hence the origin has to
    // follow the reference position and the side the tooltip ends up on.
    const anchor = link.getBoundingClientRect();
    const anchorX = anchor.left + anchor.width / 2 + window.scrollX;
    const originX = Math.min(Math.max(anchorX - x, 12), tooltip.offsetWidth - 12);
    tooltip.style.setProperty('--tooltip-origin-x', `${originX}px`);
    tooltip.style.setProperty(
      '--tooltip-origin-y',
      placement.startsWith('bottom') ? 'calc(0% - 16px)' : 'calc(100% + 16px)',
    );
  };

  const show = async (link, context) => {
    const footnote = getFootnote(link, context);
    if (!footnote) return;

    ensureTooltip();
    updateContent(footnote);

    try {
      await updatePosition(link);
    }
    catch (error) {
      console.error('Tooltip positioning failed:', error);
      return;
    }

    // The pointer may have left while the position was computed.
    if (activeLink !== link) return;

    tooltip.classList.add('is-visible');
  };

  const scheduleShow = (link, context) => {
    clearShowTimer();
    showTimer = setTimeout(() => {
      showTimer = null;
      show(link, context);
    }, SHOW_DELAY);
  };

  const setupTooltipBehavior = (link, context) => {
    const onMouseEnter = () => {
      clearHideTimer();

      // The tooltip already belongs to this reference (the pointer came back
      // from the tooltip itself), so it can just stay on screen.
      if (activeLink === link && tooltip?.classList.contains('is-visible')) return;

      // Moving to another reference resets the previous tooltip at once: its
      // content and position would be stale until the new one is ready.
      if (activeLink && activeLink !== link) hide();

      activeLink = link;
      scheduleShow(link, context);
    };

    const onMouseLeave = () => {
      if (activeLink === link) scheduleHide();
    };

    // Keyboard focus opens the tooltip without the hover delay.
    const onFocus = () => {
      activeLink = link;
      show(link, context);
    };

    const onBlur = (event) => {
      if (activeLink !== link) return;
      // Tabbing into the tooltip content must not close it.
      if (tooltip && event.relatedTarget && tooltip.contains(event.relatedTarget)) return;
      hide();
    };

    link.addEventListener('mouseenter', onMouseEnter);
    link.addEventListener('mouseleave', onMouseLeave);
    link.addEventListener('focus', onFocus);
    link.addEventListener('blur', onBlur);
  };

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && activeLink) hide();
  });

  Drupal.theme.niklanFootnoteTooltipWrapper = () => `
    <div class="tooltip tooltip--type--footnote">
      <div class="prose tooltip__content"></div>
    </div>
  `;

  Drupal.behaviors.niklanFootnoteTooltip = {
    attach: (context) => {
      const callback = () => once('niklan-footnote-tooltip', '.footnote-ref', context)
        .forEach(link => setupTooltipBehavior(link, context));

      // eslint-disable-next-line no-unused-expressions
      window.requestIdleCallback ? requestIdleCallback(callback) : callback();
    }
  };

})(Drupal, once, FloatingUIDOM);
