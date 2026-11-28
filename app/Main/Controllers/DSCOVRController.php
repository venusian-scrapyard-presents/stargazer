<?php

namespace App\Main\Controllers;

use ReflectionException;
use Surface\Toolkits\View;

class DSCOVRController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('dscovr.index', []);
    }
}
