<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Support;

use const JSON_THROW_ON_ERROR;

final class McpToolResponse
{
    private const GENERIC_ERROR = 'Unexpected error while executing T3AI MCP tool.';

    /**
     * Fixed messages thrown by the Free services that editors and the agent may see.
     *
     * @var list<string>
     */
    private const PUBLIC_MESSAGES = [
        // FreePixabayService
        'Enter a Pixabay search term.',
        'Add a Pixabay API key under AI Universe → AI Features → Media (images) → Pixabay before searching.',
        'Pixabay rate limit reached. Wait a moment and try again.',
        'Pixabay search failed. Check the API key under AI Universe → AI Features → Media (images) → Pixabay.',
        'Pixabay returned no image for that search.',
        'Choose a Pixabay photo to save.',
        'Pixabay rate limit reached while downloading. Wait a moment and try Save again, or search again and pick another photo.',
        'The Pixabay photo could not be downloaded. Try another photo or wait and retry.',
        'No file storage is available.',
        'A backend user is required for Pixabay.',
        'Missing access to the T3AI Free module for Pixabay.',
        'Missing permission to create fileadmin/nst3ai.',
        'Missing permission to add files in fileadmin/nst3ai.',
        // FreeSeoAgentService
        'pageId must be a positive page uid.',
        'No Free SEO fields to apply (metaTitle, metaDescription, keywords).',
        'A backend user is required to read Free SEO fields.',
        'Missing page view permission for Free SEO.',
        'Page has no title/description content for Free SEO generation.',
        'A backend user is required to save Free SEO fields.',
        'Missing page edit permission for Free SEO.',
        'Missing access to the T3AI Free module for SEO.',
        // T3AiCompletionGateway
        'AI Foundation returned an empty response. Configure and test a provider in AI Foundation.',
    ];

    /**
     * Fixed FreeSeoAgentService messages that contain only page uids / language ids.
     *
     * @var list<string>
     */
    private const PUBLIC_MESSAGE_PATTERNS = [
        '/^Page \\d+ was not found\\.$/',
        '/^No pages translation for page \\d+ in language -?\\d+\\.$/',
    ];

    /**
     * @param array<string, mixed> $data
     */
    public static function success(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    public static function error(string $message): string
    {
        return json_encode(['error' => $message], JSON_THROW_ON_ERROR);
    }

    /**
     * Returns only allow-listed Free validation/permission messages.
     * Any other exception text (paths, SQL, FAL, provider or HTTP client errors) is replaced
     * by a generic message so internal details are not exposed to the MCP client.
     */
    public static function fromThrowable(\Throwable $throwable): string
    {
        $message = trim($throwable->getMessage());
        if (self::isPublicMessage($message)) {
            return self::error($message);
        }

        return self::error(self::GENERIC_ERROR);
    }

    private static function isPublicMessage(string $message): bool
    {
        if (in_array($message, self::PUBLIC_MESSAGES, true)) {
            return true;
        }
        foreach (self::PUBLIC_MESSAGE_PATTERNS as $pattern) {
            if (preg_match($pattern, $message) === 1) {
                return true;
            }
        }

        return false;
    }
}
