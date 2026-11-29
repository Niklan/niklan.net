(() => {

  AlpineOnce(() => {
    window.Alpine.data('AiDialog', () => ({
      loading: false,
      menuOpen: false,
      copied: false,
      copyLabel: Drupal.t('Copy Markdown'),
      promptCopied: false,
      promptLabel: Drupal.t('Copy prompt'),
      linkCopied: false,
      linkLabel: Drupal.t('Copy link'),

      resetCopyState() {
        this.copied = false;
        this.copyLabel = Drupal.t('Copy Markdown');
      },

      async writeToClipboard(text) {
        try {
          await navigator.clipboard.writeText(text);
          return true;
        }
        catch (error) {
          return false;
        }
      },

      async copyPrompt() {
        const prompt = this.$root.dataset.aiPrompt;
        if (!prompt || !(await this.writeToClipboard(prompt))) {
          return;
        }

        this.promptCopied = true;
        this.promptLabel = Drupal.t('Copied!');
        setTimeout(() => {
          this.promptCopied = false;
          this.promptLabel = Drupal.t('Copy prompt');
        }, 3000);
      },

      async copyLink() {
        const link = this.$root.dataset.aiLink;
        if (!link || !(await this.writeToClipboard(link))) {
          return;
        }

        this.linkCopied = true;
        this.linkLabel = Drupal.t('Copied!');
        setTimeout(() => {
          this.linkCopied = false;
          this.linkLabel = Drupal.t('Copy link');
        }, 3000);
      },

      async copyMarkdown() {
        if (this.loading) {
          return;
        }

        const url = new URL(window.location.href);
        url.searchParams.set('_format', 'llms');
        this.loading = true;

        try {
          const response = await fetch(url);
          const text = await response.text();
          await navigator.clipboard.writeText(text);
          this.copied = true;
          this.copyLabel = Drupal.t('Copied!');
          setTimeout(() => this.resetCopyState(), 5000);
        }
        catch (error) {
          // Silently handle errors.
        }
        finally {
          this.loading = false;
        }
      },
    }));
  });

})();
