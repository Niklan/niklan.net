((Drupal, once) => {
  const COPY_TIMEOUT = 2000;
  const STATUS_CLASSES = {
    SUCCESS: 'hljs-copy--status--success',
    ERROR: 'hljs-copy--status--error'
  };

  const createButton = () => {
    const button = document.createElement('button');
    button.className = 'hljs-copy';
    button.type = 'button';
    button.textContent = Drupal.t('Copy');
    button.dataset.copied = 'false';

    return button;
  };

  // The code block header renders its own button with an icon and a label
  // span, while the legacy floating button is plain text.
  const getLabel = (button) =>
    button.querySelector('[data-copy-label]') ?? button;

  const setLabel = (button, text) => {
    getLabel(button).textContent = text;

    // The header button hides its label on narrow screens, so its accessible
    // name has to follow the visible text rather than the initial template.
    if (button.querySelector('[data-copy-label]')) {
      button.setAttribute('aria-label', text);
    }
  };

  const resetButtonState = (button) => {
    setLabel(button, Drupal.t('Copy'));
    button.classList.remove(STATUS_CLASSES.SUCCESS, STATUS_CLASSES.ERROR);
    button.dataset.copied = 'false';
  };

  // Status classes style the legacy icon-only floating button; the header
  // button shows its own icon and label instead.
  const isFloating = (button) => button.classList.contains('hljs-copy');

  const handleCopySuccess = (button) => {
    setLabel(button, Drupal.t('Copied!'));
    if (isFloating(button)) {
      button.classList.add(STATUS_CLASSES.SUCCESS);
    }
    button.dataset.copied = 'true';
  };

  const handleCopyError = (button, error) => {
    console.error('Clipboard copy failed:', error);
    if (isFloating(button)) {
      button.classList.add(STATUS_CLASSES.ERROR);
    }
    button.dataset.copied = 'false';
  };

  const setupButtonClickHandler = (button, originalCode) => {
    if (button.dataset.copyBound === 'true') {
      return;
    }
    button.dataset.copyBound = 'true';

    button.addEventListener('click', async () => {
      if (button.dataset.copied === 'true') return;

      try {
        await navigator.clipboard.writeText(originalCode);
        handleCopySuccess(button);
      } catch (error) {
        handleCopyError(button, error);
      } finally {
        setTimeout(() => resetButtonState(button), COPY_TIMEOUT);
      }
    });
  };

  const handleHighlightEvent = ({ detail }) => {
    const { element, originalCode } = detail;
    const headerButton = element
      .closest('.code-block')
      ?.querySelector('[data-code-copy]');

    if (headerButton) {
      setupButtonClickHandler(headerButton, originalCode);
      return;
    }

    const container = element.parentElement;

    if (!container.querySelector('.hljs-copy')) {
      const button = createButton();
      setupButtonClickHandler(button, originalCode);
      container.appendChild(button);
    }
  };

  // The code block header renders its button upfront, so it works even if
  // highlighting fails. The raw text is still in place when behaviors attach.
  Drupal.behaviors.codeBlockCopy = {
    attach(context) {
      once('code-block-copy', '[data-code-copy]', context).forEach((button) => {
        const code = button.closest('.code-block')?.querySelector('[data-code]');
        if (code) {
          setupButtonClickHandler(button, code.textContent);
        }
      });
    }
  };

  document.addEventListener('niklan-highlight:highlighted', handleHighlightEvent);
})(Drupal, once);
