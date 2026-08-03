<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('notifications:requeue-stale')->everyFiveMinutes()->withoutOverlapping();
