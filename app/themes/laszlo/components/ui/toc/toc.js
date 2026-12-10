((document, window) => {

  /**
   * Distance from the viewport top where a heading becomes the current one.
   */
  const ACTIVE_OFFSET = 140;

  /**
   * Delay before the desktop heading list closes, so the pointer can cross the
   * gap between the rail and the panel.
   */
  const RAIL_CLOSE_DELAY = 250;

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  const uniqueTargets = links => [...new Set(links.map(link => link.dataset.tocTarget))];

  const findLabel = (links, active) => {
    const link = links.find(item => item.dataset.tocTarget === active);
    return link ? link.dataset.tocLabel : '';
  };

  AlpineOnce(() => {
    window.Alpine.data('TableOfContents', () => ({
      isOpen: false,

      isPanelScrollable: false,

      panelAtTop: true,

      panelAtBottom: false,

      isRailOpen: false,

      railPanelScrollable: false,

      railAtTop: true,

      railAtBottom: false,

      active: null,

      isStuck: false,

      stickyTop: 0,

      links: [],

      isScrollTicking: false,

      railCloseTimer: null,

      get targets() {
        return uniqueTargets(this.links);
      },

      get activeLabel() {
        return findLabel(this.links, this.active);
      },

      init() {
        this.links = [...this.$el.querySelectorAll('[data-toc-target]')];
        this.updateStickyTop();
        this.updateActive();
        this.$nextTick(() => this.updateRailPanelScrollable());

        this.handleScroll = this.handleScroll.bind(this);
        this.handleResize = this.handleResize.bind(this);

        window.addEventListener('scroll', this.handleScroll, { passive: true });
        window.addEventListener('resize', this.handleResize, { passive: true });
      },

      destroy() {
        this.clearRailCloseTimer();
        window.removeEventListener('scroll', this.handleScroll);
        window.removeEventListener('resize', this.handleResize);
      },

      handleScroll() {
        if (this.isScrollTicking) {
          return;
        }

        this.isScrollTicking = true;
        window.requestAnimationFrame(() => {
          this.isScrollTicking = false;
          this.updateActive();
        });
      },

      handleResize() {
        this.updateStickyTop();
        this.handleScroll();
        this.updateRailPanelScrollable();

        if (window.innerWidth >= 1200) {
          this.close();
        }
        else if (this.isOpen) {
          this.updateMobilePanelScrollable();
        }
      },

      toggle() {
        this.isOpen = !this.isOpen;

        if (this.isOpen) {
          this.$nextTick(() => this.updateMobilePanelScrollable());
        }
        else {
          this.isPanelScrollable = false;
        }
      },

      close() {
        this.isOpen = false;
        this.isPanelScrollable = false;
      },

      openRail() {
        this.clearRailCloseTimer();

        if (this.isRailOpen) {
          return;
        }

        this.isRailOpen = true;
        this.$nextTick(() => this.updateRailPanelScrollable());
      },

      keepRailOpen() {
        this.clearRailCloseTimer();

        if (!this.isRailOpen) {
          this.openRail();
        }
      },

      scheduleRailClose() {
        this.clearRailCloseTimer();
        this.railCloseTimer = window.setTimeout(() => {
          this.isRailOpen = false;
          this.railCloseTimer = null;
        }, RAIL_CLOSE_DELAY);
      },

      clearRailCloseTimer() {
        if (this.railCloseTimer) {
          window.clearTimeout(this.railCloseTimer);
          this.railCloseTimer = null;
        }
      },

      updateStuck() {
        this.isStuck =
          window.innerWidth < 1200 &&
          this.$el.getBoundingClientRect().top - this.stickyTop <= 0.5;
      },

      updateStickyTop() {
        this.stickyTop = parseFloat(window.getComputedStyle(this.$el).top) || 0;
      },

      updateRailPanelScrollable() {
        const scroller = this.$refs.railPanelScroll;
        this.railPanelScrollable = Boolean(
          scroller && scroller.scrollHeight > scroller.clientHeight + 1
        );
        this.updateRailScrollState();
      },

      updateRailScrollState() {
        const scroller = this.$refs.railPanelScroll;
        if (!scroller) {
          return;
        }

        this.railAtTop = scroller.scrollTop <= 1;
        this.railAtBottom =
          scroller.scrollTop + scroller.clientHeight >=
          scroller.scrollHeight - 1;
      },

      updateMobilePanelScrollable() {
        const panel = this.$refs.mobilePanel;
        this.isPanelScrollable = Boolean(
          panel && panel.scrollHeight > panel.clientHeight + 1
        );
        this.updateMobileScrollState();
      },

      updateMobileScrollState() {
        const panel = this.$refs.mobilePanel;
        if (!panel) {
          return;
        }

        this.panelAtTop = panel.scrollTop <= 1;
        this.panelAtBottom =
          panel.scrollTop + panel.clientHeight >= panel.scrollHeight - 1;
      },

      updateRailPosition(index, fraction = 0) {
        if (window.innerWidth < 1200) {
          return;
        }

        const scroller = this.$refs.railPanelScroll;
        const link = scroller?.querySelectorAll('.toc__rail-link')[index];
        if (!link) {
          return;
        }

        const rowHeight = link.offsetHeight;
        const center = link.offsetTop + rowHeight / 2 + fraction * rowHeight;
        const maxScroll = scroller.scrollHeight - scroller.clientHeight;
        scroller.scrollTop = Math.max(
          0,
          Math.min(maxScroll, center - scroller.clientHeight / 2)
        );
      },

      updateActive() {
        this.updateStuck();

        // The bar sticks to the viewport top and leaves it only at the end of
        // the article, so the panel is closed once the bar has scrolled away.
        // Checking the bar's position instead of its stuck state keeps the panel
        // open while the bar still sits in its resting place below the header.
        const isBarOutOfView = this.$el.getBoundingClientRect().bottom <= 0;

        if (isBarOutOfView && this.isOpen) {
          this.close();
        }

        const { targets } = this;
        if (!targets.length) {
          return;
        }

        let current = targets[0];
        let index = 0;
        targets.forEach((target, i) => {
          const heading = document.getElementById(target);
          if (heading && heading.getBoundingClientRect().top <= ACTIVE_OFFSET) {
            current = target;
            index = i;
          }
        });

        const root = document.documentElement;
        if (window.scrollY + window.innerHeight >= root.scrollHeight - 2) {
          current = targets.at(-1);
          index = targets.length - 1;
        }

        this.active = current;

        const currentHeading = document.getElementById(targets[index]);
        const nextHeading = document.getElementById(targets[index + 1]);
        let fraction = 0;
        if (currentHeading && nextHeading) {
          const start = currentHeading.getBoundingClientRect().top;
          const end = nextHeading.getBoundingClientRect().top;
          if (end > start) {
            fraction = Math.min(
              1,
              Math.max(0, (ACTIVE_OFFSET - start) / (end - start))
            );
          }
        }

        this.updateRailPosition(index, fraction);
      },

      scrollTo(target) {
        const heading = document.getElementById(target);
        if (!heading) {
          return;
        }

        this.close();
        this.active = target;

        heading.scrollIntoView({
          behavior: prefersReducedMotion.matches ? 'auto' : 'smooth',
          block: 'start',
        });

        window.history.replaceState(null, '', `#${target}`);
      },
    }));
  });

})(document, window);
