<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;

class SearchController
{
    /**
     * The results for what was typed in the sidebar's search field, among what was picked beside
     * it: $kind is its index (0 for all of them).
     *
     * @throws ReflectionException
     */
    public function index(string $query = '', int $kind = 0): void
    {
        View::render('views.search.index', ['query' => $query, 'kind' => $kind]);
    }
}
