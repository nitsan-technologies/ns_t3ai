<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Controller;

use NITSAN\NsT3Ai\Controller\T3AiController;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Exception;

final class T3AiControllerPermissionTest extends TestCase
{
    private T3AiController $subject;

    protected function setUp(): void
    {
        unset($GLOBALS['BE_USER']);
        $this->subject = (new \ReflectionClass(T3AiController::class))->newInstanceWithoutConstructor();
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['BE_USER']);
    }

    public function testEditCheckRequiresBackendUser(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('A backend user is required to edit this page.');
        $this->invokeAssertBackendUserCanEditPage(1);
    }

    public function testEditCheckRejectsInvalidPageId(): void
    {
        $GLOBALS['BE_USER'] = $this->createStub(BackendUserAuthentication::class);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('You are not allowed to edit this page.');
        $this->invokeAssertBackendUserCanEditPage(0);
    }

    public function testEditCheckRejectsPageOutsideWebMount(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->method('isInWebMount')->willReturn(false);
        $GLOBALS['BE_USER'] = $backendUser;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('You are not allowed to edit this page.');
        $this->invokeAssertBackendUserCanEditPage(12);
    }

    private function invokeAssertBackendUserCanEditPage(int $pageId): void
    {
        $method = new \ReflectionMethod(T3AiController::class, 'assertBackendUserCanEditPage');
        $method->invoke($this->subject, $pageId);
    }
}
