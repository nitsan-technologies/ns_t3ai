<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\FormEngine\FieldControl;

use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Free single-field AI suggestion control (allowlisted fields only).
 */
final class T3AiTcaFree extends AbstractNode
{
    private const ALLOWED = [
        'pages' => ['seo_title', 'description', 'keywords', 'abstract'],
        'tt_content' => ['header', 'subheader', 'bodytext'],
    ];

    public function render(): array
    {
        $table = (string) ($this->data['tableName'] ?? '');
        $field = (string) ($this->data['fieldName'] ?? '');
        $allowed = self::ALLOWED[$table] ?? [];
        if ($field === '' || !in_array($field, $allowed, true)) {
            return [];
        }

        $pageId = (int) ($this->data['effectivePid'] ?? 0);
        if ($table === 'pages') {
            $pageId = (int) ($this->data['vanillaUid'] ?? $pageId);
        }

        $pageRenderer = GeneralUtility::makeInstance(PageRenderer::class);
        $pageRenderer->loadJavaScriptModule('@nitsan/nst3ai/tca-suggestions-free.js');

        return [
            'iconIdentifier' => 'actions-localize-nst3ai',
            'title' => 'T3AI Free suggestion',
            'linkAttributes' => [
                'class' => 't3ai-free-tca-suggest-btn btn btn-default',
                'data-page-id' => (string) $pageId,
                'data-table-name' => $table,
                'data-field-name' => $field,
                'href' => '#',
            ],
        ];
    }
}