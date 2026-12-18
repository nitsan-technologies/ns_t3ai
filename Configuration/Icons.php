<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;
use TYPO3\CMS\Core\Information\Typo3Version;

$isV14OrHigher = (new Typo3Version())->getMajorVersion() >= 14;

return [
    't3ai-module' => [
        'provider' => SvgIconProvider::class,
        'source' => $isV14OrHigher
            ? 'EXT:ns_t3ai/Resources/Public/Icons/ExtensionV14.svg'
            : 'EXT:ns_t3ai/Resources/Public/Icons/Extension.svg',
    ],
    'actions-localize-nst3ai' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:ns_t3ai/Resources/Public/Icons/actions-localize-nst3ai.svg',
    ],
    't3ai-cards-seo-optimize-meta' => [
        'provider' => SvgIconProvider::class,
        'source' => 'EXT:ns_t3ai/Resources/Public/Icons/ModuleCards/SEO/Optimize-Meta.svg',
    ],
];