<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Support;

use const JSON_THROW_ON_ERROR;

final class McpToolResponse
{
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

    public static function fromThrowable(\Throwable $throwable): string
    {
        $message = trim($throwable->getMessage());
        if ($message === '' || self::containsSecret($message)) {
            return self::error('Unexpected error while executing T3AI MCP tool.');
        }

        return self::error($message);
    }

    private static function containsSecret(string $message): bool
    {
        $lower = strtolower($message);

        return str_contains($lower, 'pixabay.com/api')
            || preg_match('/[?&](?:key|api[_-]?key|access[_-]?token)=/i', $message) === 1;
    }
}