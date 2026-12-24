<?php

declare(strict_types=1);

/**
 * Unit-test bootstrap for Composer and classic installs.
 *
 * A foreign PHPUnit runner may already have loaded another TYPO3 autoloader.
 * In that case only the ns_t3ai PSR-4 prefixes are registered.
 */
$extensionRoot = dirname(__DIR__);

$registerNsT3Ai = static function () use ($extensionRoot): void {
    spl_autoload_register(static function (string $className) use ($extensionRoot): void {
        $prefixes = [
            'NITSAN\\NsT3Ai\\Tests\\' => $extensionRoot . '/Tests/',
            'NITSAN\\NsT3Ai\\' => $extensionRoot . '/Classes/',
        ];
        foreach ($prefixes as $prefix => $baseDir) {
            if (!str_starts_with($className, $prefix)) {
                continue;
            }
            $file = $baseDir . str_replace('\\', '/', substr($className, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    });
};

$typo3AlreadyLoaded = class_exists(\TYPO3\CMS\Core\Core\SystemEnvironmentBuilder::class, false)
    || function_exists('debug');

if ($typo3AlreadyLoaded) {
    $registerNsT3Ai();

    return;
}

$autoloadCandidates = [
    getenv('TYPO3_COMPOSER_AUTOLOAD') ?: '',
    $extensionRoot . '/.Build/vendor/autoload.php',
    $extensionRoot . '/vendor/autoload.php',
    dirname($extensionRoot, 3) . '/vendor/autoload.php',
];

$autoloadFile = null;
foreach ($autoloadCandidates as $candidate) {
    if ($candidate !== '' && is_file($candidate)) {
        $autoloadFile = $candidate;
        break;
    }
}

if ($autoloadFile === null) {
    throw new RuntimeException('Composer autoload was not found for ns_t3ai unit tests.');
}

$loader = require $autoloadFile;
if ($loader instanceof Composer\Autoload\ClassLoader) {
    $loader->addPsr4('NITSAN\\NsT3Ai\\', $extensionRoot . '/Classes/');
    $loader->addPsr4('NITSAN\\NsT3Ai\\Tests\\', $extensionRoot . '/Tests/');

    return;
}

$registerNsT3Ai();
