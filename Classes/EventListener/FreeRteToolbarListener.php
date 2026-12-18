<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\RteCKEditor\Form\Element\Event\BeforePrepareConfigurationForEditorEvent;

/**
 * The RTE pack overwrites the toolbar from its saved preset. That row still
 * names the Premium plugins, which Free does not register, so the buttons vanish.
 * This runs after that overwrite and puts the Free buttons on the toolbar.
 */
#[AsEventListener(
    identifier: 'ns-t3ai/free-rte-toolbar',
    after: 'rte_configuration_modifier',
)]
final class FreeRteToolbarListener
{
    private const MODULES = [
        ['module' => '@nitsan/nst3ai/pluginv12.js', 'exports' => ['T3Ai']],
        ['module' => '@nitsan/nst3ai/t3ai-commands-free.js', 'exports' => ['T3AiCommandsFree']],
        ['module' => '@nitsan/nst3ai/t3ai-assistance-free.js', 'exports' => ['T3AiAssistanceFree']],
    ];

    /** @var list<string> */
    private const PREMIUM_ITEMS = [
        't3ai',
        't3aicommands',
        't3aitranslator',
        't3aiassistance',
    ];

    /** @var list<string> */
    private const FREE_ITEMS = [
        'T3Ai',
        't3aicommandsfree',
        't3aiassistancefree',
    ];

    public function __invoke(BeforePrepareConfigurationForEditorEvent $event): void
    {
        $configuration = $event->getConfiguration();
        $configuration['toolbar']['items'] = $this->toolbarItems($configuration['toolbar']['items'] ?? []);
        $configuration['importModules'] = $this->importModules($configuration['importModules'] ?? []);
        $event->setConfiguration($configuration);
    }

    /**
     * @param mixed $items
     * @return list<mixed>
     */
    private function toolbarItems(mixed $items): array
    {
        if (!is_array($items)) {
            $items = [];
        }

        $rewritten = [];
        $inserted = false;
        foreach ($items as $item) {
            if (is_string($item) && in_array($item, self::PREMIUM_ITEMS, true)) {
                if (!$inserted) {
                    array_push($rewritten, ...self::FREE_ITEMS);
                    $inserted = true;
                }
                continue;
            }
            if (is_string($item) && in_array($item, self::FREE_ITEMS, true)) {
                $inserted = true;
            }
            $rewritten[] = $item;
        }

        if (!$this->hasFreeItems($rewritten)) {
            if ($rewritten !== []) {
                $rewritten[] = '|';
            }
            array_push($rewritten, ...self::FREE_ITEMS);
        }

        return $rewritten;
    }

    /**
     * @param list<mixed> $items
     */
    private function hasFreeItems(array $items): bool
    {
        foreach (self::FREE_ITEMS as $freeItem) {
            if (!in_array($freeItem, $items, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param mixed $imports
     * @return list<mixed>
     */
    private function importModules(mixed $imports): array
    {
        if (!is_array($imports)) {
            $imports = [];
        }

        foreach (self::MODULES as $module) {
            $present = false;
            foreach ($imports as $existing) {
                $name = is_array($existing) ? (string)($existing['module'] ?? '') : (string)$existing;
                if ($name === $module['module']) {
                    $present = true;
                    break;
                }
            }
            if (!$present) {
                $imports[] = $module;
            }
        }

        return $imports;
    }
}