<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\EventListener;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Backend\Template\Components\ModifyButtonBarEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Page\PageRenderer;
use W3code\W3cPagebuilder\Service\PaletteRenderer;

/**
 * The "Preview" module (EXT:viewpage) has no event of its own: this one is dispatched
 * for all modules before their page is rendered.
 */
#[AsEventListener('w3c-pagebuilder/add-palette-to-preview-module')]
final class AddPaletteToPreviewModule
{
    public function __construct(
        private readonly PaletteRenderer $paletteRenderer,
        private readonly PageRenderer $pageRenderer,
    ) {}

    public function __invoke(ModifyButtonBarEvent $event): void
    {
        // The event only has the request since TYPO3 14
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $route = $request instanceof ServerRequestInterface ? $request->getAttribute('route') : null;
        if ($route instanceof Route && $route->getOption('_identifier') === 'page_preview') {
            $this->pageRenderer->addFooterData($this->paletteRenderer->renderForPreviewModule($request));
        }
    }
}
