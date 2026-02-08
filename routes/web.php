<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('projects.create');
});

Route::resource('projects', \App\Http\Controllers\ProjectController::class);
