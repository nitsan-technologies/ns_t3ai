<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Backend\Listener;

use NITSAN\NsT3Ai\Backend\PageLayoutHeaderV12;
use NITSAN\NsT3Ai\Backend\PremiumStrip;
use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Core\Page\PageRenderer;

final class ModifyPageLayoutContent
{
    public function __construct(
        private readonly PageLayoutHeaderV12 $pageLayoutHeader,
        private readonly PremiumStrip $premiumStrip,
        private readonly PageRenderer $pageRenderer,
    ) {}

    public function __invoke(ModifyPageLayoutContentEvent $event): void
    {
        $header = $this->pageLayoutHeader->render($event->getRequest());
        $premiumStrip = $this->premiumStrip->render();

        // Always show the Free upgrade callout on Layout when ns_license is available,
        // even if SEO header is empty (e.g. no page selected).
        if ($premiumStrip === '' && $header === '') {
            return;
        }

        if ($premiumStrip !== '') {
            $this->pageRenderer->addCssFile(PremiumStrip::STYLESHEET);
        }

        $event->addHeaderContent($premiumStrip . $header);
    }
}
