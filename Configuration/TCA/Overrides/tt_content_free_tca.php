<?php

declare(strict_types=1);

defined('TYPO3') or die();

$freeFields = ['header', 'subheader', 'bodytext'];
foreach ($freeFields as $fieldName) {
    if (!isset($GLOBALS['TCA']['tt_content']['columns'][$fieldName])) {
        continue;
    }
    $GLOBALS['TCA']['tt_content']['columns'][$fieldName]['config']['fieldControl']['t3aiFreeSuggest'] = [
        'renderType' => 't3aiTcaFree',
    ];
}