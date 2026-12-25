<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\Service;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Renders the element that the JavaScript module turns into the palette.
 *
 * The content elements themselves are read in the browser from the "new content element"
 * wizard of TYPO3. Permissions, TSconfig, backend layout restrictions and event listeners
 * of other extensions therefore apply to the palette exactly like to the wizard.
 */
final class PaletteRenderer
{
    private const LABELS = [
        'palette.title',
        'palette.usage',
        'palette.expand',
        'palette.collapse',
        'palette.error',
        'position.insert',
        'position.column',
        'position.choose',
        'position.none',
        'position.error',
        'preview.otherPage',
    ];

    public function __construct(
        private readonly PageRenderer $pageRenderer,
        private readonly UriBuilder $uriBuilder,
    ) {}

    public function renderForPageModule(ServerRequestInterface $request): string
    {
        return $this->render($request, 'palette');
    }

    public function renderForPreviewModule(ServerRequestInterface $request): string
    {
        return $this->render($request, 'preview', [
            'positions-url' => (string)$this->uriBuilder->buildUriFromRoute(
                'ajax_w3c_pagebuilder_positions',
                ['id' => $this->getPageId($request)]
            ),
        ]);
    }

    /**
     * @param array<string, string> $attributes
     */
    private function render(ServerRequestInterface $request, string $type, array $attributes = []): string
    {
        $pageId = $this->getPageId($request);
        $options = BackendUtility::getPagesTSconfig($pageId)['mod.']['web_layout.']['pagebuilder.'] ?? [];
        if ($pageId <= 0 || ($options['disabled'] ?? false)) {
            return '';
        }

        $this->pageRenderer->loadJavaScriptModule('@w3code/w3c-pagebuilder/' . $type . '.js');
        $this->pageRenderer->addCssFile('EXT:w3c_pagebuilder/Resources/Public/Css/palette.css');

        $labels = [];
        foreach (self::LABELS as $key) {
            $labels[$key] = $this->getLanguageService()->sL(
                'LLL:EXT:w3c_pagebuilder/Resources/Private/Language/locallang.xlf:' . $key
            );
        }
        $attributes['labels'] = json_encode($labels, JSON_THROW_ON_ERROR);
        if ($options['hideNewContentButton'] ?? false) {
            $attributes['hide-new-content-button'] = 'true';
        }
        $tag = 'w3c-pagebuilder-' . $type;
        return '<' . $tag . ' ' . GeneralUtility::implodeAttributes($attributes, true) . '></' . $tag . '>';
    }

    private function getPageId(ServerRequestInterface $request): int
    {
        $parsedBody = $request->getParsedBody();
        return (int)($request->getQueryParams()['id'] ?? (is_array($parsedBody) ? $parsedBody['id'] ?? 0 : 0));
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
