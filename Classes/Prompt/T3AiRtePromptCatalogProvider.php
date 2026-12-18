<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Prompt;

use NITSAN\NsT3AF\Contract\PromptCatalogPolicyTrait;
use NITSAN\NsT3AF\Contract\PromptCatalogProviderInterface;
use NITSAN\NsT3AF\Contract\PromptCategoryDescriptor;
use NITSAN\NsT3AF\Prompt\AiPromptRepository;
use NITSAN\NsT3AF\Prompt\Support\PromptContractCatalogSupport;
use NITSAN\NsT3Ai\Service\Ai\RtePromptContractRegistry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

final class T3AiRtePromptCatalogProvider implements PromptCatalogProviderInterface
{
    use PromptCatalogPolicyTrait;

    /** @var array<string, string> */
    private const SCOPE_LABELS = [
        'optimize_content' => 'Optimize Content',
        'adjust_content' => 'Adjust Content',
        'tone_of_content' => 'Tone of Content',
        'content_translate' => 'Content translate',
    ];

    public function __construct(
        private readonly AiPromptRepository $aiPromptRepository,
        private readonly RtePromptContractRegistry $rtePromptContractRegistry,
    ) {}

    public function isAvailable(): bool
    {
        return ExtensionManagementUtility::isLoaded('ns_t3ai')
            && class_exists(RtePromptContractRegistry::class)
            && $this->aiPromptRepository->isTableRegistered();
    }

    public function getExtensionKey(): string
    {
        return 'ns_t3ai';
    }

    public function getCategories(int $storagePid = 0): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $rows = $this->getPromptRowsForCategory('rte', $storagePid);
        $descriptor = new PromptCategoryDescriptor(
            id: 'rte',
            title: 'RTE AI Prompts',
            extensionKey: 'ai_rte',
            description: 'Create and manage custom RTE Copilot prompts with the Prompt Manager.',
            manageLabel: 'Manage Prompts',
            sourceTable: AiPromptRepository::TABLE,
            readOnly: false,
            scope: 'rte',
        );
        $category = $descriptor->toArray();
        $category['promptCount'] = count($rows);
        $category['customPromptCount'] = count(array_filter($rows, static fn(array $row): bool => !($row['isBuiltin'] ?? false)));
        $category['scopeCount'] = count(self::SCOPE_LABELS);

        return [$category];
    }

    public function supportsCategory(string $categoryId): bool
    {
        return $categoryId === 'rte';
    }

    public function isReadOnlyCategory(string $categoryId): bool
    {
        return false;
    }

    public function resolveCategoryScope(string $categoryId): string
    {
        return 'rte';
    }

    public function getSourceTable(string $categoryId): string
    {
        return AiPromptRepository::TABLE;
    }

    public function buildUiCatalog(): array
    {
        return PromptContractCatalogSupport::buildUiCatalogFromRegistry(
            $this->rtePromptContractRegistry,
            self::SCOPE_LABELS,
        );
    }

    public function getPromptRowsForCategory(string $categoryId, int $storagePid = 0): array
    {
        if (!$this->supportsCategory($categoryId)) {
            return [];
        }

        $builtinRows = [];
        foreach ($this->rtePromptContractRegistry->getGroupIds() as $groupId) {
            $builtinRows = array_merge(
                $builtinRows,
                array_map(static fn(array $row): array => [
                    'uid' => (int) $row['uid'],
                    'source' => AiPromptRepository::TABLE,
                    'promptType' => (string) $row['prompt_type'],
                    'scope' => (string) $row['scope'],
                    'promptTitle' => (string) $row['prompt_title'],
                    'promptText' => (string) $row['prompt_text'],
                    'isBuiltin' => true,
                ], PromptContractCatalogSupport::getBuiltinPromptRowsForScope($this->rtePromptContractRegistry, $groupId)),
            );
        }

        $customRows = array_map(static fn(array $row): array => [
            'uid' => (int) $row['uid'],
            'source' => AiPromptRepository::TABLE,
            'promptType' => (string) $row['prompt_type'],
            'scope' => (string) $row['scope'],
            'promptTitle' => (string) $row['prompt_title'],
            'promptText' => (string) $row['prompt_text'],
            'isBuiltin' => false,
        ], $this->aiPromptRepository->findRteRows($this->getExtensionKey(), $storagePid, true));

        return array_merge($builtinRows, $customRows);
    }

    public function validateGlobalPrompt(string $categoryId, string $promptType, string $scope, string $promptText): ?string
    {
        if (!$this->rtePromptContractRegistry->has($promptType)) {
            return 'invalid_prompt_type';
        }

        $expectedScope = $this->rtePromptContractRegistry->getScope($promptType);
        if ($scope !== $expectedScope && $scope !== 'rte') {
            return 'scope_mismatch';
        }

        if (!$this->rtePromptContractRegistry->textContainsRequiredVariables($promptType, $promptText)) {
            return 'missing_required_variables';
        }

        return null;
    }
}
