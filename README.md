[![Latest Stable Version](https://img.shields.io/badge/Stable-15.0.0-success)](https://extensions.typo3.org/extension/ns_t3ai)
[![T3AI Github](https://img.shields.io/badge/T3AI-informational?logo=github)](https://github.com/nitsan-technologies/ns_t3ai)
[![TYPO3 14](https://img.shields.io/badge/TYPO3-14-important.svg?logo=typo3)](https://get.typo3.org/version/14)
[![TYPO3 13](https://img.shields.io/badge/TYPO3-13-important.svg?logo=typo3)](https://get.typo3.org/version/13)
[![PHP](https://img.shields.io/badge/PHP-8.2%20to%208.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)

# AI Assistant for TYPO3 Extension `ns_t3ai`

[![AI Assistant for TYPO3](Resources/Public/Images/Readme/readme.jpg)](https://t3planet.de/en/t3ai-typo3-extension)

T3AI adds the TYPO3 backend module **AI Universe → AI Assistant** for SEO checks, SEO title, meta description and keywords, rich-text writing help, and Ask AI Agent plus MCP tools for that SEO text and one Pixabay photo. Text generation uses AI Foundation (`nitsan/ns-t3af`).

## Installation

```bash
composer require nitsan/ns-t3af nitsan/ns-license nitsan/ns-t3ai
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Activate `ns_t3af`, `ns_license` and `ns_t3ai` in the TYPO3 backend. In classic mode, install the same extensions from the [TYPO3 Extension Repository](https://extensions.typo3.org/extension/ns_t3ai), then run **Analyze Database Structure**.

Open **AI Universe**, configure T3Planet Credits or a tested AI provider in AI Foundation, then open **AI Universe → AI Assistant**.

## Free and open source

T3AI is GPL-2.0-or-later, on TER and public GitHub. No price, no licence
key, no registration, no domain limit, no time limit. Install it and it runs.

It needs AI Foundation for providers, credits and Ask AI Agent. `ns_license` is a
declared dependency for the Premium trial and upgrade path. The free edition does
not need a T3Planet license key.

Text generation uses the provider or T3Planet Credits configured in AI Foundation.
T3AI does not store its own OpenAI or Gemini key.

Detail: [LICENSING.md](LICENSING.md).

It includes these features:

* **SEO score:** Check the SEO title, meta description and focus keyphrase of the selected page on the **SEO** tab.

* **SEO meta data:** Generate a page title, meta description and keywords on the page module, then review and save them.

* **Rich-text editor:** Generate text from a prompt, rewrite the current text, run a prepared command, or ask for writing assistance.

* **Ask AI Agent:** Generate the SEO title, meta description and keywords of a page, or search Pixabay and save one photo into `fileadmin/nst3ai`.

* **Pixabay photo:** Save one Pixabay photo into `fileadmin/nst3ai`. Search and save run from Ask AI Agent. Downloads accept only `https` URLs on `pixabay.com` or a `*.pixabay.com` host.

* **MCP tools:** AI Foundation exposes the same two actions as MCP tools: SEO title, description and keywords, and one Pixabay photo.

Translation, page creation, mass SEO, schema, AI images and AI Crawlers are part of [T3AI Premium](https://t3planet.de/en/t3ai-typo3-extension).

|                       | URL                                                                 |
|-----------------------|---------------------------------------------------------------------|
| **Repository:**       | https://github.com/nitsan-technologies/ns_t3ai                      |
| **Issues:**           | https://github.com/nitsan-technologies/ns_t3ai/issues               |
| **Composer:**         | https://packagist.org/packages/nitsan/ns-t3ai                       |
| **TER:**              | https://extensions.typo3.org/extension/ns_t3ai                      |
| **Product Page:**     | https://t3planet.de/en/t3ai-typo3-extension                         |
| **Documentation:**    | https://docs.typo3.org/p/nitsan/ns-t3ai/main/en-us/                 |
| **Support:**          | https://t3planet.de/en/support                                      |
| **Community:**        | https://app.slack.com/client/T024TUMLZ/C0BMHK5NGF7                  |
| **Contribution:**     | [CONTRIBUTING.md](CONTRIBUTING.md)                                  |
| **License:**          | [LICENSE](LICENSE) (GPL-2.0-or-later)                               |
| **Licensing:**        | [LICENSING.md](LICENSING.md)                                        |

## Compatibility

| T3AI Version | TYPO3 Compatibility | PHP Version | Support Level                          |
|-------------------|---------------------|-------------|----------------------------------------|
| v15.x             | 13.4 - 14.x         | 8.2 - 8.5   | Features, Bugfixes, Security Updates   |

| Requirement | Versions |
|---|---|
| AI Foundation (`nitsan/ns-t3af`) | ^2.0 |
| T3Planet Shop (`nitsan/ns-license`) | ^14.5 or ^15.0 |
| TYPO3 SEO (`typo3/cms-seo`) | ^13.4 or ^14.3 |
| CKEditor RTE (`typo3/cms-rte-ckeditor`) | ^13.4 or ^14.3 |
