<?php

use Illuminate\Support\Facades\Route;

// ======================
//      WEB ROUTES
// ======================
Route::get('/', function () {
    return view('welcome');
});
