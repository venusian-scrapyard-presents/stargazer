<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;
use App\Discover\DiscoverContent;

class StargazerHomeController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('discover.index', ['slides' => app(DiscoverContent::class)->slides]);
    }
}
