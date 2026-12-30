<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;

class NearEarthObjectsController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('views.neo.index', []);
    }
}
