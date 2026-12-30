<?php

use Illuminate\Support\Facades\Schedule;

// organisations without a login are asked, and deleted after the grace days
Schedule::command('accounts:prune-inactive')->dailyAt('03:00')->withoutOverlapping()->onOneServer();

// the newsletter with the offers published since the last one: daily, or weekly per subscriber
Schedule::command('newsletter:send')->dailyAt('07:00')->withoutOverlapping()->onOneServer();
