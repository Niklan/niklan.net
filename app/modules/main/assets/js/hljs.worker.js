// https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/es/languages/LANGUAGE.min.js
const supportedLanguages = {
  'php': '/languages/php.min.js',
  'sql': '/languages/sql.min.js',
  'bash': '/languages/bash.min.js',
  'shell': '/languages/shell.min.js',
  'twig': '/languages/twig.min.js',
  'css': '/languages/css.min.js',
  'xml': '/languages/xml.min.js',
  'json': '/languages/json.min.js',
  'javascript': '/languages/javascript.min.js',
  'yaml': '/languages/yaml.min.js',
};

// Languages highlighted by the derived bash grammar below.
const shellLanguages = ['bash', 'sh', 'zsh'];

// A command word: `composer`, `./vendor/bin/rector`, `~/bin/sync`.
const commandWord = '[\\w./~-]+';

// Highlight.js accepts keywords as an array, a space/comma separated string or
// a lookup object, depending on the version.
const toWords = (value) => {
  if (Array.isArray(value)) {
    return value;
  }

  if (typeof value === 'string') {
    return value.split(/[\s,]+/);
  }

  if (value && typeof value === 'object') {
    return Object.keys(value);
  }

  return [];
};

// The stock bash grammar marks keywords, builtins, variables and quoted
// strings only. Console snippets that dominate the blog — `composer require`,
// `drush en`, `vendor/bin/... --flag` — get no tokens at all and read as plain
// text, so the grammar is extended with the two things it cannot infer: the
// command that starts a line and its options.
const registerBashSession = (hljs) => {
  const base = hljs.getLanguage('bash');

  // The worker keeps one highlight.js instance, so the grammar may already be
  // derived; wrapping it again would duplicate the patterns.
  if (!base || base.bashSession) {
    return;
  }

  const { keyword, literal, built_in: builtIn } = base.keywords || {};
  const reserved = [
    ...toWords(keyword),
    ...toWords(literal),
    ...toWords(builtIn),
  ].filter(Boolean);
  // Reserved words stay with highlight.js: `for`, `if`, `echo`, `test` must
  // keep their own tokens, so the command pattern skips them.
  const notReserved = reserved.length
    ? `(?!(?:${reserved.join('|')})\\b)`
    : '';

  const grammar = {
    ...base,
    bashSession: true,
    contains: [
      {
        // `$ composer update` or a bare `composer update` at the line start.
        // An assignment (`PATH=... drush cr`) is not a command.
        begin: new RegExp(
          `^[ \\t]*(?:\\$[ \\t]+)?${notReserved}(?!${commandWord}=)${commandWord}`,
        ),
        returnBegin: true,
        contains: [
          { className: 'prompt', begin: /^[ \t]*\$[ \t]+/, relevance: 0 },
          { className: 'title', begin: new RegExp(commandWord), relevance: 0 },
        ],
        relevance: 0,
      },
      {
        // Long and short options: `--no-update`, `-y`.
        className: 'attr',
        begin: /(?<=\s)--?[a-zA-Z][\w-]*/,
        relevance: 0,
      },
      ...base.contains,
    ],
  };

  hljs.registerLanguage('bash', () => grammar);
};

onmessage = async (event) => {
  try {
    const { requestId, code, language, esModulesBasePath, cacheBustingQueryString } = event.data;

    const hljsModule = await import(`${esModulesBasePath}/highlight.min.js?${cacheBustingQueryString}`);
    const hljs = hljsModule.default;

    if (language && supportedLanguages[language]) {
      const langModule = await import(`${esModulesBasePath}/${supportedLanguages[language]}?${cacheBustingQueryString}`);
      hljs.registerLanguage(language, langModule.default);
    }

    if (language && shellLanguages.includes(language)) {
      registerBashSession(hljs);
    }

    let result;

    if (language && hljs.getLanguage(language)) {
      result = hljs.highlight(code, { language });
    } else {
      result = hljs.highlightAuto(code);
    }

    postMessage({
      requestId,
      result: result.value
    });

  } catch (error) {
    postMessage({
      requestId: event.data.requestId,
      error: `Processing failed: ${error.message}`
    });
  }
};
