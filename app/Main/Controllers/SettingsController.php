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
        View::render('views.settings.index', []);
    }

    /**
     * @throws ReflectionException
     */
    public function apiKey(): void
    {
        View::render('views.settings.api-key', []);
    }

    /**
     * @throws ReflectionException
     */
    public function timezone(): void
    {
        View::render('views.settings.timezone', []);
    }

    /**
     * @throws ReflectionException
     */
    public function storedData(): void
    {
        View::render('views.settings.stored-data', []);
    }

    /**
     * @throws ReflectionException
     */
    public function credits(): void
    {
        View::render('views.settings.credits', ['vendors' => Credits::vendors()]);
    }
}
