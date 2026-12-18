<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Ai;

use NITSAN\NsT3AF\Contract\FeatureProviderFormOptionsInterface;
use NITSAN\NsT3AF\Credits\CreditsProviderIdentifier;
use NITSAN\NsT3AF\Credits\Service\CreditModeResolver;
use NITSAN\NsT3AF\Domain\Model\Provider;
use NITSAN\NsT3AF\Domain\Repository\ProviderRepositoryInterface;
use NITSAN\NsT3AF\Provider\AdapterRegistry;
use NITSAN\NsT3AF\Service\SiteStorageContext;
use NITSAN\NsT3AF\Service\SiteStorageContextFactory;
use NITSAN\NsT3AF\Service\WizardProviderCatalog;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Provider dropdowns for the Free SEO and Content drawers.
 */
final class FreeFeatureProviderFormOptions implements FeatureProviderFormOptionsInterface
{
    /**
     * @var array<string, string>
     */
    private const SCOPE_TO_FIELD = [
        'seo' => 'defaultProviderForSeo',
        'content' => 'defaultProviderForContent',
    ];

    /**
     * @var list<string>
     */
    private const EXCLUDED_ADAPTER_TYPES = [
        'ns_t3aa.alttext_ai',
        'ns_t3aa.elevenlabs',
        'ns_t3ai.deepl_translate',
        'ns_t3ai.google_translate',
        'ns_t3ai.stability_ai',
        'ns_t3ai.midjourney',
    ];

    public function __construct(
        private readonly ProviderRepositoryInterface $providerRepository,
        private readonly AdapterRegistry $adapterRegistry,
        private readonly WizardProviderCatalog $wizardProviderCatalog,
        private readonly SiteStorageContext $siteStorageContext,
        private readonly CreditModeResolver $creditModeResolver,
    ) {}

    public function getExtensionKey(): string
    {
        return 'ns_t3ai';
    }

    public function getManagedFieldBindings(): array
    {
        $bindings = [];
        foreach (self::SCOPE_TO_FIELD as $scope => $field) {
            $bindings[] = ['scope' => $scope, 'field' => $field];
        }

        return $bindings;
    }

    public function buildProviderOptions(string $scope, string $fieldName, string $currentValue = 'default'): array
    {
        if ((self::SCOPE_TO_FIELD[$scope] ?? '') !== $fieldName) {
            return [];
        }

        $normalizedCurrent = strtolower(trim($currentValue));
        if ($normalizedCurrent === '') {
            $normalizedCurrent = 'default';
        }

        if ($this->creditModeResolver->isActive()) {
            return [[
                'label' => 'T3Planet Credits',
                'value' => CreditsProviderIdentifier::IDENTIFIER,
                'selected' => true,
                'adapterAvailable' => true,
                'unavailableMessage' => '',
            ]];
        }

        $siteProviders = $this->listProvidersForCurrentSite();
        $options = [[
            'label' => 'Default',
            'value' => 'default',
            'selected' => $normalizedCurrent === 'default',
            'adapterAvailable' => true,
        ]];

        foreach ($siteProviders as $provider) {
            if (!$this->isListed($provider)) {
                continue;
            }
            $adapterType = Provider::normalizeAdapterType($provider->adapterType);
            $adapterAvailable = $this->adapterRegistry->has($adapterType);
            $options[] = [
                'label' => $this->formatProviderSummary($provider),
                'value' => $provider->identifier,
                'selected' => $provider->identifier === $currentValue,
                'adapterAvailable' => $adapterAvailable,
                'unavailableMessage' => $adapterAvailable ? '' : 'This provider adapter is not installed.',
            ];
        }

        return $options;
    }

    public function providerOverrideHint(string $scope, string $fieldName): string
    {
        if ((self::SCOPE_TO_FIELD[$scope] ?? '') !== $fieldName) {
            return '';
        }

        return $scope === 'seo'
            ? 'Choose the AI provider for SEO title, description, and keywords.'
            : 'Choose the AI provider for RTE writing and field suggestions.';
    }

    public function allowedValuesForField(string $fieldName): array
    {
        if (!in_array($fieldName, self::SCOPE_TO_FIELD, true)) {
            return [];
        }

        if ($this->creditModeResolver->isActive()) {
            return ['default', CreditsProviderIdentifier::IDENTIFIER];
        }

        $allowed = ['default'];
        foreach ($this->listProvidersForCurrentSite() as $provider) {
            if ($this->isListed($provider) && $provider->lastStatus === 'connected') {
                $allowed[] = $provider->identifier;
            }
        }

        return $allowed;
    }

    public function validateOverrideValue(string $fieldName, string $value): ?string
    {
        if (!in_array($fieldName, self::SCOPE_TO_FIELD, true)) {
            return null;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === '' || $normalized === 'default') {
            return null;
        }

        if ($this->creditModeResolver->isActive() && $normalized === CreditsProviderIdentifier::IDENTIFIER) {
            return null;
        }

        $provider = $this->providerRepository->findByIdentifier($value, $this->currentStoragePid());
        if (!$this->isListed($provider) || $provider->lastStatus !== 'connected') {
            return 'The selected provider is not available. Choose a connected provider from AI Providers.';
        }

        return null;
    }

    public function validateSubmittedSettings(array $submitted): array
    {
        return [];
    }

    private function formatProviderSummary(Provider $provider): string
    {
        $adapterType = Provider::normalizeAdapterType($provider->adapterType);
        $adapterLabel = $this->wizardProviderCatalog->adapterDisplayLabel($adapterType);
        $adapterPart = $adapterLabel !== '' ? $adapterLabel : $adapterType;
        $modelId = trim($provider->modelId);
        if ($modelId === '') {
            return sprintf('%s (%s)', $provider->title, $adapterPart);
        }

        return sprintf('%s (%s, %s)', $provider->title, $adapterPart, $modelId);
    }

    private function isListed(?Provider $provider): bool
    {
        if (!$provider instanceof Provider || !$provider->isEnabled) {
            return false;
        }

        return !in_array(
            Provider::normalizeAdapterType($provider->adapterType),
            self::EXCLUDED_ADAPTER_TYPES,
            true,
        );
    }

    /**
     * @return list<Provider>
     */
    private function listProvidersForCurrentSite(): array
    {
        $storagePid = $this->currentStoragePid();
        if ($storagePid !== null && $storagePid > 0) {
            return $this->providerRepository->findAllByStoragePid($storagePid);
        }

        return [];
    }

    private function currentStoragePid(): ?int
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof ServerRequestInterface) {
            return null;
        }

        try {
            $resolution = $this->siteStorageContext->resolveFromRequest($request);
        } catch (\Throwable) {
            $resolution = SiteStorageContextFactory::get()->resolveFromRequest($request);
        }

        return $resolution->isResolved() ? $resolution->storagePid : null;
    }
}
