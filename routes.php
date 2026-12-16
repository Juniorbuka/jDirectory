<?php

use Illuminate\Support\Facades\Route;
use Jevo\JDirectory\Controller;
use Jevo\JDirectory\SettingsController;

Route::get('', [Controller::class, 'index'])
->name('directory::index');

Route::get('settings', [SettingsController::class, 'index'])
->name('directory::settings');

Route::get('show/{container}/{folder?}', [Controller::class, 'show'])
->whereNumber('container')
->whereNumber('folder')
->name('directory::show');

Route::post('action', [Controller::class, 'action'])
->name('directory::action');

Route::post('limit/{container}', [Controller::class, 'setLimit'])
->whereNumber('container')
->name('directory::limit');
