<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('projects:close-expired')->dailyAt('00:10');
Schedule::command('collaborations:release-unpaid')->hourly();
Schedule::command('collaborations:auto-confirm')->dailyAt('01:00');
