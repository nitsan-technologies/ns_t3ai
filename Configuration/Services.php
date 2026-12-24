<?php

declare(strict_types=1);

use NITSAN\NsT3Ai\Backend\PageLayoutHeaderV12;
use NITSAN\NsT3Ai\Backend\PremiumStrip;
use NITSAN\NsT3Ai\Controller\T3AiController;
use NITSAN\NsT3Ai\Domain\Repository\PageRepository;
use NITSAN\NsT3Ai\Factory\CustomLanguageFactory;
use NITSAN\NsT3Ai\Configuration\FreeExtensionSettings;
use NITSAN\NsT3Ai\Helper\NsExtensionConfiguration;
use NITSAN\NsT3Ai\Service\Ai\FreeRtePromptRegistry;
use NITSAN\NsT3Ai\Service\Ai\T3AiCompletionGateway;
use NITSAN\NsT3Ai\Service\NsT3AiContentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ReferenceConfigurator;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder;

return static function (ContainerConfigurator $containerConfigurator, ContainerBuilder $containerBuilder): void {
    $services = $containerConfigurator->services();
    $services->defaults()
        ->private()
        ->autowire()
        ->autoconfigure();

    if (interface_exists(\NITSAN\NsT3AF\Contract\ExtensionSettingsScopeProviderInterface::class)) {
        $containerBuilder->registerForAutoconfiguration(\NITSAN\NsT3AF\Contract\ExtensionSettingsScopeProviderInterface::class)
            ->addTag('t3af.extension_settings_scope');
        $containerBuilder->registerForAutoconfiguration(\NITSAN\NsT3AF\Contract\AiFeatureCardProviderInterface::class)
            ->addTag('t3af.ai_feature_card_provider');
        $containerBuilder->registerForAutoconfiguration(\NITSAN\NsT3AF\Contract\ExtensionSettingsSecretProviderInterface::class)
            ->addTag('t3af.extension_settings_secret');
        $containerBuilder->registerForAutoconfiguration(\NITSAN\NsT3AF\Contract\FeatureProviderFormOptionsInterface::class)
            ->addTag('t3af.feature_provider_form_options');
    }

    $services->load('NITSAN\\NsT3Ai\\', __DIR__ . '/../Classes/')
        ->exclude([
            __DIR__ . '/../Classes/Domain/Model',
            // Wired explicitly below (array ctor args cannot be autowired).
            __DIR__ . '/../Classes/Service/NsT3AiContentService.php',
            __DIR__ . '/../Classes/Controller/T3AiController.php',
        ]);

    $services->set(FreeExtensionSettings::class)->public();
    $services->set('ExtConf.nsT3ai', 'array')
        ->factory([new ReferenceConfigurator(FreeExtensionSettings::class), 'asArray']);

    $services->set('CustomLanguageArray', 'array')
        ->factory([new ReferenceConfigurator(CustomLanguageFactory::class), 'getCustomLanguages']);

    $containerBuilder->register('Logger', LoggerInterface::class);
    $services->set('PsrLogInterface', 'Logger')
        ->factory([
            new ReferenceConfigurator(LogManager::class), 'getLogger',
        ]);

    $services->set(T3AiCompletionGateway::class)
        ->autowire()
        ->public();

    $services->set(NsT3AiContentService::class)
        ->public()
        ->arg('$languages', new ReferenceConfigurator('CustomLanguageArray'))
        ->arg('$extConf', new ReferenceConfigurator('ExtConf.nsT3ai'))
        ->arg('$uriBuilder', new ReferenceConfigurator(UriBuilder::class))
        ->arg('$completionGateway', new ReferenceConfigurator(T3AiCompletionGateway::class))
        ->arg('$viewFactory', new ReferenceConfigurator(\TYPO3\CMS\Core\View\ViewFactoryInterface::class));

    // Ajax targets are resolved via GeneralUtility::makeInstance → must be public + fully wired.
    $services->set(FreeRtePromptRegistry::class)
        ->autowire()
        ->public();

    $services->set(T3AiController::class)
        ->public()
        ->arg('$contentService', new ReferenceConfigurator(NsT3AiContentService::class))
        ->arg('$logger', new ReferenceConfigurator('PsrLogInterface'))
        ->arg('$pageRepository', new ReferenceConfigurator(PageRepository::class))
        ->arg('$pageRenderer', new ReferenceConfigurator(PageRenderer::class))
        ->arg('$rtePromptRegistry', new ReferenceConfigurator(FreeRtePromptRegistry::class));

    $services->set(NsExtensionConfiguration::class)
        ->public();

    $services->set(PremiumStrip::class)
        ->autowire()
        ->public();

    $services->set(PageLayoutHeaderV12::class)
        ->autowire()
        ->public()
        ->arg('$extensionConfiguration', new ReferenceConfigurator(NsExtensionConfiguration::class))
        ->arg('$pageRepository', new ReferenceConfigurator(PageRepository::class))
        ->arg('$pageRenderer', new ReferenceConfigurator(PageRenderer::class))
        ->arg('$premiumStrip', new ReferenceConfigurator(PremiumStrip::class))
        ->arg('$viewFactory', new ReferenceConfigurator(\TYPO3\CMS\Core\View\ViewFactoryInterface::class));

    $services->set(\NITSAN\NsT3Ai\Controller\AiAssistantController::class)
        ->autowire()
        ->public();
    $services->set(\NITSAN\NsT3Ai\Controller\FreeFeatureAjaxController::class)
        ->autowire()
        ->public();

    // Free Ask AI Agent MCP pack (Free SEO tool + Premium upgrade stubs).
    if (interface_exists(\NITSAN\NsT3AF\Mcp\Contract\McpToolHandlerInterface::class)) {
        $services->load('NITSAN\\NsT3Ai\\Mcp\\Service\\', __DIR__ . '/../Classes/Mcp/Service/')
            ->public();
        $services->load('NITSAN\\NsT3Ai\\Mcp\\Support\\', __DIR__ . '/../Classes/Mcp/Support/')
            ->public();
        $services->load('NITSAN\\NsT3Ai\\Mcp\\Tool\\', __DIR__ . '/../Classes/Mcp/Tool/')
            ->public()
            ->tag('mcp.tool');
    }
};