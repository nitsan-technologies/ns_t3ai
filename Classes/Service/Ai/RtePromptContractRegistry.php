<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Ai;

/**
 * Built-in RTE Copilot prompt contracts (grouped dropdown commands).
 *
 * @phpstan-type RteGroupMeta array{
 *     title: string,
 *     excludeFromMainDropdown: bool,
 *     isLanguageCommand: bool
 * }
 * @phpstan-type RtePromptContract array{
 *     groupId: string,
 *     commandId: string,
 *     label: string,
 *     defaultText: string,
 *     requiredVariables: list<string>
 * }
 */
final class RtePromptContractRegistry
{
    /**
     * @var array<string, RteGroupMeta>
     */
    private const GROUPS = [
        'optimize_content' => [
            'title' => 'Optimize Content',
            'excludeFromMainDropdown' => false,
            'isLanguageCommand' => false,
        ],
        'adjust_content' => [
            'title' => 'Adjust Content',
            'excludeFromMainDropdown' => false,
            'isLanguageCommand' => false,
        ],
        'tone_of_content' => [
            'title' => 'Tone of Content',
            'excludeFromMainDropdown' => false,
            'isLanguageCommand' => false,
        ],
        'content_translate' => [
            'title' => 'Content translate',
            'excludeFromMainDropdown' => true,
            'isLanguageCommand' => true,
        ],
    ];

    /**
     * @var array<string, RtePromptContract>
     */
    private const CONTRACTS = [
        'optimize_content.improve_content' => [
            'groupId' => 'optimize_content',
            'commandId' => 'improve_content',
            'label' => 'Improve Content',
            'defaultText' => 'Enhance the quality and effectiveness of the content provided. Focus on clarity, engagement, and overall readability. don\'t include breakdown or suggestion text just modify the [Content]',
            'requiredVariables' => ['Content'],
        ],
        'optimize_content.shorten_content' => [
            'groupId' => 'optimize_content',
            'commandId' => 'shorten_content',
            'label' => 'Shorten Content',
            'defaultText' => 'Condense the provided content while maintaining its core message and key points. Please review and shorten the following content [Content]',
            'requiredVariables' => ['Content'],
        ],
        'optimize_content.expand_content' => [
            'groupId' => 'optimize_content',
            'commandId' => 'expand_content',
            'label' => 'Expand Content',
            'defaultText' => 'Enhance and elaborate on the provided content, adding depth and additional information while maintaining clarity and engagement. Please review and expand the following content. don\'t include in revert share the output only.  [Content]',
            'requiredVariables' => ['Content'],
        ],
        'optimize_content.simplify_language' => [
            'groupId' => 'optimize_content',
            'commandId' => 'simplify_language',
            'label' => 'Simplify Language',
            'defaultText' => 'Clarify and streamline the language used to enhance understanding and accessibility. Please review and simplify the following content [Content]',
            'requiredVariables' => ['Content'],
        ],
        'optimize_content.spelling_grammar' => [
            'groupId' => 'optimize_content',
            'commandId' => 'spelling_grammar',
            'label' => 'Spelling & Grammar',
            'defaultText' => 'Ensure the text in the content field is free of grammatical errors. Please review and correct any issues found in the following content and Just give me the text output no revert! [Content]',
            'requiredVariables' => ['Content'],
        ],
        'adjust_content.summarize' => [
            'groupId' => 'adjust_content',
            'commandId' => 'summarize',
            'label' => 'Summarize',
            'defaultText' => 'Please review and summarize the following content and do not write any instructions or suggestions just give output text only. [Content]',
            'requiredVariables' => ['Content'],
        ],
        'adjust_content.rewrite' => [
            'groupId' => 'adjust_content',
            'commandId' => 'rewrite',
            'label' => 'Rewrite',
            'defaultText' => 'Revise and refine the provided content to enhance clarity, coherence, and overall quality. Please review and rewrite the following content and do not write any instructions or suggestions just give output text only. [Content]',
            'requiredVariables' => ['Content'],
        ],
        'adjust_content.bulletize' => [
            'groupId' => 'adjust_content',
            'commandId' => 'bulletize',
            'label' => 'Bulletize',
            'defaultText' => 'Transform the following text into a bullet-pointed list and do not write any instructions or suggestions just give output text only. [Content]',
            'requiredVariables' => ['Content'],
        ],
        'tone_of_content.business' => [
            'groupId' => 'tone_of_content',
            'commandId' => 'business',
            'label' => 'Business',
            'defaultText' => 'Transform given content into a professional business tone. do not add any suggestions or notes give it in the same format no bullets nothing, [Content]',
            'requiredVariables' => ['Content'],
        ],
        'tone_of_content.legal' => [
            'groupId' => 'tone_of_content',
            'commandId' => 'legal',
            'label' => 'Legal',
            'defaultText' => 'Transform given content into a Legal tone. do not add any suggestions or notes give it in the same format no bullets nothing, [Content]',
            'requiredVariables' => ['Content'],
        ],
        'tone_of_content.journal' => [
            'groupId' => 'tone_of_content',
            'commandId' => 'journal',
            'label' => 'Journal',
            'defaultText' => 'Transform given content into a Journal tone. do not add any suggestions or notes give it in the same format no bullets nothing, [Content]',
            'requiredVariables' => ['Content'],
        ],
        'tone_of_content.friendly' => [
            'groupId' => 'tone_of_content',
            'commandId' => 'friendly',
            'label' => 'Friendly',
            'defaultText' => 'Transform given content into a Friendly tone. do not add any suggestions or notes give it in the same format no bullets nothing, [Content]',
            'requiredVariables' => ['Content'],
        ],
        'tone_of_content.poetic' => [
            'groupId' => 'tone_of_content',
            'commandId' => 'poetic',
            'label' => 'Poetic',
            'defaultText' => 'Transform given content into a Poetic tone. do not add any suggestions or notes give it in the same format no bullets nothing, [Content]',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.german' => [
            'groupId' => 'content_translate',
            'commandId' => 'german',
            'label' => 'German',
            'defaultText' => 'Translate the following sentence from the given text to German [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.english' => [
            'groupId' => 'content_translate',
            'commandId' => 'english',
            'label' => 'English',
            'defaultText' => 'Translate the following sentence from the given text to English [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.spanish' => [
            'groupId' => 'content_translate',
            'commandId' => 'spanish',
            'label' => 'Spanish',
            'defaultText' => 'Translate the following sentence from the given text to Spanish [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.portuguese' => [
            'groupId' => 'content_translate',
            'commandId' => 'portuguese',
            'label' => 'Portuguese',
            'defaultText' => 'Translate the following sentence from the given text to Portuguese [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.french' => [
            'groupId' => 'content_translate',
            'commandId' => 'french',
            'label' => 'French',
            'defaultText' => 'Translate the following sentence from the given text to French [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.arabic' => [
            'groupId' => 'content_translate',
            'commandId' => 'arabic',
            'label' => 'Arabic',
            'defaultText' => 'Translate the following sentence from the given text to Arabic [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
        'content_translate.hindi' => [
            'groupId' => 'content_translate',
            'commandId' => 'hindi',
            'label' => 'Hindi',
            'defaultText' => 'Translate the following sentence from the given text to Hindi [Content] just translate the text actual no any other text, suggestion or breakdown nothing',
            'requiredVariables' => ['Content'],
        ],
    ];

    /**
     * @return list<string>
     */
    public function getGroupIds(): array
    {
        return array_keys(self::GROUPS);
    }

    /**
     * @return RteGroupMeta|null
     */
    public function getGroupMeta(string $groupId): ?array
    {
        return self::GROUPS[$groupId] ?? null;
    }

    /**
     * @return list<string>
     */
    public function getPromptTypes(): array
    {
        return array_keys(self::CONTRACTS);
    }

    public function has(string $promptType): bool
    {
        return isset(self::CONTRACTS[$promptType]);
    }

    public function buildPromptType(string $groupId, string $commandId): string
    {
        return $groupId . '.' . $commandId;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function parsePromptType(string $promptType): array
    {
        $parts = explode('.', $promptType, 2);
        if (count($parts) !== 2) {
            return ['', ''];
        }

        return [$parts[0], $parts[1]];
    }

    /**
     * @return list<string>
     */
    public function getCommandIdsForGroup(string $groupId): array
    {
        $commandIds = [];
        foreach (self::CONTRACTS as $promptType => $contract) {
            if ($contract['groupId'] === $groupId) {
                $commandIds[] = $contract['commandId'];
            }
        }

        return $commandIds;
    }

    /**
     * @return list<string>
     */
    public function getPromptTypesForScope(string $scope): array
    {
        $types = [];
        foreach (self::CONTRACTS as $promptType => $contract) {
            if ($contract['groupId'] === $scope) {
                $types[] = $promptType;
            }
        }

        return $types;
    }

    public function getDefaultText(string $promptType): string
    {
        return self::CONTRACTS[$promptType]['defaultText'] ?? '';
    }

    public function getLabel(string $promptType): string
    {
        return self::CONTRACTS[$promptType]['label'] ?? '';
    }

    /**
     * @return list<string>
     */
    public function getRequiredVariables(string $promptType): array
    {
        return self::CONTRACTS[$promptType]['requiredVariables'] ?? [];
    }

    public function getScope(string $promptType): string
    {
        return self::CONTRACTS[$promptType]['groupId'] ?? '';
    }

    public function textContainsRequiredVariables(string $promptType, string $promptText): bool
    {
        foreach ($this->getRequiredVariables($promptType) as $variable) {
            if (!str_contains($promptText, '[' . $variable . ']')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{uid:int,prompt_type:string,scope:string,prompt_title:string,prompt_text:string}>
     */
    public function getCatalogRowsForScope(string $scope): array
    {
        $rows = [];
        $uid = -1;
        foreach ($this->getPromptTypesForScope($scope) as $promptType) {
            $rows[] = [
                'uid' => $uid,
                'prompt_type' => $promptType,
                'scope' => $scope,
                'prompt_title' => $this->getLabel($promptType),
                'prompt_text' => $this->getDefaultText($promptType),
            ];
            $uid--;
        }

        return $rows;
    }
}
