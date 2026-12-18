<?php

$EM_CONF['ns_t3ai'] = [
    'title' => 'AI Assistant',
    'description' => 'First-ever AI (by T3AI) - Feature-rich content assistance in TYPO3 that automates content creation and optimization. The extension comes with numerous features like SEO optimization, Create AI-Page, Language Translation, Chat assistance, Ready-to-use helpful prompts, etc. Explore more https://t3planet.com/t3ai-typo3-extension',
    'category' => 'be',
    'author' => 'Team T3Planet',
    'author_email' => 'support@t3planet.com',
    'author_company' => 'T3Planet',
    'state' => 'stable',
    'clearCacheOnLoad' => 0,
    'version' => '15.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.9.99',
            'backend' => '13.4.0-14.9.99',
            'filelist' => '13.4.0-14.9.99',
            'dashboard' => '13.4.0-14.9.99',
            'fluid' => '13.4.0-14.9.99',
            'seo' => '13.4.0-14.9.99',
            'ns_t3af' => '2.0.0-2.99.99',
            'ns_license' => '14.5.0-14.9.99',
            'php' => '8.2.0-8.5.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
    'autoload' => [
        'psr-4' => [
            'NITSAN\\NsT3Ai\\' => 'Classes',
            // Classic / TER only. Composer mode uses packagist via composer.json require.
            'League\\HTMLToMarkdown\\' => 'Resources/Private/Php/html-to-markdown/src',
            'Masterminds\\' => 'Resources/Private/Php/html5-php/src',
        ],
    ],
];
