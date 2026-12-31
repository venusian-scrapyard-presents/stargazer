<?php

use Surface\Toolkits\Menus\About;
use Surface\Toolkits\Menus\Menu;
use Surface\Toolkits\Menus\MenuBar;
use Surface\Toolkits\Menus\Separator;
use Surface\Toolkits\Menus\StandardItem;

return [
    /*
    |----------------------------------------------------------------------
    | Default Toolkit
    |----------------------------------------------------------------------
    |
    | The toolkit the 'toolkit' shell boots on, by the name its package
    | registers. None is chosen for you: an installed package does nothing
    | until it is named here.
    |
    */
    'default' => env('UI_TOOLKITS_DEFAULT_LIBRARY'),

    /*
    |----------------------------------------------------------------------
    | Starting Route
    |----------------------------------------------------------------------
    |
    |
    |
    |
    |
    */
    'starting_route' => env('UI_TOOLKITS_STARTING_ROUTE', '/'),

    /*
    |----------------------------------------------------------------------
    | Primary Window
    |----------------------------------------------------------------------
    |
    | What the 'main' window opens with. Width and height are in points,
    | not pixels. 'bordered' is the titlebar, its buttons and the frame;
    | 'resizable' is whether the window's edges can be dragged.
    |
    | 'quit_on_close' ends the application when this window closes. Turn
    | it off for an application that lives on without its window; it then
    | ends on Quit alone. Either way the window's closing is posted as
    | Surface\Contracts\Toolkits\Mail\WindowClosed for the app to hear.
    |
    */
    'window' => [
        'title' => env('UI_TOOLKITS_WINDOW_TITLE', env('APP_TITLE', env('APP_NAME', 'Stargazer'))),
        'width' => (int) env('UI_TOOLKITS_WINDOW_WIDTH', 1024),
        'height' => (int) env('UI_TOOLKITS_WINDOW_HEIGHT', 768),
        'bordered' => true,
        'resizable' => true,
        'quit_on_close' => true,
    ],

    /*
    |----------------------------------------------------------------------
    | Menus
    |----------------------------------------------------------------------
    |
    | 'default' defines the initial menu bar conjured for 'main' and
    | inherited by other windows; null for none. 'aliases' defines named
    | menu bars windows can swap to at runtime via $kit->setMenu('alias').
    |
    | A menu written here posts mail when an item with an id is chosen. It
    | cannot hold a callback, because a closure cannot be cached.
    |
    |   use Surface\Toolkits\Menus\Item;
    |
    |   Menu::make('File', Item::make('Open', 'file.open')->shortcut('Primary+O')),
    |
    */
    'menus' => [
        'default' => MenuBar::make(
            Menu::application(
                About::panel(name: (string) env('APP_NAME', 'Stargazer'), version: (string) env('APP_VERSION', '0.1.0')),
                Separator::make(),
                // Settings posts MenuItemClicked with this id; AppServiceProvider opens /settings for it.
                StandardItem::preferences(id: 'app.settings'),
                Separator::make(),
                StandardItem::hide(),
                StandardItem::quit(),
            ),
            StandardItem::editMenu(),
        ),
        'aliases' => [],
    ],

    /*
    |----------------------------------------------------------------------
    | Sharp Templates
    |----------------------------------------------------------------------
    |
    | Component folders searched (in order) under the Sharp resources path
    | when resolving a component tag such as <StoryDrawer> or <SgLayout>.
    |
    */
    'sharp' => [
        'components' => ['components', 'layouts'],
    ],

    /*
    |----------------------------------------------------------------------
    | Libraries
    |----------------------------------------------------------------------
    |
    | Each package merges its own settings here, under its name.
    |
    */
    'libraries' => [
        // Qt on Linux draws its own scroll bars; on macOS they are the system's.
        'qt' => ['stylesheet' => PHP_OS_FAMILY === 'Linux' ? asset_path('qt/stargazer.qss') : null],
    ],
];
