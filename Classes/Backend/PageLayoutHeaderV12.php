<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Backend;

use NITSAN\NsT3Ai\Domain\Repository\PageRepository;
use NITSAN\NsT3Ai\Helper\NsExtensionConfiguration;
use NITSAN\NsT3Ai\Service\Upgrade\FreeProductUrl;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\VersionNumberUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;
use TYPO3\CMS\Extbase\Mvc\Request;

class PageLayoutHeaderV12
{
    private array $requireJsModules = [
        '@nitsan/nst3ai/ModuleV12.js',
    ];

    public function __construct(
        private readonly NsExtensionConfiguration $extensionConfiguration,
        private readonly PageRepository $pageRepository,
        private readonly PageRenderer $pageRenderer,
        private readonly PremiumStrip $premiumStrip,
    ) {}

    public function render(ServerRequestInterface $request): string
    {
        // Language Comparison uses -1; fall back to default language for SEO UI.
        $languageId = $this->getLanguageId();
        if ($languageId < 0) {
            $languageId = 0;
        }
        $pageId = (int)($request->getQueryParams()['id'] ?? 0);
        $currentPage = $this->getCurrentPage($pageId, $languageId);
        if (!is_array($currentPage) || (int)($currentPage['hidden'] ?? 0) === 1) {
            return '';
        }

        $typo3VersionArray = VersionNumberUtility::convertVersionStringToArray(
            VersionNumberUtility::getCurrentTypo3Version()
        );
        $typo3Version = (int)$typo3VersionArray['version_main'];

        $viewFactory = GeneralUtility::getContainer()->get(ViewFactoryInterface::class);
        $extbaseRequest = new Request($request->withAttribute('extbase', new ExtbaseRequestParameters()));
        $templateRootPath = GeneralUtility::getFileAbsFileName('EXT:ns_t3ai/Resources/Private/Backend/Templates/');
        $partialRootPath = GeneralUtility::getFileAbsFileName('EXT:ns_t3ai/Resources/Private/Backend/Partials/');
        $view = $viewFactory->create(new ViewFactoryData(
            [$templateRootPath],
            [$partialRootPath],
            [],
            null,
            $extbaseRequest
        ));
        $templatePathAndFilename = $templateRootPath . 'T3Ai.html';
        $templateContent = file_get_contents($templatePathAndFilename);
        if ($templateContent === false) {
            return '';
        }
        $view->getRenderingContext()->getTemplatePaths()->setTemplateSource($templateContent);

        foreach ($this->requireJsModules as $requireJsModule) {
            $this->pageRenderer->loadJavaScriptModule($requireJsModule);
        }
        $this->pageRenderer->addCssFile('EXT:ns_t3ai/Resources/Public/Css/Style.css');
        $this->pageRenderer->addCssFile('EXT:ns_t3ai/Resources/Public/Css/free-seo.css');
        $this->pageRenderer->addInlineLanguageLabelFile('EXT:ns_t3ai/Resources/Private/Language/locallang_be.xlf');

        $upgradeUrl = $this->premiumStrip->trialUrl();
        if ($upgradeUrl === '') {
            $upgradeUrl = FreeProductUrl::URL;
        }

        $view->assignMultiple([
            'baseUrl' => GeneralUtility::getIndpEnv('TYPO3_SITE_URL'),
            'pageId' => $pageId,
            'pageTitlePrompts' => $this->extensionConfiguration->getPageTitlePrompts(),
            'descriptionPrompts' => $this->extensionConfiguration->getDescriptionPrompts(),
            'keywordsPrompts' => $this->extensionConfiguration->getKeywordsPrompts(),
            'upgradeProductUrl' => $upgradeUrl,
            'pageData' => $this->pageRepository->getCurrentPageData($pageId, $typo3Version),
            'version' => $typo3Version,
        ]);
        return $view->render();
    }

    protected function getLanguageId(): int
    {
        $moduleData = (array)BackendUtility::getModuleData(['language' => 0], [], 'web_layout');
        return (int)($moduleData['language'] ?? 0);
    }

    protected function getCurrentPage(int $pageId, int $languageId): ?array
    {
        if ($pageId <= 0) {
            return null;
        }
        if ($languageId === 0) {
            $currentPage = BackendUtility::getRecord('pages', $pageId);
            return is_array($currentPage) ? $currentPage : null;
        }
        if ($languageId > 0) {
            $overlayRecords = BackendUtility::getRecordLocalization('pages', $pageId, $languageId);
            if (is_array($overlayRecords) && isset($overlayRecords[0]) && is_array($overlayRecords[0])) {
                return $overlayRecords[0];
            }
        }
        return null;
    }
}