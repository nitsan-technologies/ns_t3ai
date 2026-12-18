<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Upgrade;

final class ExploreProCatalog
{
    /**
     * @return list<array{key: string, title: string, description: string, benefit: string, icon: string, docUrl: string}>
     */
    public function getCards(): array
    {
        return [
            [
                'key' => 'agent',
                'title' => 'AI Agent Premium',
                'description' => 'Ask <strong>AI Agent</strong> for <strong>new pages</strong>, <strong>translation</strong>, <strong>blogs</strong>, <strong>news</strong>, <strong>AI images</strong> and <strong>queues</strong>.',
                'benefit' => 'Create, translate and publish from one agent.',
                'icon' => 'actions-rocket',
                'docUrl' => 'https://docs.t3planet.de/en/latest/ExtNsT3AI/AskAiAgent/Index',
            ],
            [
                'key' => 'seo_advanced',
                'title' => 'Advanced SEO',
                'description' => 'Page scores, mass optimize, schema, social meta and SERP previews.',
                'benefit' => 'Scale SEO beyond title, description and keywords.',
                'icon' => 'actions-search',
                'docUrl' => 'https://docs.t3planet.de/en/latest/ExtNsT3AI/SEO/Index',
            ],
            [
                'key' => 'translation',
                'title' => 'Translation',
                'description' => '<strong>Translate</strong> pages, content elements and records, including bulk jobs and glossaries.',
                'benefit' => 'Ship the site in more languages without copying every record by hand.',
                'icon' => 'actions-translate',
                'docUrl' => 'https://docs.t3planet.de/en/latest/ExtNsT3AI/Translation/Index',
            ],
            [
                'key' => 'pages',
                'title' => 'AI page creation',
                'description' => '<strong>Create</strong> short pages, longer pages, blogs, news and page trees.',
                'benefit' => 'Turn a prompt into a page or a set of articles.',
                'icon' => 'actions-pagetree',
                'docUrl' => 'https://docs.t3planet.de/en/latest/ExtNsT3AI/Pages/Index',
            ],
            [
                'key' => 'images',
                'title' => 'Images & media',
                'description' => '<strong>Generate images</strong>, and search Unsplash and the other stock libraries.',
                'benefit' => 'Get original images and more photo sources.',
                'icon' => 'actions-image',
                'docUrl' => 'https://docs.t3planet.de/en/latest/ExtNsT3AI/Media/Index',
            ],
            [
                'key' => 'crawlers',
                'title' => 'AI Crawlers',
                'description' => '<strong>Publish</strong> for AI answer engines with llms.txt, Markdown and crawler controls.',
                'benefit' => 'Help answer engines quote the site.',
                'icon' => 'actions-extension',
                'docUrl' => 'https://docs.t3planet.de/en/latest/ExtNsT3AI/AICrawlers/Index',
            ],
        ];
    }
}