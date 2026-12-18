<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Ai;

/**
 * Built-in RTE command groups for Free (no translator, no Pro prompt DB).
 */
final class FreeRtePromptRegistry
{
    /**
     * @return list<array{title: string, commands: list<array{title: string, prompt: string}>}>
     */
    public function getMainDropdownGroups(): array
    {
        return [
            [
                'title' => 'Improve',
                'commands' => [
                    ['title' => 'Improve writing', 'prompt' => 'Improve the following text for clarity and quality:\n\n'],
                    ['title' => 'Make shorter', 'prompt' => 'Make the following text shorter while keeping the meaning:\n\n'],
                    ['title' => 'Make longer', 'prompt' => 'Expand the following text with helpful detail:\n\n'],
                ],
            ],
            [
                'title' => 'Tone',
                'commands' => [
                    ['title' => 'More professional', 'prompt' => 'Rewrite the following text in a professional tone:\n\n'],
                    ['title' => 'More friendly', 'prompt' => 'Rewrite the following text in a friendly tone:\n\n'],
                ],
            ],
            [
                'title' => 'Summarize',
                'commands' => [
                    ['title' => 'Summarize', 'prompt' => 'Summarize the following text:\n\n'],
                ],
            ],
        ];
    }
}