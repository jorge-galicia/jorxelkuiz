<?php

use Illuminate\Support\Facades\Schedule;

// En cPanel: cron cada minuto con `php artisan schedule:run`.
Schedule::command('kuiz:limpiar')->dailyAt('04:00');
