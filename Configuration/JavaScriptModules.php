<?php

declare(strict_types=1);

return [
    'dependencies' => ['backend', 'core'],
    'tags' => [
        'backend.form',
    ],
    'imports' => [
        '@nitsan/nst3ai/ModuleV12.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/ModuleV12.js',
        '@nitsan/nst3ai/pluginv12.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/Plugins/nst3ai/pluginv12.js',
        '@nitsan/nst3ai/t3ai-commands-free.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/Plugins/nst3ai/t3ai-commands-free.js',
        '@nitsan/nst3ai/t3ai-assistance-free.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/Plugins/nst3ai/t3ai-assistance-free.js',
        '@nitsan/nst3ai/tca-suggestions-free.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/tca-suggestions-free.js',
        '@nitsan/nst3ai/free-content.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/free-content.js',
        '@nitsan/nst3ai/free-seo-report.js' => 'EXT:ns_t3ai/Resources/Public/JavaScript/free-seo-report.js',
    ],
];