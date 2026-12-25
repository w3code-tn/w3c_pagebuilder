<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ContainerTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['typo3/cms-fluid-styled-content'];

    protected array $testExtensionsToLoad = ['b13/container', 'w3code/w3c-pagebuilder'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/Pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/Containers.csv');
        $this->get(SiteWriter::class)->write('test', [
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [
                ['languageId' => 0, 'title' => 'English', 'base' => '/', 'locale' => 'en_US.UTF-8', 'enabled' => true, 'navigationTitle' => '', 'flag' => 'global'],
            ],
        ]);
        $this->setUpFrontendRootPage(1, [
            'constants' => ['EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript'],
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:w3c_pagebuilder/Tests/Functional/Fixtures/Page.typoscript',
            ],
        ]);
    }

    /**
     * @return iterable<string, array{string, list<int>, list<string>}>
     */
    public static function containerDataProvider(): iterable
    {
        yield '50/50' => ['w3c_container_50_50', [1, 1], ['Left', 'Right']];
        yield '33/33/33' => ['w3c_container_33_33_33', [1, 1, 1], ['Left', 'Center', 'Right']];
        yield '33/66' => ['w3c_container_33_66', [1, 2], ['Left', 'Right']];
        yield '66/33' => ['w3c_container_66_33', [2, 1], ['Left', 'Right']];
    }

    /**
     * @param list<int> $widths
     * @param list<string> $names
     */
    #[Test]
    #[DataProvider('containerDataProvider')]
    public function containerIsRegistered(string $contentType, array $widths, array $names): void
    {
        $languageService = $this->get(LanguageServiceFactory::class)->create('en');
        $columns = $GLOBALS['TCA']['tt_content']['containerConfiguration'][$contentType]['grid'][0];
        $items = array_column($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'], null, 'value');

        self::assertSame($widths, array_column($columns, 'colspan'));
        self::assertSame($names, array_map($languageService->sL(...), array_column($columns, 'name')));
        self::assertSame('w3c_pagebuilder', $items[$contentType]['group']);
        self::assertNotSame('', $languageService->sL($items[$contentType]['label']));
        self::assertNotSame('', $languageService->sL($items[$contentType]['description']));
        self::assertTrue($this->get(IconRegistry::class)->isRegistered($contentType));
    }

    #[Test]
    public function containersAreRenderedOnTheWebsite(): void
    {
        $html = (string)$this->executeFrontendSubRequest(new InternalRequest('https://example.com/'))->getBody();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);

        self::assertSame(['10-201', '10-202'], $this->getColumns($xpath, 'w3c_container_50_50'));
        self::assertSame(['11-201', '11-202', '11-203'], $this->getColumns($xpath, 'w3c_container_33_33_33'));
        self::assertSame(1, $xpath->query('//*[@data-w3c-pagebuilder-column="10-201"]//*[@id="c12"]')?->length);
        self::assertSame(1, $xpath->query('//*[@data-w3c-pagebuilder-column="11-203"]//*[@id="c13"]')?->length);
        self::assertSame(1, $xpath->query('//link[contains(@href, "container.css")]')?->length);
    }

    /**
     * @return list<string>
     */
    private function getColumns(\DOMXPath $xpath, string $contentType): array
    {
        $columns = [];
        foreach ($xpath->query('//*[contains(@class, "w3c-container ' . $contentType . '")]/*') ?: [] as $column) {
            self::assertInstanceOf(\DOMElement::class, $column);
            $columns[] = $column->getAttribute('data-w3c-pagebuilder-column');
        }
        return $columns;
    }
}
