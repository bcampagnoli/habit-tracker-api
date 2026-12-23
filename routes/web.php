<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn(): array => [config('app.name')]);

// Limite de 5 tentativas por minuto, por IP, em cada rota
Route::middleware('guest')->group(function(){
    Route::post('/api/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
    Route::post('/api/login', [AuthController::class, 'login'])->middleware('throttle:5,1,login');
});
