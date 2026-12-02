# Niklan.net

<img src="./app/themes/laszlo/logo.svg" alt="Niklan.net" width="128" align="right">

[![Niklan.net website repository](https://img.shields.io/badge/website-blue?style=flat&logo=github&label=niklan.net)](https://github.com/Niklan/niklan.net)
[![Niklan.net content repository](https://img.shields.io/badge/content-f4f2ef?style=flat&logo=github&label=niklan.net)](https://github.com/Niklan/niklan.net-content)\
[![CI](https://github.com/Niklan/niklan.net/actions/workflows/ci.yml/badge.svg)](https://github.com/Niklan/niklan.net/actions/workflows/ci.yml)
[![CD](https://github.com/Niklan/niklan.net/actions/workflows/cd.yml/badge.svg)](https://github.com/Niklan/niklan.net/actions/workflows/cd.yml)

This is a repository containing the source code for the <https://niklan.net> website, built with Drupal 11.

> [!WARNING]
> It's not intended for use other than for educational purposes. Backward compatibility and support are not provided. If you want to ask me about that code, you can [contact me][contact-form] directly.

## 💿 System requirements

- PHP 8.4+
- [Task] for task automation with [Taskfile.yml]
- (optional) [Yarn] for running additional Quality Checks

## 📦 Content

The website content (articles, images, etc.) is stored in a [separate repository][content-repo] and managed independently of the codebase.

The `app_blog` module handles the full content pipeline: parsing Markdown files, synchronizing media assets, and creating blog posts as Drupal entities.

To sync content, run:

```bash
drush app:blog:sync
```

You can pass a relative path to sync a single article: `drush app:blog:sync blog/2024/my-article`. Use `--force` (`-f`) to re-sync content even if it is already up-to-date.

## 🖱️ Installation

- Clone the repository
  ```shell
  git clone https://github.com/Niklan/niklan.net.git && cd niklan.net
  ```
- Install the website
  ```shell
  task install
  ```
- Make a cup of ☕ or 🍵 and wait until the installation is finished.
- Open your local domain, e.g.: https://example.localhost

## 🔧 Custom settings

The project uses several custom `$settings` in `settings.php`:

| Setting | Description |
|---|---|
| `content_directory` | Absolute path to the content directory (e.g. `/mnt/content`) |
| `content_repository_url` | URL of the content repository, used for generating source links (e.g. `https://github.com/user/content`) |
| `website_repository_url` | URL of the website repository, used in the footer for version info (e.g. `https://github.com/user/website`) |
| `niklan_git_binary` | Path to the `git` binary (defaults to system `git`) |
| `app_foresight` | (default: `TRUE`) Allows to disable the ForesightJS prefetch library for an environment. Only active for anonymous users. When disabled, no link prefetching is performed. |
| `app_yandex_metrika_id` | Yandex.Metrika counter ID. When set, adds a tracking pixel (`<img src="https://mc.yandex.ru/watch/{ID}" …>`) to the bottom of every page. |

## 📝 Logging

`dblog` is disabled: every channel is written to a JSON-lines file in `var/log/` by
[drupal/monolog](https://www.drupal.org/project/monolog). Channels, handlers and
processors are configured in `assets/scaffold/monolog.services.yml` and scaffolded
to `web/sites/monolog.services.yml`; after editing the scaffold run:

```bash
composer drupal:scaffold
drush cr
```

Every rotating handler writes to `log_directory` and keeps the last
`log_retention_days` daily files (90 by default); both are container parameters
defined once in the same file. Rotation only touches channels that still
receive records, so files of retired channels are never removed automatically —
clean them up by hand when you drop a channel:

```bash
find www/var/log -type f -name '*.log' -mtime +90 -delete
```

Application channels:

| Channel | File | One entry per |
|---|---|---|
| `default` | `default.log` | everything without its own channel, including core |
| `cron` | `cron.log` | cron run |
| `app_blog.sync` | `blog-sync.log` | content sync run, and article |
| `app_file` | `app-file.log` | file synchronization |
| `app_media` | `app-media.log` | media synchronization |
| `app_platform.llms` | `llms.log` | LLMS request |
| `app_log_browser` | `app-log-browser.log` | report from the browser |

Application operations follow the wide-log convention — one context-rich entry
per operation with `outcome`, error details and `duration_ms`; see
[`app/modules/contract/README.md`](app/modules/contract/README.md).

### Browser reports

JavaScript failures are reported to `POST /api/log/browser`. Reporting is off by
default; enable it per environment:

```php
$settings['app_log_browser_enabled'] = TRUE;
// Reports accepted per IP per minute (default 30).
$settings['app_log_browser_limit'] = 30;
```

Run `drush cr` after toggling: cached pages keep the previous decision about
loading the script. The script reports uncaught errors, unhandled rejections,
failed resources (including fonts), Chromium deprecation/intervention reports,
`console.warn()` and `console.error()`, failed Drupal AJAX requests and slow
pages (`LCP`, `CLS`, `INP`, long tasks above their thresholds). Every report
carries the last 20 actions of the page — clicks as XPath, requests as
`METHOD /path status`, navigation and console warnings — so the story before a
failure is visible without reproducing it.

A tab session sends at most 20 distinct events; the fingerprints are kept in
`sessionStorage`, so the same problem is not reported again after navigation.
The endpoint answers `204` when accepted, `400` for an invalid payload, `413`
above 32 KB, `404` while disabled and `429` with `Retry-After` when rate
limited. Check it from the command line:

```bash
curl -i -X POST https://niklan.net/api/log/browser \
  -H 'Content-Type: application/json' \
  -d '{"type": "console", "message": "test"}'
```

The answer is `HTTP/1.1 204 No Content` with the script enabled and
`HTTP/1.1 404 Not Found` when it is off.

Email addresses and the values of token-, key-, password-, secret-, session-
and code-like parameters are masked before logging, in the browser and again
on the server — in messages, URLs, the referrer, the page query and breadcrumb
details. Free-form text is not otherwise filtered, so treat this channel as
personal data.

Every record carries `extra.request_id` (also returned in the `X-Request-Id`
header and in `Server-Timing`) and `extra.app_version`, so a browser report can
be matched with the server request that served the page and with the release
that produced it. The entry itself follows the wide-log convention: fixed
`operation: browser_report`, the report type as `kind`, and an empty `message`
for a slow page — the metric is a field (`browser.metric`, `browser.metric_value`),
not a generated label. The `browser` context also holds `session_id` (a random
id of the tab), `fingerprint`, `previous_request_id` (the last response that
changed the page in place), device details and `breadcrumbs`. A slow page is
logged at notice level, everything else below an uncaught error at warning or
lower.

## 🧬 Quality Tools

The project has multiple quality tools used for CI. You can run all of them with:

```bash
task validate
```

Many issues can be fixed automatically, for that, just run:

```bash
task fix
```

If you want to run a specific validation or fixing, use dedicated tasks, like `task validate/phpcs`. Check [Taskfile.yml] or run `task` to find all available options.

## 🧪 Testing

If you want to run all test suites at once, you can use:

```bash
task test
```

You can also run individual test suites like `task test/unit`, or bypass a custom command by:

```bash
task phpunit -- --filter FooBarTest
```

## 🪤 Contribution

This is a personal project, I don't expect any contributions to it. You can send a Pull Request with typo fixes and maybe other improvements, but don't expect them to be merged. You'd better not to do that.

## 📬 Feedback

If you want to ask me about this project or its code base, feel free to [contact me][contact-form].

[Task]: https://taskfile.dev/
[Taskfile.yml]: ./Taskfile.yml
[Yarn]: https://yarnpkg.com/
[content-repo]: https://github.com/Niklan/niklan.net-content
[contact-form]: https://niklan.net/contact
