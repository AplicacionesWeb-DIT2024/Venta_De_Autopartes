<?php

/* Acá es donde se registran las rutas API para que las registre Laravel. */

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AutopartController;
use App\Http\Controllers\Api\CarritoController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\PushController;

// Rutas para la gestión de autopartes
Route::middleware('auth:sanctum')->prefix('autoparts')->group(function () {
    Route::get('/', [AutopartController::class, 'index']);
    Route::get('/{id}', [AutopartController::class, 'show']);
});

// ABM exclusivo de Empleado
Route::middleware(['auth:sanctum', 'role:empleado'])->prefix('autoparts')->group(function () {
    Route::post('/', [AutopartController::class, 'store']);
    Route::put('/{id}', [AutopartController::class, 'update']);
    Route::delete('/{id}', [AutopartController::class, 'destroy']);
});

// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [RegisterController::class, 'register']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logoutApi']);

// Rutas para la gestión del carrito de compras
Route::middleware('auth:sanctum')->prefix('carrito')->group(function () {
    Route::get('/', [CarritoController::class, 'index']);
    Route::post('/', [CarritoController::class, 'store']);
    Route::put('/{id}', [CarritoController::class, 'update']);
    Route::delete('/{id}', [CarritoController::class, 'destroy']);
    Route::delete('/', [CarritoController::class, 'clear']);
});

// Ruta para confirmar la compra
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/comprar', [CompraController::class, 'procesarCompra']);
});

// MercadoPago (Checkout Pro)
Route::middleware('auth:sanctum')->post('/comprar/mp', [PagoController::class, 'crearPreferencia']);
Route::post('/mp/webhook', [PagoController::class, 'webhook']);

//Rutas para los pedidos
Route::middleware('auth:sanctum')->prefix('pedidos')->group(function () {
    Route::get('/', [PedidoController::class, 'index']);
    Route::get('/{id}/estado', [PagoController::class, 'verificar']);
    Route::get('/{id}', [PedidoController::class, 'show']);
    Route::delete('/{id}', [PedidoController::class, 'destroy']);
});

// Notificaciones push
Route::middleware('auth:sanctum')->prefix('push')->group(function () {
    Route::post('/subscribe', [PushController::class, 'subscribe']);
    Route::delete('/subscribe', [PushController::class, 'unsubscribe']);
});
