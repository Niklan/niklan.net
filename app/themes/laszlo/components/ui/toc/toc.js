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

      isMobileBarStuck: false,

      isPanelScrollable: false,

      isRailOpen: false,

      railPanelScrollable: false,

      active: null,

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
        this.updateActive();

        this.handleScroll = this.handleScroll.bind(this);
        this.handleResize = this.handleResize.bind(this);
        this.handleOpen = this.handleOpen.bind(this);

        window.addEventListener('scroll', this.handleScroll, { passive: true });
        window.addEventListener('resize', this.handleResize, { passive: true });
        window.addEventListener('toc:open', this.handleOpen);
      },

      destroy() {
        this.clearRailCloseTimer();
        window.removeEventListener('scroll', this.handleScroll);
        window.removeEventListener('resize', this.handleResize);
        window.removeEventListener('toc:open', this.handleOpen);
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
        this.handleScroll();

        if (this.isRailOpen) {
          this.updateRailPanelScrollable();
        }

        if (window.innerWidth >= 1200) {
          this.close();
        }
        else if (this.isOpen) {
          this.updateMobilePanelScrollable();
        }
      },

      handleOpen() {
        this.$el.scrollIntoView({
          behavior: prefersReducedMotion.matches ? 'auto' : 'smooth',
          block: 'start',
        });
        this.isOpen = true;
        this.$nextTick(() => this.updateMobilePanelScrollable());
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
        this.$nextTick(() => {
          this.updateRailPanelScrollable();
          this.scrollActiveIntoView();
        });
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

      updateRailPanelScrollable() {
        const scroller = this.$refs.railPanelScroll;
        this.railPanelScrollable = Boolean(
          scroller && scroller.scrollHeight > scroller.clientHeight + 1
        );
      },

      updateMobilePanelScrollable() {
        const panel = this.$refs.mobilePanel;
        this.isPanelScrollable = Boolean(
          panel && panel.scrollHeight > panel.clientHeight + 1
        );
      },

      scrollActiveIntoView() {
        const scroller = this.$refs.railPanelScroll;
        if (!scroller) {
          return;
        }

        const active = scroller.querySelector('.toc__rail-link.is-active');
        if (!active) {
          return;
        }

        const top = active.offsetTop;
        const bottom = top + active.offsetHeight;
        if (top < scroller.scrollTop) {
          scroller.scrollTop = top;
        }
        else if (bottom > scroller.scrollTop + scroller.clientHeight) {
          scroller.scrollTop = bottom - scroller.clientHeight;
        }
      },

      updateActive() {
        const stuck = this.$el.getBoundingClientRect().top <= 0;

        if (!stuck && this.isOpen) {
          this.close();
        }
        this.isMobileBarStuck = stuck;

        const { targets } = this;
        if (!targets.length) {
          return;
        }

        let current = targets[0];
        targets.forEach(target => {
          const heading = document.getElementById(target);
          if (heading && heading.getBoundingClientRect().top <= ACTIVE_OFFSET) {
            current = target;
          }
        });

        const root = document.documentElement;
        if (window.scrollY + window.innerHeight >= root.scrollHeight - 2) {
          current = targets.at(-1);
        }

        this.active = current;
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
