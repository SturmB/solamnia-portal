<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Services
    |--------------------------------------------------------------------------
    |
    | The Services a Member can open from the dashboard, in display order.
    | Public links only — never put credentials or tokens here.
    |
    */

    'services' => [
        ['name' => 'Plex', 'description' => 'Watch movies and shows', 'url' => 'https://app.plex.tv', 'monitor' => 1],
        ['name' => 'Requests', 'description' => 'Request a movie or show', 'url' => 'https://requests.solamnia.tv', 'monitor' => 34],
        ['name' => 'E-books', 'description' => 'Find your next read', 'url' => 'https://books.solamnia.tv', 'monitor' => 35],
        ['name' => 'Audiobooks', 'description' => 'Listen to your next book', 'url' => 'https://audiobooks.solamnia.tv', 'monitor' => 24],
        ['name' => 'Recipes', 'description' => 'Find something good to cook', 'url' => 'https://recipes.solamnia.tv', 'monitor' => 26],
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown
    |--------------------------------------------------------------------------
    |
    | Rendering options shared by Knowledge Base articles and archived
    | newsletters displayed within the Member portal.
    |
    */

    'markdown' => [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
        'table' => [
            'wrap' => [
                'enabled' => true,
                'attributes' => ['class' => 'kb-table'],
            ],
        ],
    ],
];
