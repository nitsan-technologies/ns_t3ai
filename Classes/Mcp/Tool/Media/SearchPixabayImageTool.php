<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Media;

use Mcp\Capability\Attribute\McpTool;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolIntent;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolSeverity;
use NITSAN\NsT3AF\Mcp\Contract\McpToolHandlerInterface;
use NITSAN\NsT3AF\Mcp\Enum\ToolSeverity;
use NITSAN\NsT3Ai\Mcp\Service\FreePixabayService;
use NITSAN\NsT3Ai\Mcp\Support\McpToolResponse;

#[McpToolIntent(
    verbs: ['search', 'find'],
    nouns: ['pixabay', 'pixabay image'],
    modules: ['web_layout', 'records'],
    summary: 'Search Pixabay and save a photo into fileadmin, the same way Premium Pixabay does.',
    examples: [
        'Search Pixabay for a lighthouse',
        'Find a Pixabay photo of a mountain and save it',
    ],
    category: 'media',
)]
#[McpToolSeverity(ToolSeverity::Write)]
final readonly class SearchPixabayImageTool implements McpToolHandlerInterface
{
    public function __construct(
        private FreePixabayService $pixabayService,
    ) {}

    #[McpTool(
        name: 't3ai_search_pixabay_image',
        description: 'Search Pixabay and save the first photo into fileadmin/nst3ai. AI image generation and other stock libraries require T3AI Premium.',
    )]
    public function execute(string $query): string
    {
        try {
            $found = $this->pixabayService->search($query);
            $first = $found['images'][0];
            $saved = $this->pixabayService->save(
                (string) $first['url'],
                $query,
                (string) ($first['tags'] ?? ''),
                (string) ($first['fallbackUrl'] ?? ''),
            );

            return McpToolResponse::success([
                'saved' => $saved,
                'images' => $found['images'],
                'source' => 'pixabay',
                'edition' => 'free',
                'note' => 'Saved the first Pixabay photo into fileadmin/nst3ai. AI image generation and other stock libraries need T3AI Premium.',
            ]);
        } catch (\InvalidArgumentException|\RuntimeException $throwable) {
            return McpToolResponse::fromThrowable($throwable);
        } catch (\Throwable) {
            return McpToolResponse::error(
                'Pixabay search failed. Check the API key under AI Universe → AI Features → Media (images) → Pixabay.'
            );
        }
    }
}