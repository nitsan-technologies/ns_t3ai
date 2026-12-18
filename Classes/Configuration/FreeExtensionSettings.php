<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Configuration;

use NITSAN\NsT3AF\Settings\ExtensionSettingsService;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * AI Foundation settings win. A value already stored in the TYPO3 extension
 * configuration is kept when the Foundation value is still empty.
 */
final class FreeExtensionSettings
{
    public function __construct(
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly ExtensionSettingsService $extensionSettingsService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function asArray(): array
    {
        try {
            $legacy = $this->extensionConfiguration->get('ns_t3ai');
        } catch (\Throwable) {
            $legacy = [];
        }
        if (!is_array($legacy)) {
            $legacy = [];
        }

        try {
            $fromFoundation = $this->extensionSettingsService->getAllIgnorePid('ns_t3ai');
        } catch (\Throwable) {
            return $legacy;
        }

        foreach ($fromFoundation as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            if (trim((string) $value) === '' && trim((string) ($legacy[$key] ?? '')) !== '') {
                continue;
            }
            $legacy[$key] = $value;
        }

        return $legacy;
    }

    public function value(string $key, string $default = ''): string
    {
        $value = trim((string) ($this->asArray()[$key] ?? ''));

        return $value !== '' ? $value : $default;
    }
}
