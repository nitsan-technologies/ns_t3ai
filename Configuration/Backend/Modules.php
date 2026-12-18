<?php

declare(strict_types=1);

use NITSAN\NsT3AF\Utility\AiUniverseUtilityHelper;
use NITSAN\NsT3Ai\Controller\AiAssistantController;

/**
 * Free AI Assistant under AI Universe — same parent/shell pattern as Pro,
 * Free tabs: SEO | Explore T3AI Premium (no Content tab).
 */
return [
    'nitsan_nst3ai' => [
        'parent' => 't3af',
        'position' => ['after' => 't3af_dashboard'],
        'access' => 'user',
        'workspaces' => 'live',
        'path' => '/nitsan/nst3ai',
        'iconIdentifier' => 't3ai-module',
        'labels' => [
            'title' => 'LLL:EXT:ns_t3ai/Resources/Private/Language/locallang_free_module.xlf:module.pageAi',
        ],
        'navigationComponent' => AiUniverseUtilityHelper::getPageTreeNavigationComponent(),
        'extensionName' => 'NsT3Ai',
        'controllerActions' => [
            AiAssistantController::class => [
                'seo',
                'premium',
            ],
        ],
    ],
];