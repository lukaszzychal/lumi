<?php

use App\Features\Messaging\QueueDueReminders;
use Illuminate\Support\Facades\Schedule;

// Reminders: every five minutes, claim due visits and queue one SMS job each (idempotent, see QueueDueReminders).
Schedule::call(fn () => app(QueueDueReminders::class)())->name('sms-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
