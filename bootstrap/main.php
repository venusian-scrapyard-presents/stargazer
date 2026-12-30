<?php

use App\Stargazer;
use Voyager\Core\VenusianVoyager;

return  VenusianVoyager::setup(base_path: dirname(__DIR__))
    ->withExceptions()
    ->withSignals()
    ->withMainApplication(Stargazer::class)
    ->create();
