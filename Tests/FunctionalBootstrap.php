<?php

declare(strict_types=1);

/**
 * Functional-test bootstrap for Composer and classic installs.
 */
$extensionRoot = dirname(__DIR__);
$autoloadCandidates = [
    $extensionRoot . '/.Build/vendor/autoload.php',
    $extensionRoot . '/vendor/autoload.php',
    dirname($extensionRoot, 3) . '/vendor/autoload.php',
];

$autoloadFile = null;
foreach ($autoloadCandidates as $candidate) {
    if (is_file($candidate)) {
        $autoloadFile = $candidate;
        break;
    }
}

if ($autoloadFile === null) {
    throw new RuntimeException('Composer autoload was not found for ns_t3ai functional tests.');
}

$loader = require $autoloadFile;
if ($loader instanceof Composer\Autoload\ClassLoader) {
    $loader->addPsr4('NITSAN\\NsT3Ai\\', $extensionRoot . '/Classes/');
    $loader->addPsr4('NITSAN\\NsT3Ai\\Tests\\', $extensionRoot . '/Tests/');
}

if (!class_exists(\TYPO3\TestingFramework\Core\Testbase::class)) {
    throw new RuntimeException('typo3/testing-framework is required for ns_t3ai functional tests.');
}

$composerWebRoot = $extensionRoot . '/public';
$classicWebRoot = dirname($extensionRoot, 3);
if (is_file($composerWebRoot . '/index.php')) {
    putenv('TYPO3_PATH_ROOT=' . $composerWebRoot);
    $_ENV['TYPO3_PATH_ROOT'] = $composerWebRoot;
    $_SERVER['TYPO3_PATH_ROOT'] = $composerWebRoot;
} elseif (is_file($classicWebRoot . '/index.php')) {
    putenv('TYPO3_PATH_ROOT=' . $classicWebRoot);
    $_ENV['TYPO3_PATH_ROOT'] = $classicWebRoot;
    $_SERVER['TYPO3_PATH_ROOT'] = $classicWebRoot;
}

$testbase = new \TYPO3\TestingFramework\Core\Testbase();
$testbase->defineSitePath();
$testbase->defineOriginalRootPath();
