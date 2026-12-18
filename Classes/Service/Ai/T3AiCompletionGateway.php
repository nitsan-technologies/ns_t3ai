<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Ai;

use NITSAN\NsT3AF\Api\AiOptions;
use NITSAN\NsT3AF\Api\AiServiceInterface;
use NITSAN\NsT3AF\Credits\CreditsProviderIdentifier;
use NITSAN\NsT3AF\Credits\Service\CreditModeResolver;
use NITSAN\NsT3AF\Domain\Repository\ProviderRepositoryInterface;
use NITSAN\NsT3Ai\Configuration\FreeExtensionSettings;

/**
 * Free slim façade over {@see AiServiceInterface}.
 *
 * When AF T3Planet Credits mode is active, Free routes via {@see CreditsProviderIdentifier}
 * so usage appears in AF Credits / AI Usage UI as extensionKey {@see self::EXTENSION_KEY}.
 * Free does not ship its own Credits screen (credits.ui stays forbidden).
 */
final class T3AiCompletionGateway
{
    private const EXTENSION_KEY = 'ns_t3ai';

    public function __construct(
        private readonly AiServiceInterface $aiService,
        private readonly CreditModeResolver $creditModeResolver,
        private readonly FreeExtensionSettings $extensionSettings,
        private readonly ProviderRepositoryInterface $providerRepository,
    ) {}

    /**
     * True when Free SEO can call AF (T3Planet Credits or at least one BYO provider).
     */
    public function isReadyForSeo(): bool
    {
        try {
            if ($this->creditModeResolver->isActive()) {
                return true;
            }
            if ($this->providerRepository->findDefault() !== null) {
                return true;
            }

            return $this->providerRepository->findAll() !== [];
        } catch (\Throwable) {
            return false;
        }
    }

    public function completeUserPrompt(
        string $userPrompt,
        string $featureKey,
        string $requestSource = 'backend_module',
        ?string $featureLabel = null,
    ): string {
        $options = new AiOptions(
            providerIdentifier: $this->resolveProviderIdentifier($featureKey),
            extensionKey: self::EXTENSION_KEY,
            featureKey: $featureKey,
            featureLabel: $featureLabel,
            requestSource: $requestSource,
            extra: [
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ],
        );

        $content = trim($this->aiService->complete($userPrompt, $options)->content);
        if ($content === '') {
            throw new \RuntimeException(
                'AI Foundation returned an empty response. Configure and test a provider in AI Foundation.',
                1737050005,
            );
        }

        return $content;
    }

    private function resolveProviderIdentifier(string $featureKey): ?string
    {
        if ($this->creditModeResolver->isActive()) {
            return CreditsProviderIdentifier::IDENTIFIER;
        }

        $area = T3AiFeatureArea::fromFeatureKey($featureKey);
        if ($area === null) {
            return null;
        }

        $value = $this->extensionSettings->value($area->extConfFieldName(), 'default');
        if ($value === '' || strtolower($value) === 'default') {
            return null;
        }

        return $value;
    }
}
