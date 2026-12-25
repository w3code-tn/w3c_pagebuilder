<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use W3code\W3cPagebuilder\EventListener\AddPaletteToPageModule;
use W3code\W3cPagebuilder\Service\PaletteRenderer;

final class PaletteRendererTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['w3code/w3c-pagebuilder'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Pages.csv');
        $this->setLanguage('en');
    }

    #[Test]
    public function paletteIsRendered(): void
    {
        $element = $this->render(1);

        self::assertNotNull($element);
        self::assertFalse($element->hasAttribute('hide-new-content-button'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function languageDataProvider(): iterable
    {
        yield 'English' => ['en', 'Insert here: %s'];
        yield 'French' => ['fr', 'Insérer ici : %s'];
    }

    #[Test]
    #[DataProvider('languageDataProvider')]
    public function labelsAreTranslated(string $language, string $expected): void
    {
        $this->setLanguage($language);

        $labels = json_decode((string)$this->render(1)?->getAttribute('labels'), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame($expected, $labels['position.insert']);
        self::assertNotContains('', $labels);
    }

    #[Test]
    public function newContentButtonCanBeHidden(): void
    {
        self::assertTrue($this->render(2)?->hasAttribute('hide-new-content-button'));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function pageWithoutPaletteDataProvider(): iterable
    {
        yield 'disabled with TSconfig' => [3];
        yield 'no page selected' => [0];
    }

    #[Test]
    #[DataProvider('pageWithoutPaletteDataProvider')]
    public function paletteIsNotRendered(int $pageId): void
    {
        self::assertNull($this->render($pageId));
    }

    #[Test]
    public function listenerOfThePageModuleIsRegistered(): void
    {
        $listeners = $this->get(ListenerProvider::class)->getAllListenerDefinitions()[ModifyPageLayoutContentEvent::class] ?? [];

        self::assertContains(AddPaletteToPageModule::class, array_column($listeners, 'service'));
    }

    #[Test]
    public function containersNeedTheContainerExtension(): void
    {
        $contentTypes = array_column($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'], 'value');

        self::assertNotContains('w3c_container_50_50', $contentTypes);
    }

    private function setLanguage(string $language): void
    {
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create($language);
    }

    private function render(int $pageId): ?\DOMElement
    {
        $request = (new ServerRequest('https://example.com/typo3/'))->withQueryParams(['id' => $pageId]);
        $html = $this->get(PaletteRenderer::class)->renderForPageModule($request);
        if ($html === '') {
            return null;
        }
        $document = new \DOMDocument();
        $document->loadXML($html);
        return $document->documentElement;
    }
}
