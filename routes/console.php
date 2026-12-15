<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('luckyplay:rounds-tick')->everyMinute();
Schedule::command('luckyplay:reconcile-wallets')->hourly();
Schedule::command('horizon:snapshot')->everyFiveMinutes();
