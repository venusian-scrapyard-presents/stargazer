<?php

namespace App\Main\Controllers;

use App\Settings\Credits;
use ReflectionException;
use Surface\Toolkits\View;

class SettingsController
{
    /**
     * @throws ReflectionException
     */
    public function index(): void
    {
        View::render('settings.index', []);
    }

    /**
     * @throws ReflectionException
     */
    public function apiKey(): void
    {
        View::render('settings.api-key', []);
    }

    /**
     * @throws ReflectionException
     */
    public function timezone(): void
    {
        View::render('settings.timezone', []);
    }

    /**
     * @throws ReflectionException
     */
    public function credits(): void
    {
        View::render('settings.credits', ['vendors' => Credits::vendors()]);
    }
}
