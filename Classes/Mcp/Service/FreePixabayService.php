<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Service;

use NITSAN\NsT3Ai\Configuration\FreeExtensionSettings;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Resource\FolderInterface;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Free Pixabay uses the same search and fileadmin save as Premium Pixabay.
 * AI image generation and the other stock libraries stay on Premium.
 */
final class FreePixabayService
{
    /** Pixabay rejects fewer than 3 results per page. */
    private const PER_PAGE_MIN = 3;

    private const PER_PAGE_MAX = 10;

    private const FOLDER = 'nst3ai';

    private const MODULE_ID = 'nitsan_nst3ai';

    public function __construct(
        private readonly FreeExtensionSettings $extensionSettings,
        private readonly RequestFactory $requestFactory,
        private readonly StorageRepository $storageRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function search(string $query, int $page = 1, int $perPage = self::PER_PAGE_MIN): array
    {
        $this->assertBackendUserCanUsePixabay();
        $query = trim($query);
        if ($query === '') {
            throw new \InvalidArgumentException('Enter a Pixabay search term.');
        }
        $accessKey = $this->accessKey();
        if ($accessKey === '') {
            throw new \RuntimeException('Add a Pixabay API key under AI Universe → AI Features → Media (images) → Pixabay before searching.');
        }
        $page = max(1, $page);
        // Same floor as Premium: Pixabay rejects per_page < 3.
        $perPage = max(self::PER_PAGE_MIN, min(self::PER_PAGE_MAX, $perPage > 0 ? $perPage : self::PER_PAGE_MIN));
        $url = 'https://pixabay.com/api/?' . http_build_query([
            'key' => $accessKey,
            'q' => $this->limitQuery($query),
            'per_page' => $perPage,
            'image_type' => 'photo',
            'safesearch' => 'true',
            'page' => $page,
        ]);
        try {
            $response = $this->requestFactory->request($url, 'GET', [
                'timeout' => 15,
            ]);
        } catch (\Throwable $throwable) {
            // Guzzle 4xx/transport errors include the full request URI, which carries the API key.
            if ($this->isRateLimited($throwable)) {
                throw new \RuntimeException('Pixabay rate limit reached. Wait a moment and try again.');
            }
            throw new \RuntimeException(
                'Pixabay search failed. Check the API key under AI Universe → AI Features → Media (images) → Pixabay.'
            );
        }
        $payload = json_decode($response->getBody()->getContents(), true);
        $hits = is_array($payload) ? ($payload['hits'] ?? []) : [];
        if (!is_array($hits) || $hits === []) {
            throw new \RuntimeException('Pixabay returned no image for that search.');
        }
        $images = [];
        foreach ($hits as $hit) {
            if (!is_array($hit)) {
                continue;
            }
            $previewUrl = trim((string) ($hit['previewURL'] ?? ''));
            $webformatUrl = trim((string) ($hit['webformatURL'] ?? ''));
            $largeUrl = trim((string) ($hit['largeImageURL'] ?? ''));
            $imageUrl = $largeUrl !== '' ? $largeUrl : $webformatUrl;
            if ($imageUrl === '') {
                continue;
            }
            $fallbackUrl = '';
            if ($webformatUrl !== '' && $webformatUrl !== $imageUrl) {
                $fallbackUrl = $webformatUrl;
            }
            $images[] = [
                'url' => $imageUrl,
                'fallbackUrl' => $fallbackUrl,
                'previewUrl' => $previewUrl !== '' ? $previewUrl : ($webformatUrl !== '' ? $webformatUrl : $imageUrl),
                'pageUrl' => trim((string) ($hit['pageURL'] ?? '')),
                'tags' => trim((string) ($hit['tags'] ?? $query)),
                'user' => trim((string) ($hit['user'] ?? '')),
            ];
        }
        if ($images === []) {
            throw new \RuntimeException('Pixabay returned no image for that search.');
        }
        $totalHits = (int) ($payload['totalHits'] ?? 0);
        $nextPage = ($page * $perPage) < $totalHits ? $page + 1 : null;

        return [
            'query' => $query,
            'page' => $page,
            'perPage' => $perPage,
            'nextPage' => $nextPage,
            'images' => $images,
            'source' => 'pixabay',
            'edition' => 'free',
            'note' => 'Same Pixabay search as Premium. Save a photo into fileadmin/nst3ai. AI image generation and other stock libraries need T3AI Premium.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function save(string $imageUrl, string $query, string $tags = '', string $fallbackUrl = ''): array
    {
        $this->assertBackendUserCanUsePixabay();
        $candidates = [];
        foreach ([$imageUrl, $fallbackUrl] as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '' || in_array($candidate, $candidates, true)) {
                continue;
            }
            $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));
            $host = strtolower((string) parse_url($candidate, PHP_URL_HOST));
            if ($scheme !== 'https' || !$this->isAllowedPixabayHost($host)) {
                continue;
            }
            $candidates[] = $candidate;
        }
        if ($candidates === []) {
            throw new \InvalidArgumentException('Choose a Pixabay photo to save.');
        }

        $bytes = '';
        $usedUrl = '';
        $lastError = null;
        foreach ($candidates as $candidate) {
            try {
                $bytes = $this->downloadImageBytes($candidate);
                if ($bytes !== '') {
                    $usedUrl = $candidate;
                    break;
                }
            } catch (\Throwable $throwable) {
                $lastError = $throwable;
            }
        }
        if ($bytes === '' || $usedUrl === '') {
            if ($lastError !== null && $this->isRateLimited($lastError)) {
                throw new \RuntimeException(
                    'Pixabay rate limit reached while downloading. Wait a moment and try Save again, or search again and pick another photo.'
                );
            }
            throw new \RuntimeException('The Pixabay photo could not be downloaded. Try another photo or wait and retry.');
        }

        $extension = $this->extensionFor($usedUrl, $bytes);
        $temporaryFile = GeneralUtility::tempnam('t3ai-pixabay');
        GeneralUtility::writeFileToTypo3tempDir($temporaryFile, $bytes);
        $storage = $this->storageRepository->getDefaultStorage();
        if ($storage === null) {
            throw new \RuntimeException('No file storage is available.');
        }
        $folder = $this->assertCanWritePixabayFolder($storage);
        $fileName = 'pixabay-' . date('YmdHis') . '-' . substr(sha1($usedUrl), 0, 6) . '.' . $extension;
        $file = $storage->addFile($temporaryFile, $folder, $fileName);
        $label = trim($tags) !== '' ? trim($tags) : trim($query);
        $metaData = $file->getMetaData();
        $metaData->offsetSet('title', $label);
        $metaData->offsetSet('alternative', $label);
        $metaData->offsetSet('description', trim($query));
        $metaData->save();

        return [
            'fileUid' => $file->getUid(),
            'fileName' => $file->getName(),
            'publicUrl' => (string) $file->getPublicUrl(),
            'folder' => self::FOLDER,
            'source' => 'pixabay',
        ];
    }

    private function assertBackendUserCanUsePixabay(): BackendUserAuthentication
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \RuntimeException('A backend user is required for Pixabay.');
        }
        if ($backendUser->isAdmin()) {
            return $backendUser;
        }
        if (!$backendUser->check('modules', self::MODULE_ID)) {
            throw new \RuntimeException('Missing access to the T3AI Free module for Pixabay.');
        }

        return $backendUser;
    }

    private function assertCanWritePixabayFolder(ResourceStorage $storage): FolderInterface
    {
        $root = $storage->getRootLevelFolder();
        if (!$storage->hasFolder(self::FOLDER)) {
            if (!$storage->checkUserActionPermission('addFolder', $root)) {
                throw new \RuntimeException('Missing permission to create fileadmin/nst3ai.');
            }
            $storage->createFolder(self::FOLDER);
        }
        $folder = $storage->getFolder(self::FOLDER);
        if (!$storage->checkUserActionPermission('addFile', $folder)) {
            throw new \RuntimeException('Missing permission to add files in fileadmin/nst3ai.');
        }

        return $folder;
    }

    private function downloadImageBytes(string $imageUrl): string
    {
        try {
            $response = $this->requestFactory->request($imageUrl, 'GET', [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (compatible; TYPO3-NS-T3AI/1.0)',
                    'Accept' => 'image/*,*/*;q=0.8',
                    'Referer' => 'https://pixabay.com/',
                ],
                'allow_redirects' => [
                    'max' => 5,
                    'strict' => false,
                    'referer' => true,
                    'on_redirect' => static function ($request, $response, $uri): void {
                        $host = strtolower(rtrim((string) $uri->getHost(), '.'));
                        if ($host !== 'pixabay.com' && !str_ends_with($host, '.pixabay.com')) {
                            throw new \RuntimeException('Blocked redirect away from Pixabay.');
                        }
                    },
                ],
                'timeout' => 30,
            ]);
            if ($response->getStatusCode() === 200) {
                $body = $response->getBody()->getContents();
                if ($body !== '') {
                    return $body;
                }
            }
        } catch (\Throwable $throwable) {
            if ($this->isRateLimited($throwable)) {
                throw $throwable;
            }
        }

        return '';
    }

    private function isAllowedPixabayHost(string $host): bool
    {
        $host = strtolower(rtrim($host, '.'));

        return $host === 'pixabay.com' || str_ends_with($host, '.pixabay.com');
    }

    private function isRateLimited(\Throwable $throwable): bool
    {
        $message = $throwable->getMessage();

        return str_contains($message, '429')
            || str_contains(strtolower($message), 'too many requests')
            || str_contains(strtolower($message), 'rate limit');
    }

    private function extensionFor(string $imageUrl, string $bytes): string
    {
        $detected = strtolower((string) pathinfo((string) parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (in_array($detected, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return $detected === 'jpeg' ? 'jpg' : $detected;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        return match ($mime) {
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }

    private function limitQuery(string $query): string
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
        if (mb_strlen($query) <= 100) {
            return $query;
        }
        $truncated = mb_substr($query, 0, 100);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false && $lastSpace > 50) {
            return rtrim(mb_substr($truncated, 0, $lastSpace));
        }

        return rtrim($truncated);
    }

    private function accessKey(): string
    {
        return $this->extensionSettings->value('pixabayAccessKey');
    }
}
