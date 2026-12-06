<?php

declare(strict_types=1);

use think\facade\Route;

Route::get('users', 'UserController/index');
Route::get('users/show', 'UserController/show');
Route::get('users/html', 'UserController/html');
