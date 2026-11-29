# Laszlo theme

Custom theme for niklan.net. Built on Single Directory Components: markup, styles and behavior of a
component live next to each other in `components/`, while global layers are in `assets/css/`.

Design mockups and prototypes go to `docs/<topic>/index.html` so they can be opened locally without
running the site.

## Language icons for code blocks

The code block header shows the language of the snippet. The theme has no icons of its own, so it uses
the colored file icons from **VS Code Material Icon Theme** (MIT, maintained by Material Extensions).

- Repository: <https://github.com/material-extensions/vscode-material-icon-theme>
- Icon directory: <https://github.com/material-extensions/vscode-material-icon-theme/tree/main/icons>
- Raw file URL:
  `https://raw.githubusercontent.com/material-extensions/vscode-material-icon-theme/main/icons/<name>.svg`

Icons are stored in the `components/ui/icon/icons/` pack with a `language-` prefix so they never clash
with interface icons:

```bash
curl -sfo components/ui/icon/icons/language-php.svg \
  https://raw.githubusercontent.com/material-extensions/vscode-material-icon-theme/main/icons/php.svg
```

Language mapping (keyed by the `language` value of the code block):

| Language (`language`) | Icon set file | Theme icon            |
| --------------------- | ------------- | --------------------- |
| `php`                 | `php`         | `language-php`        |
| `twig`                | `twig`        | `language-twig`       |
| `yaml`, `yml`         | `yaml`        | `language-yaml`       |
| `javascript`, `js`    | `javascript`  | `language-javascript` |
| `typescript`, `ts`    | `typescript`  | `language-typescript` |
| `css`                 | `css`         | `language-css`        |
| `html`                | `html`        | `language-html`       |
| `xml`                 | `xml`         | `language-xml`        |
| `markdown`, `md`      | `markdown`    | `language-markdown`   |
| `json`                | `json`        | `language-json`       |
| `sql`                 | `database`    | `language-sql`        |
| `bash`, `shell`, `sh` | `console`     | `language-bash`       |
| `python`, `py`        | `python`      | `language-python`     |
| anything else         | —             | `code` (generic `</>`) |

Notes:

- The icons are colored: every `<path>` keeps its own `fill`, while the pack template only sets
  `fill="currentColor"` on the root `<svg>`. Check new icons in both color schemes before shipping.
- The icon set uses a 24×24 `viewBox` for most files, but not all of them (Twig is 50×50). The pack
  template keeps the original `viewBox`, so no manual scaling is needed.
- Languages without an icon fall back to the generic `code` icon, which lives in the theme.
- The icon is decorative: the language name is rendered as text next to it, so the icon stays
  `aria-hidden="true"`.

## Code block header

The Markdown info string `header` (`data-header`) carries the snippet's file name in most articles. It is
shown in the header bar right after the language, separated by a middle dot and dimmed, instead of a title
line above the block: the name stays attached to the code it belongs to and does not compete with the
article heading. The dot is markup with `aria-hidden`, so screen readers announce just the file name.
