<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;
use App\Discover\Discover;

class HomeController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('views.discover.index', ['slides' => app(Discover::class)->content()?->slides ?? []]);
    }
}
