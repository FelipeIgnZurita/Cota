<?php

use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\ObraController;
use App\Http\Controllers\PresupuestoController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('obras', [ObraController::class, 'index'])->name('obras.index');
    Route::get('obras/crear', [ObraController::class, 'create'])->name('obras.create');
    Route::post('obras', [ObraController::class, 'store'])->name('obras.store');
    Route::get('obras/{obra}', [ObraController::class, 'show'])->name('obras.show');
    Route::post('obras/{obra}/estado', [ObraController::class, 'actualizarEstado'])->name('obras.estado');
    Route::post('obras/{obra}/movimientos', [MovimientoController::class, 'store'])->name('obras.movimientos.store');

    Route::get('obras/{obra}/presupuestos/crear', [PresupuestoController::class, 'create'])->name('presupuestos.create');
    Route::post('obras/{obra}/presupuestos', [PresupuestoController::class, 'store'])->name('presupuestos.store');
    Route::get('presupuestos/{presupuesto}', [PresupuestoController::class, 'show'])->name('presupuestos.show');
    Route::get('presupuestos/{presupuesto}/pdf', [PresupuestoController::class, 'pdf'])->name('presupuestos.pdf');
    Route::get('presupuestos/{presupuesto}/editar', [PresupuestoController::class, 'edit'])->name('presupuestos.edit');
    Route::put('presupuestos/{presupuesto}', [PresupuestoController::class, 'update'])->name('presupuestos.update');
    Route::delete('presupuestos/{presupuesto}', [PresupuestoController::class, 'destroy'])->name('presupuestos.destroy');
});

require __DIR__.'/settings.php';
