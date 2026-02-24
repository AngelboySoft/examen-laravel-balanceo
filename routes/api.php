<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\SolicitudController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/login', [AuthController::class , 'login']);
Route::post('/configuracion', [ConfiguracionController::class , 'store']);

// Rutas del Dashboard
Route::get('/solicitudes', [SolicitudController::class , 'index']);
Route::post('/solicitudes', [SolicitudController::class , 'store']);
Route::put('/solicitudes/cancelar/{id}', [SolicitudController::class , 'cancelar']);
Route::get('/reporte/excel', [SolicitudController::class , 'reporteExcel']);


Route::get('/reporte/html', [SolicitudController::class , 'reporteHTML']);