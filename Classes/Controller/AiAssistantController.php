<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Controller;

use NITSAN\NsT3Ai\Backend\PremiumStrip;
use NITSAN\NsT3Ai\Service\Free\FreeSeoReportBuilder;
use NITSAN\NsT3Ai\Service\Upgrade\ExploreProCatalog;
use NITSAN\NsT3Ai\Service\Upgrade\FreeProductUrl;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * Free AI Assistant module (AI Universe) — Pro-style primary tabs, Free scope only.
 * Tabs: SEO | Explore T3AI Premium (no Content tab; Pixabay via Ask AI Agent only).
 */
final class AiAssistantController extends ActionController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly ExploreProCatalog $exploreProCatalog,
        private readonly PremiumStrip $premiumStrip,
        private readonly FreeSeoReportBuilder $freeSeoReportBuilder,
        private readonly UriBuilder $backendUriBuilder,
    ) {}

    public function seoAction(): ResponseInterface
    {
        $pageId = (int)($this->request->getQueryParams()['id'] ?? 0);
        $pageModuleUri = $this->buildPageModuleUri($pageId);
        $upgradeUrl = $this->resolveUpgradeUrl();

        return $this->renderTab('SEO', 'AiAssistant/Seo', $this->freeSeoReportBuilder->build(
            $pageId,
            $upgradeUrl,
        ) + [
            'pageModuleUri' => $pageModuleUri,
        ]);
    }

    public function premiumAction(): ResponseInterface
    {
        return $this->renderTab('Premium', 'AiAssistant/Premium', [
            'cards' => $this->exploreProCatalog->getCards(),
        ]);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function renderTab(string $activeTab, string $template, array $extra = []): ResponseInterface
    {
        $pageId = (int)($this->request->getQueryParams()['id'] ?? 0);
        $pageRenderer = GeneralUtility::makeInstance(PageRenderer::class);
        $pageRenderer->addCssFile('EXT:ns_t3af/Resources/Public/Css/module/base.css');
        $pageRenderer->addCssFile('EXT:ns_t3af/Resources/Public/Css/module/setup.css');
        $pageRenderer->addCssFile('EXT:ns_t3ai/Resources/Public/Css/free-seo.css');
        if ($activeTab === 'SEO') {
            $pageRenderer->loadJavaScriptModule('@nitsan/nst3ai/free-seo-report.js');
        }
        $pageModulePath = (new Typo3Version())->getMajorVersion() >= 14 ? 'Content → Layout' : 'Web → Page';
        $pageModuleUri = (string)($extra['pageModuleUri'] ?? $this->buildPageModuleUri($pageId));
        $upgradeUrl = $this->resolveUpgradeUrl();

        $moduleTemplate = $this->moduleTemplateFactory->create($this->request);
        $moduleTemplate->assignMultiple([
            'activeTab' => $activeTab,
            'pageId' => $pageId,
            'pageModulePath' => $pageModulePath,
            'pageModuleUri' => $pageModuleUri,
            'upgradeProductUrl' => $upgradeUrl,
            'tabs' => [
                ['key' => 'SEO', 'action' => 'seo', 'labelKey' => 'tab.seo'],
                ['key' => 'Premium', 'action' => 'premium', 'labelKey' => 'tab.premium'],
            ],
        ] + $extra);
        return $moduleTemplate->renderResponse($template);
    }

    private function buildPageModuleUri(int $pageId): string
    {
        try {
            return (string)$this->backendUriBuilder->buildUriFromRoute('web_layout', ['id' => $pageId]);
        } catch (\Throwable) {
            return '';
        }
    }

    private function resolveUpgradeUrl(): string
    {
        $upgradeUrl = $this->premiumStrip->trialUrl();
        if ($upgradeUrl === '') {
            $upgradeUrl = FreeProductUrl::URL;
        }

        return $upgradeUrl;
    }
}