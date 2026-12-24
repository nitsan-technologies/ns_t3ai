<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Backend;

use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * Premium upgrade callout with a free-trial link to T3Planet Shop (ns_license module).
 * Uses TYPO3 core backend callout markup.
 */
final class PremiumStrip
{
    public const STYLESHEET = 'EXT:ns_t3ai/Resources/Public/Css/backend-premium-strip.css';

    private const LICENSE_MODULE_ROUTE = 'nitsan_nslicensemodule';
    private const LICENSE_FREE_SECTION_ANCHOR = '#free-section';
    private const LANGUAGE_FILE = 'LLL:EXT:ns_t3ai/Resources/Private/Language/locallang.xlf:';

    public function __construct(
        private readonly UriBuilder $uriBuilder,
        private readonly IconFactory $iconFactory,
    ) {}

    /**
     * Backend upgrade URL used by the strip and Free "Upgrade to Pro" CTAs
     * (T3Planet Shop). Empty when ns_license (and the trial route) is not available.
     */
    public function trialUrl(): string
    {
        try {
            return (string)$this->uriBuilder
                ->buildUriFromRoute(self::LICENSE_MODULE_ROUTE, ['trial' => 'ns_t3ai'])
                . self::LICENSE_FREE_SECTION_ANCHOR;
        } catch (RouteNotFoundException) {
            return '';
        }
    }

    /**
     * Returns an empty string when ns_license (and with it the trial route) is not available.
     */
    public function render(): string
    {
        $trialUrl = $this->trialUrl();
        if ($trialUrl === '') {
            return '';
        }

        $iconSize = enum_exists(IconSize::class) ? IconSize::SMALL : 'small';
        $icon = $this->iconFactory->getIcon('actions-info-circle', $iconSize)->render();

        return '<div class="callout callout-info ns-t3ai-premium-callout mb-3" role="status">'
            . '<div class="callout-icon">' . $icon . '</div>'
            . '<div class="callout-content">'
            . '<div class="callout-title">' . $this->translate('premium.strip.headline') . '</div>'
            . '<div class="callout-body">'
            . '<p class="mb-0">' . $this->translate('premium.strip.description') . '</p>'
            . '</div>'
            . '</div>'
            . '<div class="ns-t3ai-premium-callout__action">'
            . '<a href="' . htmlspecialchars($trialUrl) . '" class="btn btn-default">'
            . $this->translate('premium.strip.trial') . '</a>'
            . '</div>'
            . '</div>';
    }

    private function translate(string $key): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        $label = $languageService instanceof LanguageService ? $languageService->sL(self::LANGUAGE_FILE . $key) : '';

        return htmlspecialchars($label);
    }
}
