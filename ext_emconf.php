<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Page Builder',
    'description' => 'Palette of content elements for the page and preview modules: drag them into the page.',
    'category' => 'be',
    'author' => 'Mehdi Guermazi',
    'author_email' => 'mehdi.guermazi@w3code.tn',
    'author_company' => 'W3code',
    'state' => 'stable',
    'version' => '14.0.1',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'container' => '4.1.0-4.99.99',
            'viewpage' => '13.4.0-14.3.99',
        ],
    ],
];
