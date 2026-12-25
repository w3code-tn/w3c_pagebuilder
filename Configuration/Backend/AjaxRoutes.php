<?php

use W3code\W3cPagebuilder\Controller\PositionsController;

return [
    'w3c_pagebuilder_positions' => [
        'path' => '/w3c-pagebuilder/positions',
        'methods' => ['GET'],
        'target' => PositionsController::class,
        'inheritAccessFromModule' => 'page_preview',
    ],
];
