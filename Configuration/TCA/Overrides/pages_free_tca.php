<?php

declare(strict_types=1);

defined('TYPO3') or die();

$freeFields = ['seo_title', 'description', 'keywords', 'abstract'];
foreach ($freeFields as $fieldName) {
    if (!isset($GLOBALS['TCA']['pages']['columns'][$fieldName])) {
        continue;
    }
    $GLOBALS['TCA']['pages']['columns'][$fieldName]['config']['fieldControl']['t3aiFreeSuggest'] = [
        'renderType' => 't3aiTcaFree',
    ];
}