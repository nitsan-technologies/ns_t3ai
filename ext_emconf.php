<?php

$EM_CONF['ns_t3ai'] = [
    'title' => 'T3AI Free – TYPO3 AI (AI Foundation)',
    'description' => 'Free T3AI: SEO, RTE, one Pixabay image, and Ask AI Agent (Free scope) via AI Foundation. Premium for translation, page creation, AI images and crawlers: https://t3planet.de/en/t3ai-typo3-extension',
    'category' => 'be',
    'author' => 'Team T3Planet',
    'author_email' => 'info@t3planet.de',
    'author_company' => 'T3Planet',
    'state' => 'stable',
    'clearCacheOnLoad' => 0,
    'version' => '15.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.9.99',
            'seo' => '13.4.0-14.9.99',
            'ns_t3af' => '2.0.0-2.99.99',
            'ns_license' => '14.5.0-99.99.99',
            'rte_ckeditor' => '13.4.0-14.9.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
