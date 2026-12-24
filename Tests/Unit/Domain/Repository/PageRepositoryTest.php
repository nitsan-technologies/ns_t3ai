<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Domain\Repository;

use NITSAN\NsT3Ai\Domain\Repository\PageRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Database\ConnectionPool;

final class PageRepositoryTest extends TestCase
{
    private PageRepository $subject;

    protected function setUp(): void
    {
        $this->subject = new PageRepository($this->createStub(ConnectionPool::class));
    }

    public function testAllowedSaveFieldsStayLimitedToFreeSeoTrio(): void
    {
        self::assertSame(['seo_title', 'description', 'keywords'], PageRepository::ALLOWED_SAVE_FIELDS);
    }

    #[DataProvider('rejectedSaveProvider')]
    public function testSaveFieldRejectsInvalidPageOrField(int $pageId, string $fieldName): void
    {
        self::assertFalse($this->subject->saveField($pageId, $fieldName, 'ignored'));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function rejectedSaveProvider(): iterable
    {
        yield 'missing page' => [0, 'seo_title'];
        yield 'negative page' => [-1, 'description'];
        yield 'title is not writable' => [1, 'title'];
        yield 'og title is premium only' => [1, 'og_title'];
        yield 'empty field' => [1, ''];
    }
}
