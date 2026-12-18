<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Ai;

use NITSAN\NsT3AF\Prompt\AiPromptRepository;

/**
 * Merges built-in RTE prompt groups from code with custom rows in tx_nst3af_ai_prompt.
 */
final class RtePromptResolver
{
    private const EXTENSION_KEY = 'ns_t3ai';

    public function __construct(
        private readonly RtePromptContractRegistry $registry,
        private readonly AiPromptRepository $aiPromptRepository,
    ) {}

    /**
     * @return list<array{
     *   groupId: string,
     *   title: string,
     *   excludeFromMainDropdown: bool,
     *   isLanguageCommand: bool,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }>
     */
    public function getBuiltinGroups(): array
    {
        return $this->buildGroupsFromRegistry();
    }

    /**
     * @return list<array{
     *   groupId: string,
     *   title: string,
     *   excludeFromMainDropdown: bool,
     *   isLanguageCommand: bool,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }>
     */
    public function getAllGroups(): array
    {
        return $this->mergeCustomRows($this->buildGroupsFromRegistry());
    }

    /**
     * Groups shown in the main RTE Copilot dropdown (excludes translate group).
     *
     * @return list<array{
     *   groupId: string,
     *   title: string,
     *   excludeFromMainDropdown: bool,
     *   isLanguageCommand: bool,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }>
     */
    public function getMainDropdownGroups(): array
    {
        return array_values(array_filter(
            $this->getAllGroups(),
            static fn(array $group): bool => !($group['excludeFromMainDropdown'] ?? false)
                && !($group['isLanguageCommand'] ?? false),
        ));
    }

    /**
     * @return list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     */
    public function getTranslateCommands(): array
    {
        foreach ($this->getAllGroups() as $group) {
            if (($group['groupId'] ?? '') === 'content_translate') {
                return $group['commands'] ?? [];
            }
        }

        return [];
    }

    /**
     * Custom language command groups (scopes not defined in the built-in registry).
     *
     * @return list<array{
     *   groupId: string,
     *   title: string,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }>
     */
    public function getCustomLanguageCommandGroups(): array
    {
        $builtinGroupIds = $this->registry->getGroupIds();
        $groups = [];
        foreach ($this->getAllGroups() as $group) {
            if (in_array($group['groupId'], $builtinGroupIds, true)) {
                continue;
            }
            $groups[] = [
                'groupId' => $group['groupId'],
                'title' => $group['title'],
                'commands' => $group['commands'],
            ];
        }

        return $groups;
    }

    public function resolveCommandText(
        string $groupId,
        string $commandId,
        ?string $explicitText = null,
        ?string $promptTitle = null,
        int $storagePid = 0,
    ): string {
        if ($explicitText !== null && trim($explicitText) !== '') {
            return $explicitText;
        }

        $promptType = $this->registry->buildPromptType($groupId, $commandId);
        if ($promptTitle !== null && trim($promptTitle) !== '') {
            $dbText = $this->aiPromptRepository->findRtePromptTextByTypeAndTitle(
                self::EXTENSION_KEY,
                $promptType,
                trim($promptTitle),
                $storagePid,
            );
            if ($dbText !== null && $dbText !== '') {
                return $dbText;
            }
        }

        $latestCustom = $this->aiPromptRepository->findLatestRtePromptText(
            self::EXTENSION_KEY,
            $promptType,
            $storagePid,
        );
        if ($latestCustom !== null && $latestCustom !== '') {
            return $latestCustom;
        }

        if ($this->registry->has($promptType)) {
            return $this->registry->getDefaultText($promptType);
        }

        return '';
    }

    /**
     * @return list<array{
     *   groupId: string,
     *   title: string,
     *   excludeFromMainDropdown: bool,
     *   isLanguageCommand: bool,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }>
     */
    private function buildGroupsFromRegistry(): array
    {
        $groups = [];
        foreach ($this->registry->getGroupIds() as $groupId) {
            $meta = $this->registry->getGroupMeta($groupId);
            if ($meta === null) {
                continue;
            }
            $commands = [];
            foreach ($this->registry->getCommandIdsForGroup($groupId) as $commandId) {
                $commands[] = $this->buildBuiltinCommandRow($groupId, $commandId);
            }
            $groups[] = [
                'groupId' => $groupId,
                'title' => $meta['title'],
                'excludeFromMainDropdown' => $meta['excludeFromMainDropdown'],
                'isLanguageCommand' => $meta['isLanguageCommand'],
                'commands' => $commands,
            ];
        }

        return $groups;
    }

    /**
     * @param list<array{
     *   groupId: string,
     *   title: string,
     *   excludeFromMainDropdown: bool,
     *   isLanguageCommand: bool,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }> $groups
     * @return list<array{
     *   groupId: string,
     *   title: string,
     *   excludeFromMainDropdown: bool,
     *   isLanguageCommand: bool,
     *   commands: list<array{commandId: string, title: string, prompt: string, isBuiltin: bool}>
     * }>
     */
    private function mergeCustomRows(array $groups): array
    {
        $groupIndex = [];
        foreach ($groups as $index => $group) {
            $groupIndex[$group['groupId']] = $index;
        }

        foreach ($this->fetchCustomRowsFromDatabase() as $row) {
            [$groupId, $commandId] = $this->registry->parsePromptType((string) $row['prompt_type']);
            if ($groupId === '' || $commandId === '') {
                continue;
            }

            $commandRow = [
                'commandId' => $commandId,
                'title' => (string) $row['prompt_title'],
                'prompt' => (string) $row['prompt_text'],
                'isBuiltin' => false,
            ];

            if (!isset($groupIndex[$groupId])) {
                $groups[] = [
                    'groupId' => $groupId,
                    'title' => $this->humanizeGroupId($groupId),
                    'excludeFromMainDropdown' => true,
                    'isLanguageCommand' => true,
                    'commands' => [$commandRow],
                ];
                $groupIndex[$groupId] = count($groups) - 1;
                continue;
            }

            $index = $groupIndex[$groupId];
            $replaced = false;
            foreach ($groups[$index]['commands'] as $commandIndex => $existing) {
                if ($existing['commandId'] === $commandId) {
                    $groups[$index]['commands'][$commandIndex] = $commandRow;
                    $replaced = true;
                    break;
                }
            }
            if (!$replaced) {
                $groups[$index]['commands'][] = $commandRow;
            }
        }

        return $groups;
    }

    /**
     * @return array{commandId: string, title: string, prompt: string, isBuiltin: bool}
     */
    private function buildBuiltinCommandRow(string $groupId, string $commandId): array
    {
        $promptType = $this->registry->buildPromptType($groupId, $commandId);

        return [
            'commandId' => $commandId,
            'title' => $this->registry->getLabel($promptType),
            'prompt' => $this->registry->getDefaultText($promptType),
            'isBuiltin' => true,
        ];
    }

    /**
     * @return list<array{
     *   uid: int,
     *   prompt_title: string,
     *   prompt_text: string,
     *   prompt_type: string,
     *   scope: string,
     *   is_default: int
     * }>
     */
    private function fetchCustomRowsFromDatabase(): array
    {
        if (!$this->aiPromptRepository->isTableRegistered()) {
            return [];
        }

        return $this->aiPromptRepository->findRteRows(self::EXTENSION_KEY, 0, true);
    }

    private function humanizeGroupId(string $groupId): string
    {
        return ucwords(str_replace('_', ' ', $groupId));
    }
}
