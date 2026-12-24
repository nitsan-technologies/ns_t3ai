# Licensing

T3AI (`ns_t3ai`) is free and open source under **GPL-2.0-or-later**,
published on the TYPO3 Extension Repository and on public GitHub.

There is no price, no licence key, no registration, no domain limit and no time
limit for this free edition. Install it and it runs, on any domain, production
included:

    composer req nitsan/ns-t3ai

You may read, fork, modify and redistribute the source under the terms of the GPL.

## Does it need a license key?

No. T3AI does not need a T3Planet license key.

It does require AI Foundation (`ns_t3af`) for providers, credits and Ask AI Agent.
`ns_license` is a declared dependency so the backend can offer the Premium trial
and upgrade path.

## Where your AI content goes

T3AI does not store its own OpenAI or Gemini key. Requests go through AI
Foundation.

**Bring your own keys.** Your content goes from your server to the AI provider
configured in AI Foundation, using that provider key.

**AI Credits, optional.** A prepaid T3Planet Credits balance can be used instead
of provider keys. In that mode AI Foundation routes the request.

## T3AI Premium is commercial

T3AI is free. [T3AI Premium](https://t3planet.de/en/t3ai-typo3-extension)
adds translation, page creation, mass SEO, schema, AI images, AI Crawlers and
more. Premium install and activation follow
[License Activation](https://docs.t3planet.de/en/latest/License/LicenseActivation/Index).

## Security

Report a vulnerability to security@t3planet.de. We acknowledge within three
business days. See SECURITY.md.

## Files

- `LICENSE` — the GPL-2.0-or-later text, which governs this code.
- This file — what that means in practice.
