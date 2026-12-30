<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;

class ApodController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('views.apod.index', []);
    }
}
