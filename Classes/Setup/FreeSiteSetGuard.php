<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Setup;

use TYPO3\CMS\Core\Core\Environment;

/**
 * Free does not ship the Pro site set nitsan/ns-t3ai-crawlers.
 * Drop that dependency from local site configs so Sites stays valid.
 */
final class FreeSiteSetGuard
{
    private const SET_NAME = 'nitsan/ns-t3ai-crawlers';

    public static function dropCrawlersSet(): void
    {
        foreach (self::siteDirectories() as $directory) {
            $files = glob($directory . '/*/config.yaml') ?: [];
            foreach ($files as $file) {
                if (!is_file($file) || !is_writable($file)) {
                    continue;
                }
                $raw = (string) file_get_contents($file);
                if (!str_contains($raw, self::SET_NAME)) {
                    continue;
                }
                $next = (string) preg_replace(
                    '/^[ \t]*-[ \t]*[\'"]?' . preg_quote(self::SET_NAME, '/') . '[\'"]?[ \t]*\r?\n/m',
                    '',
                    $raw
                );
                if ($next !== '' && $next !== $raw) {
                    file_put_contents($file, $next);
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function siteDirectories(): array
    {
        $directories = [];
        if (class_exists(Environment::class)) {
            $directories[] = Environment::getConfigPath() . '/sites';
            $directories[] = Environment::getPublicPath() . '/typo3conf/sites';
        }
        $unique = [];
        foreach ($directories as $directory) {
            $directory = rtrim($directory, '/');
            if ($directory !== '' && is_dir($directory)) {
                $unique[$directory] = $directory;
            }
        }

        return array_values($unique);
    }
}