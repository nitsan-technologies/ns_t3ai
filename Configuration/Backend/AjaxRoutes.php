<?php

declare(strict_types=1);

use NITSAN\NsT3Ai\Controller\FreeFeatureAjaxController;
use NITSAN\NsT3Ai\Controller\T3AiController;

/**
 * Free BE Ajax — every route inherits module ACL for nitsan_nst3ai so
 * TYPO3.settings.ajaxUrls tokens are not usable by BE users without the module.
 */
return [
    'seo_title_generation' => [
        'path' => '/generate/page-title',
        'target' => T3AiController::class . '::generatePageTitleAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'description_generation' => [
        'path' => '/generate/page-description',
        'target' => T3AiController::class . '::generateDescriptionAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'keywords_generation' => [
        'path' => '/generate/page-keywords',
        'target' => T3AiController::class . '::generateKeywordsAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'save_request' => [
        'path' => '/generate/save',
        'target' => T3AiController::class . '::saveAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'rte_content_generation' => [
        'path' => '/backend/rte-content-generation',
        'target' => T3AiController::class . '::generateRteContentAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'rte_template' => [
        'path' => '/render/rte-template',
        'target' => T3AiController::class . '::renderRteTemplate',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'rte_command_template' => [
        'path' => '/render/rte-command-template',
        'target' => T3AiController::class . '::renderRteCommandTemplate',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'rte_assistance_template' => [
        'path' => '/render/rte-assistance-template',
        'target' => T3AiController::class . '::renderRteAssistanceTemplate',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'tca_field_suggestion' => [
        'path' => '/generate/tca-field-suggestion',
        'target' => T3AiController::class . '::generateTcaFieldSuggestionAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'free_pixabay_search' => [
        'path' => '/free/pixabay-search',
        'target' => FreeFeatureAjaxController::class . '::searchPixabayAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
    'free_pixabay_save' => [
        'path' => '/free/pixabay-save',
        'target' => FreeFeatureAjaxController::class . '::savePixabayAction',
        'inheritAccessFromModule' => 'nitsan_nst3ai',
    ],
];