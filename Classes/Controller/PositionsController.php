<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Context\PageContextFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\BackendLayoutView;
use TYPO3\CMS\Backend\View\Drawing\BackendLayoutRenderer;
use TYPO3\CMS\Backend\View\Drawing\DrawingConfiguration;
use TYPO3\CMS\Backend\View\PageLayoutContext;
use TYPO3\CMS\Backend\View\PageViewMode;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\RouteNotFoundException;
use TYPO3\CMS\Core\Routing\SiteMatcher;
use TYPO3\CMS\Core\Routing\SiteRouteResult;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Returns the columns of a page as rendered by the page module, for the palette of the
 * "Preview" module. The page module itself is not called: it would store the language
 * and view of this request as the last ones the user has chosen.
 */
#[AsController]
final class PositionsController
{
    public function __construct(
        private readonly BackendLayoutView $backendLayoutView,
        private readonly BackendLayoutRenderer $backendLayoutRenderer,
        private readonly SiteMatcher $siteMatcher,
        // Does not exist in TYPO3 13
        private readonly ?PageContextFactory $pageContextFactory = null,
    ) {}

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $pageId = (int)($request->getQueryParams()['id'] ?? 0);
        $pageRecord = BackendUtility::readPageAccess(
            $pageId,
            $this->getBackendUser()->getPagePermsClause(Permission::PAGE_SHOW)
        );
        if ($pageId <= 0 || $pageRecord === false) {
            return new HtmlResponse('', 403);
        }

        $context = $this->createContext(
            $request,
            $pageRecord,
            $this->getLanguageId((string)($request->getQueryParams()['url'] ?? ''))
        );
        return new HtmlResponse($this->backendLayoutRenderer->drawContent($request, $context, false));
    }

    /**
     * @param array<string, mixed> $pageRecord
     */
    private function createContext(ServerRequestInterface $request, array $pageRecord, int $languageId): PageLayoutContext
    {
        $pageId = (int)$pageRecord['uid'];
        $backendLayout = $this->backendLayoutView->getBackendLayoutForPage($pageId);

        // @todo Remove the second part when TYPO3 13 is not supported anymore
        if ($this->pageContextFactory !== null) {
            $pageContext = $this->pageContextFactory->createWithLanguages($request, $pageId, [$languageId], $this->getBackendUser());
            $configuration = DrawingConfiguration::create($backendLayout, $pageContext->pageTsConfig, PageViewMode::LayoutView);
            $configuration->setSelectedLanguageIds([$languageId]);
            $configuration->setShowHidden(true);
            return GeneralUtility::makeInstance(PageLayoutContext::class, $pageContext, $backendLayout, $configuration, $request);
        }
        $configuration = DrawingConfiguration::create($backendLayout, BackendUtility::getPagesTSconfig($pageId), PageViewMode::LayoutView);
        $configuration->setSelectedLanguageId($languageId);
        $configuration->setShowHidden(true);
        return GeneralUtility::makeInstance(PageLayoutContext::class, $pageRecord, $backendLayout, $request->getAttribute('site'), $configuration, $request);
    }

    /**
     * Language of the page shown in the preview
     */
    private function getLanguageId(string $url): int
    {
        if (!GeneralUtility::isValidUrl($url)) {
            return 0;
        }
        try {
            $result = $this->siteMatcher->matchRequest(new ServerRequest($url));
        } catch (RouteNotFoundException) {
            return 0;
        }
        return $result instanceof SiteRouteResult ? (int)$result->getLanguage()?->getLanguageId() : 0;
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
