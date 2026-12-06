<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('comics:sync --pages=2 --top=30')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('comics:import-source komiku')
    ->dailyAt('02:15')
    ->withoutOverlapping();

Schedule::command('comics:import-source ikiru')
    ->dailyAt('02:45')
    ->withoutOverlapping();
