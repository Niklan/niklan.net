((Drupal, once) => {

  const clamp = value => Math.min(Math.max(value, 0), 1);

  function updateProgress(progress, content) {
    const rect = content.getBoundingClientRect();
    const contentTop = rect.top + window.scrollY;
    const contentBottom = contentTop + content.offsetHeight;
    const start = contentTop;
    const end = contentBottom - window.innerHeight;
    const value = end <= start ? 1 : clamp((window.scrollY - start) / (end - start));

    progress.style.setProperty('--reading-progress', value.toFixed(4));
    progress.classList.toggle(
      'is-visible',
      value > 0 && rect.bottom > 0 && rect.top < window.innerHeight
    );
  }

  function trackArticle(article) {
    const progress = article.querySelector('.reading-progress');
    const content = article.querySelector('.article__content');

    if (!progress || !content) {
      return;
    }

    let ticking = false;

    const onScroll = () => {
      if (ticking) {
        return;
      }

      ticking = true;
      window.requestAnimationFrame(() => {
        ticking = false;
        updateProgress(progress, content);
      });
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });

    updateProgress(progress, content);
  }

  Drupal.behaviors.articleReadingProgress = {
    attach(context) {
      once('article-reading-progress', '.article', context).forEach(trackArticle);
    },
  };

})(Drupal, once);
