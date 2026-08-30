<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/ecole/inactive', function () {
    return response()->view('ecole.inactive', [], 403);
})->name('ecole.inactive');