<?php

use App\Http\Controllers\Public\Redirection\RedirectionController;
use Illuminate\Support\Facades\Route;

Route::get('redirections', [RedirectionController::class, 'get']);
