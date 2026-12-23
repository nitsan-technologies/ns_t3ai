[![Latest Stable Version](https://img.shields.io/badge/Stable-15.0.0-success)](https://extensions.typo3.org/extension/ns_t3ai)
[![T3AI Github](https://img.shields.io/badge/T3AI-informational?logo=github)](https://github.com/nitsan-technologies/ns_t3ai)
[![TYPO3 14](https://img.shields.io/badge/TYPO3-14-important.svg?logo=typo3)](https://get.typo3.org/version/14)
[![TYPO3 13](https://img.shields.io/badge/TYPO3-13-important.svg?logo=typo3)](https://get.typo3.org/version/13)
[![PHP](https://img.shields.io/badge/PHP-8.2%20to%208.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)

# AI Assistant (T3AI Free) — extension `ns_t3ai`

TYPO3 backend module (**AI Universe → AI Assistant**) for the free edition:

- SEO score for the selected page;
- SEO title, meta description and keyword suggestions on the page module;
- RTE generate, rewrite, commands and assistance;
- Ask AI Agent and MCP tools for that SEO text and one Pixabay photo in `fileadmin/nst3ai`.

What T3AI Premium offers is listed in the manual under **What Premium offers**.

Text generation uses **AI Foundation** (`nitsan/ns-t3af`).

|                       | URL                                                                 |
|-----------------------|---------------------------------------------------------------------|
| **Repository:**       | https://github.com/nitsan-technologies/ns_t3ai                      |
| **Product Page:**     | https://t3planet.de/en/t3ai-typo3-extension                         |
| **Support:**          | https://t3planet.com/support                                        |
| **Documentation:**    | [Documentation/Index.rst](Documentation/Index.rst)                  |
| **License:**          | [LICENSE](LICENSE) (GPL-3.0)                                        |

## Requirements

- TYPO3 13.4 LTS or 14.3 and later 14.x (classic or Composer mode)
- PHP 8.2 to 8.5
- `nitsan/ns-t3af` ^2.0
- `nitsan/ns-license` >=14.5.0

## Installation

Composer mode:

```bash
composer require nitsan/ns-t3ai
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Classic mode: install `ns_license` and `ns_t3af`, then `ns_t3ai`, in **Admin Tools → Extensions**. Run **Analyze Database Structure** and clear all caches.

## Configuration

Configure T3Planet Credits or a provider in **AI Universe** (AI Foundation). Optional settings for this extension:

| Setting | Purpose |
|---|---|
| `defaultProviderForSeo` | Provider for SEO title, description and keywords |
| `defaultProviderForContent` | Provider for RTE text |
| `openAiPromptPrefixPageTitle` | SEO title instruction |
| `openAiPromptPrefixDescription` | Meta description instruction |
| `openAiPromptPrefixKeywords` | Keyword instruction |
| `pixabayAccessKey` | Pixabay API key |

Non-admin editors need the **AI Assistant** module and permission to edit the page. See [Documentation/Configuration/AccessRights/Index.rst](Documentation/Configuration/AccessRights/Index.rst).

## Documentation

The manual uses the same render-guides flow as `ns_t3al`: `Documentation/guides.xml`, reStructuredText sources, and `.github/workflows/documentation.yml`.

Render it locally:

```bash
mkdir -p Documentation-GENERATED-temp
docker run --rm --pull always -v "$(pwd)":/project \
  ghcr.io/typo3-documentation/render-guides:latest \
  --config=Documentation --no-progress --minimal-test
```

`Documentation-GENERATED-temp/` is gitignored. `Documentation/` is part of the extension and is not `export-ignore`d.

## License

GPL-3.0
