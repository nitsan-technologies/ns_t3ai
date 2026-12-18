<?php

declare(strict_types=1);

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['nst3ai'] =
    'EXT:ns_t3ai/Configuration/RTE/Pluginv12.yaml';

// Free edition marker for AF Ask AI Agent PremiumCatalog upsells.
$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['ns_t3ai']['edition'] = 'free';

$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['ns_t3af']['licenseDependentExtensions'] ??= [];
if (!in_array('ns_t3ai', $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['ns_t3af']['licenseDependentExtensions'], true)) {
    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['ns_t3af']['licenseDependentExtensions'][] = 'ns_t3ai';
}

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1737059101] = [
    'nodeName' => 't3aiTcaFree',
    'priority' => 40,
    'class' => \NITSAN\NsT3Ai\FormEngine\FieldControl\T3AiTcaFree::class,
];
\NITSAN\NsT3Ai\Setup\FreeSiteSetGuard::dropCrawlersSet();