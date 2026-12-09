<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kos:generate-invoices')->monthlyOn(1, '00:05');
