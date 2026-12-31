<?php

use Illuminate\Support\Facades\Route;
use MohamedLamineTbal\FastForward\ChangeDateController;

Route::post('/_fast-forward', ChangeDateController::class)
    ->middleware('web')
    ->name('fast-forward');
