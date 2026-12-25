<?php

declare(strict_types=1);

/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace W3code\W3cPagebuilder\EventListener;

use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use W3code\W3cPagebuilder\Service\PaletteRenderer;

#[AsEventListener('w3c-pagebuilder/add-palette-to-page-module')]
final class AddPaletteToPageModule
{
    public function __construct(private readonly PaletteRenderer $paletteRenderer) {}

    public function __invoke(ModifyPageLayoutContentEvent $event): void
    {
        $event->addFooterContent($this->paletteRenderer->renderForPageModule($event->getRequest()));
    }
}
