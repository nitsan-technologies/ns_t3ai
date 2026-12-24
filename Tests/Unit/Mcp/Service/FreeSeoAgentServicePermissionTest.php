<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Mcp\Service;

use NITSAN\NsT3Ai\Mcp\Service\FreeSeoAgentService;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final class FreeSeoAgentServicePermissionTest extends TestCase
{
    private FreeSeoAgentService $subject;

    protected function setUp(): void
    {
        unset($GLOBALS['BE_USER']);
        $this->subject = (new \ReflectionClass(FreeSeoAgentService::class))->newInstanceWithoutConstructor();
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['BE_USER']);
    }

    public function testShowCheckRequiresBackendUser(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('A backend user is required to read Free SEO fields.');
        $this->invokeAssertCanShowPage(1, ['uid' => 1]);
    }

    public function testShowCheckAllowsAdmin(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('isAdmin')->willReturn(true);
        $GLOBALS['BE_USER'] = $backendUser;

        $this->invokeAssertCanShowPage(1, ['uid' => 1]);
        $this->addToAssertionCount(1);
    }

    public function testShowCheckRejectsMissingPageShowPermission(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('isAdmin')->willReturn(false);
        $backendUser->method('isInWebMount')->willReturn(true);
        $backendUser->method('doesUserHaveAccess')->willReturn(false);
        $GLOBALS['BE_USER'] = $backendUser;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Missing page view permission for Free SEO.');
        $this->invokeAssertCanShowPage(1, ['uid' => 1]);
    }

    public function testShowCheckAllowsEditorWithPageShowAndModule(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('isAdmin')->willReturn(false);
        $backendUser->method('isInWebMount')->willReturn(true);
        $backendUser->method('doesUserHaveAccess')->willReturn(true);
        $backendUser->method('check')->willReturn(true);
        $GLOBALS['BE_USER'] = $backendUser;

        $this->invokeAssertCanShowPage(1, ['uid' => 1]);
        $this->addToAssertionCount(1);
    }

    public function testShowCheckRejectsMissingModuleAccess(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('isAdmin')->willReturn(false);
        $backendUser->method('isInWebMount')->willReturn(true);
        $backendUser->method('doesUserHaveAccess')->willReturn(true);
        $backendUser->method('check')->willReturn(false);
        $GLOBALS['BE_USER'] = $backendUser;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Missing access to the T3AI Free module for SEO.');
        $this->invokeAssertCanShowPage(1, ['uid' => 1]);
    }

    public function testEditCheckAllowsAdminWithoutModuleLookup(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('isAdmin')->willReturn(true);
        $GLOBALS['BE_USER'] = $backendUser;

        self::assertSame($backendUser, $this->invokeAssertCanEditPage(1));
    }

    public function testModuleCheckRejectsEditorWithoutT3AiModule(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('check')->willReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Missing access to the T3AI Free module for SEO.');
        $this->invokeAssertCanUseFreeSeoModule($backendUser);
    }

    public function testModuleCheckAllowsEditorWithT3AiModule(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('check')->willReturn(true);

        $this->invokeAssertCanUseFreeSeoModule($backendUser);
        $this->addToAssertionCount(1);
    }

    /**
     * @param array<string, mixed> $page
     */
    private function invokeAssertCanShowPage(int $pageId, array $page): void
    {
        $method = new \ReflectionMethod(FreeSeoAgentService::class, 'assertCanShowPage');
        $method->invoke($this->subject, $pageId, $page);
    }

    private function invokeAssertCanEditPage(int $pageId): BackendUserAuthentication
    {
        $method = new \ReflectionMethod(FreeSeoAgentService::class, 'assertCanEditPage');
        $result = $method->invoke($this->subject, $pageId);
        self::assertInstanceOf(BackendUserAuthentication::class, $result);

        return $result;
    }

    private function invokeAssertCanUseFreeSeoModule(BackendUserAuthentication $backendUser): void
    {
        $method = new \ReflectionMethod(FreeSeoAgentService::class, 'assertCanUseFreeSeoModule');
        $method->invoke($this->subject, $backendUser);
    }
}
