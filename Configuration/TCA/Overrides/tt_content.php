<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

use B13\Container\Tca\ContainerConfiguration;
use B13\Container\Tca\Registry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') || die();

// The containers are an addition for sites that use EXT:container
if (ExtensionManagementUtility::isLoaded('container')) {
    (static function (): void {
        $labels = 'LLL:EXT:w3c_pagebuilder/Resources/Private/Language/locallang.xlf:container.';
        ExtensionManagementUtility::addTcaSelectItemGroup('tt_content', 'CType', 'w3c_pagebuilder', $labels . 'group', 'after:default');

        // Content type => width of the columns in thirds or halves
        $containers = [
            'w3c_container_50_50' => [1, 1],
            'w3c_container_33_33_33' => [1, 1, 1],
            'w3c_container_33_66' => [1, 2],
            'w3c_container_66_33' => [2, 1],
        ];
        foreach ($containers as $contentType => $widths) {
            $columns = [];
            foreach ($widths as $index => $width) {
                $name = match (true) {
                    $index === 0 => 'left',
                    $index === count($widths) - 1 => 'right',
                    default => 'center',
                };
                $columns[] = ['name' => $labels . 'column.' . $name, 'colPos' => 201 + $index, 'colspan' => $width];
            }
            $label = $labels . substr($contentType, strlen('w3c_container_'));
            GeneralUtility::makeInstance(Registry::class)->configureContainer(
                (new ContainerConfiguration($contentType, $label, $label . '.description', [$columns]))
                    ->setGroup('w3c_pagebuilder')
                    ->setIcon('EXT:w3c_pagebuilder/Resources/Public/Icons/Containers/' . $contentType . '.svg')
            );
        }
    })();
}
