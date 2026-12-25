<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use W3code\W3cPagebuilder\Controller\PositionsController;

/**
 * The JavaScript of the palette relies on the markup of the page module: these tests
 * fail if a new version of TYPO3 changes it.
 */
final class PositionsControllerTest extends FunctionalTestCase
{
    private const ADMIN = 1;
    private const EDITOR = 2;
    private const READER = 3;

    protected array $testExtensionsToLoad = ['b13/container', 'w3code/w3c-pagebuilder'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Users.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Pages.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Content.csv');
        $language = ['enabled' => true, 'navigationTitle' => '', 'flag' => 'global'];
        $this->get(SiteWriter::class)->write('test', [
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [
                ['languageId' => 0, 'title' => 'English', 'base' => '/', 'locale' => 'en_US.UTF-8'] + $language,
                ['languageId' => 1, 'title' => 'French', 'base' => '/fr/', 'locale' => 'fr_FR.UTF-8', 'fallbackType' => 'free'] + $language,
            ],
        ]);
    }

    #[Test]
    public function positionsOfThePageAreReturned(): void
    {
        self::assertSame(['top', '1', '2'], $this->getPositions(self::ADMIN, 1));
        self::assertSame(['top', '1', '2'], $this->getPositions(self::EDITOR, 1));
    }

    #[Test]
    public function positionsOfTheLanguageOfThePreviewAreReturned(): void
    {
        self::assertSame(['top', '3'], $this->getPositions(self::EDITOR, 1, 'https://example.com/fr/'));
    }

    #[Test]
    public function positionsInContainersAreReturned(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Containers.csv');

        self::assertSame(
            ['top', '1', '2', 'top in 10', '12 in 10', 'top in 10', '10', 'top in 11', 'top in 11', 'top in 11', '13 in 11', '11'],
            $this->getPositions(self::ADMIN, 1)
        );
    }

    #[Test]
    public function userWithoutTheRightToCreateContentGetsNoPosition(): void
    {
        self::assertSame([], $this->getPositions(self::READER, 1));
    }

    #[Test]
    public function pageWithoutAccessIsRefused(): void
    {
        self::assertSame(403, $this->request(self::EDITOR, 4)->getStatusCode());
        self::assertSame(403, $this->request(self::EDITOR, 0)->getStatusCode());
    }

    /**
     * @return list<string> Uid of the content element before the position, or "top" of the column
     */
    private function getPositions(int $user, int $pageId, string $url = 'https://example.com/'): array
    {
        $response = $this->request($user, $pageId, $url);
        self::assertSame(200, $response->getStatusCode());
        $document = new \DOMDocument();
        @$document->loadHTML((string)$response->getBody());
        $xpath = new \DOMXPath($document);

        $positions = [];
        foreach ($xpath->query('//typo3-backend-new-content-element-wizard-button[@url]') ?: [] as $button) {
            $element = $xpath->query('ancestor::*[contains(@class, "t3js-page-ce") and not(contains(@class, "t3js-page-new-ce"))][1]', $button)->item(0);
            self::assertInstanceOf(\DOMElement::class, $element);
            self::assertSame(1, $xpath->query('*[contains(@class, "t3js-page-ce-dropzone-available")]', $element)->length);
            self::assertSame(1, $xpath->query('ancestor::*[@data-colpos][1]', $button)->length);
            $container = $xpath->query('ancestor::*[@data-colpos][1]/ancestor::*[@data-uid and contains(@class, "t3js-page-ce")][1]', $button)->item(0);
            $positions[] = ($element->getAttribute('data-uid') ?: 'top')
                . ($container instanceof \DOMElement ? ' in ' . $container->getAttribute('data-uid') : '');
        }
        return $positions;
    }

    private function request(int $user, int $pageId, string $url = 'https://example.com/'): ResponseInterface
    {
        $backendUser = $this->setUpBackendUser($user);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        $request = (new ServerRequest('https://example.com/typo3/'))
            ->withQueryParams(['id' => $pageId, 'url' => $url])
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('route', new Route('/', ['packageName' => 'w3code/w3c-pagebuilder']))
            ->withAttribute('site', $this->get(SiteFinder::class)->getSiteByRootPageId(1));
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        return $this->get(PositionsController::class)($request);
    }
}
