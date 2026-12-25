<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') || die();

if (ExtensionManagementUtility::isLoaded('container')) {
    ExtensionManagementUtility::addTypoScriptSetup('@import "EXT:w3c_pagebuilder/Configuration/TypoScript/container.typoscript"');
}
