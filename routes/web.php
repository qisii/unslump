<?php

use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::livewire('/welcome', 'pages.auth')->middleware('guest')->name('login');

Route::group(['middleware' => 'auth'], function(){
    Route::livewire('/', 'pages.dashboard')->name('dashboard');
    Route::livewire('/wrapped', 'pages.wrapped')->name('wrapped');
});


// Route::view('/', 'welcome')->middleware('auth')->name('library'); // temporary
