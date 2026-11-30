((Drupal) => {
  const SENSITIVE_PARAMETER =
    /(^|[?&;\s])([^=&\s#"'<>]*(?:token|key|pass|secret|auth|session|sid|jwt|code|mail|phone)[^=&\s#"'<>]*)=([^&\s#"'<>]*)/gi;
  const EMAIL = /[\w.+-]+@[\w-]+(?:\.[\w-]+)+/g;

  // The server cleans reports too, but the less private data leaves the
  // browser the better.
  const redact = (text) =>
    String(text ?? '')
      .replace(SENSITIVE_PARAMETER, '$1$2=[redacted]')
      .replace(EMAIL, '[email]');

  // djb2: short and stable, and the session storage never sees the message
  // itself, only its hash.
  const hash = (text) => {
    let value = 5381;

    for (let i = 0; i < text.length; i += 1) {
      value = (value * 33 + text.charCodeAt(i)) % 4294967296;
    }

    return value.toString(16);
  };

  // The top frame without its column: in a minified bundle the same error
  // keeps its line, but not always its column. A slow page is told apart by
  // its metric and path.
  const fingerprint = ({ type, message, source, line, stack, context = {} }) => {
    if (type === 'performance') {
      return hash(
        `performance|${context.metric}|${window.location.pathname}`,
      );
    }

    const frame =
      (stack ?? '').split('\n').find((item) => /:\d+/.test(item)) ??
      `${source}:${line}`;

    return hash(
      `${type}|${message}|${frame.trim().replace(/:\d+(\)?)$/, '$1')}`,
    );
  };

  // Describes any value thrown or logged as a string.
  const describe = (value) => {
    if (value instanceof Error) {
      return value.message;
    }

    if (typeof value === 'string') {
      return value;
    }

    try {
      return JSON.stringify(value);
    } catch {
      return String(value);
    }
  };

  (Drupal.appLog ??= {}).text = Object.freeze({
    redact,
    fingerprint,
    describe,
  });
})(Drupal);
