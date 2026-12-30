<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;

class SpaceWeatherController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('views.space-weather.index', []);
    }
}
