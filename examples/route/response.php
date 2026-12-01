<?php

declare(strict_types=1);

use think\facade\Route;

Route::get('response/success', 'app\controller\ResponseDemo::success');
Route::get('response/created', 'app\controller\ResponseDemo::created');
Route::get('response/no-content', 'app\controller\ResponseDemo::noContent');
Route::get('response/fail', 'app\controller\ResponseDemo::fail');
Route::get('response/validation', 'app\controller\ResponseDemo::validation');
Route::get('response/enum', 'app\controller\ResponseDemo::enumMessage');
Route::get('response/paginate', 'app\controller\ResponseDemo::paginate');
Route::get('response/exception', 'app\controller\ResponseDemo::exception');
Route::get('response/strict', 'app\controller\ResponseDemo::strict');
