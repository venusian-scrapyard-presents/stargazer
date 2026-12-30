<?php

return [
    'default' => env('DEFAULT_PAINTING_ENGINE'),

    /*
    |----------------------------------------------------------------------
    | Text Library
    |----------------------------------------------------------------------
    |
    | The painting library that sets text when the default one has no font
    | engine of its own, as a graphics language has none. It sets each
    | line, and its own painter makes the line into the mask the default
    | library lays down. A library that sets its own text never reads this.
    |
    */
    'text' => env('PAINTING_TEXT_LIBRARY'),
    'libraries' => [],

    /*
    |----------------------------------------------------------------------
    | Shader Compilers
    |----------------------------------------------------------------------
    |
    | The drivers that compile a shader's portable source for the shading
    | language a painter reads, by the names their packages register, in
    | the order you prefer them. An installed package does nothing until it
    | is named here. Separate them with commas in the environment.
    |
    */
    'compilers' => array_values(array_filter(array_map('trim', explode(',', (string) env('SHADER_COMPILERS', ''))))),

    /*
    |----------------------------------------------------------------------
    | Shader Cache
    |----------------------------------------------------------------------
    |
    | The folder what shaders compiled to is kept in, so the next boot
    | compiles none it has compiled before. A changed source, compiler or
    | option is compiled and kept anew. The folder may be deleted at any
    | time. Leave it empty to compile on every boot.
    |
    */
    'shader-cache' => env('SHADER_CACHE', storage_path('framework/shaders')),

    /*
    |----------------------------------------------------------------------
    | Shader Sets
    |----------------------------------------------------------------------
    |
    | The shader sets a painter that takes shaders is handed as it is made,
    | by the names their packages register, each 'whole' to compile them
    | all before the first frame or 'lazily' to compile each shader when a
    | draw first needs it. A painter that takes no shaders is handed none.
    | A set named here that no package registered stops the application
    | as it boots.
    |
    */
    'shaders' => [],
];
