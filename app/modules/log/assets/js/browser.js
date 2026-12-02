((Drupal) => {
  // Config.js bails out when the hook did not attach the settings.
  if (!Drupal.appLog?.config) {
    return;
  }

  const {
    SessionStore,
    Breadcrumbs,
    PageContext,
    Quota,
    Reporter,
    watchErrors,
    watchConsole,
    watchActions,
    watchPerformance,
  } = Drupal.appLog;

  const store = new SessionStore();
  const breadcrumbs = new Breadcrumbs();
  const context = new PageContext(store);
  const reporter = new Reporter(new Quota(store), context, breadcrumbs);

  watchErrors(reporter);
  watchConsole(reporter, breadcrumbs);
  watchActions(breadcrumbs, context);
  watchPerformance(reporter);
})(Drupal);
