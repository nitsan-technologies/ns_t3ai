<?php

namespace NITSAN\NsT3Ai\Utility;

use NITSAN\NsLicense\Domain\Repository\NsLicenseRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * LicenseUtility
 *
 * Utility class for checking license validity without making server calls
 */
final class LicenseUtility
{
    /**
     */
    public static function checkLicenseForModules(): bool
    {
        return true;
        $isExtensionLoaded = ExtensionManagementUtility::isLoaded('ns_license');
        if (!$isExtensionLoaded) {
            return false;
        }

        $licenseRecord = self::fetchLicenseData();
        if ($licenseRecord === null) {
            return false;
        }
        return self::validateLicenseDomain($licenseRecord);
    }

    /**
     */
    public static function checkLicenseForViewHelper(): bool
    {
        $licenseItem = self::fetchLicenseData();
        if ($licenseItem === null) {
            return true;
        }

        return !self::validateLicenseDomain($licenseItem);
    }
    /**
     * @return array|null License data array or null if not found
     */
    private static function fetchLicenseData(): ?array
    {
        try {
            $nsLicenseRepo = GeneralUtility::makeInstance(NsLicenseRepository::class);
            $licenseDataArray = $nsLicenseRepo->fetchData('ns_t3ai');

            if (empty($licenseDataArray) || !isset($licenseDataArray[0])) {
                return null;
            }

            return $licenseDataArray[0];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @param array $licenseItem License data array
     */
    private static function validateLicenseDomain(array $licenseItem): bool
    {
        if ($licenseItem['license_key']) {

            $domainsList = GeneralUtility::trimExplode(',', implode(',', [
                $licenseItem['local_domains'] ?? '',
                $licenseItem['staging_domains'] ?? '',
                $licenseItem['domains'] ?? '',
            ]), true);

            $hostName = $_SERVER['HTTP_HOST'] ?? null;
            if (in_array($hostName, $domainsList)) {
                return true;
            }

            return !empty(array_filter(
                $domainsList,
                fn($domain)
                => (str_ends_with($domain, '*') && str_starts_with($hostName, rtrim($domain, '*')))
                || (str_starts_with($domain, '*') && str_ends_with($hostName, ltrim($domain, '*'))),
            ));
        }

        return false;
    }
}
