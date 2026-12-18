<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Helper;

class NsExtensionConfiguration
{
    protected array $openAiPromptPrefixPageTitle = [
        'Professional' => 'Act as an SEO expert and write five an optimized title tag for a web page about [Content]',
        'Optimized' => 'Act as an SEO expert and write five an optimized title tag for a web page about [Content]; the title tag should not exceed 60 characters in length',
        'Catchy' => 'Act as an SEO expert and write five an optimized and catchy with user friendly tone title tag for a web page about [Content] the title tag should not exceed 60 characters in length',
    ];

    protected array $openAiPromptPrefixDescription = [
        'Professional' => 'Act as an SEO expert and write five meta descriptions for a web page about [Content]',
        'Optimized' => 'Act as an SEO expert and write five meta descriptions under 160 characters for a web page about [Content]',
        'Catchy' => 'Act as an SEO expert and write five catchy meta descriptions for a web page about [Content]',
    ];

    protected array $openAiPromptPrefixKeywords = [
        'Professional' => 'Act as an SEO expert and write five comma-separated keyword sets for a web page about [Content]',
        'Focused' => 'Act as an SEO expert and write five focused keyword sets for a web page about [Content]',
    ];

    public function getPageTitlePrompts(): array
    {
        return $this->openAiPromptPrefixPageTitle;
    }

    public function getDescriptionPrompts(): array
    {
        return $this->openAiPromptPrefixDescription;
    }

    public function getKeywordsPrompts(): array
    {
        return $this->openAiPromptPrefixKeywords;
    }
}