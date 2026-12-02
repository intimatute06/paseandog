<?php

use App\Http\Controllers\Dueno\AlternativaController as DuenoAlternativaController;
use App\Http\Controllers\Admin\AlternativaController;
use App\Http\Controllers\Admin\ActividadCompensacionController;
use App\Http\Controllers\Admin\DietaController;
use App\Http\Controllers\Admin\EnfermedadController;
use App\Http\Controllers\Admin\EtapaController;
use App\Http\Controllers\Admin\RazaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Dueno\AgendaController;
use App\Http\Controllers\Dueno\ContactoController;
use App\Http\Controllers\Dueno\HorarioController;
use App\Http\Controllers\Dueno\PerroController;
use App\Http\Controllers\Dueno\PerroEnfermedadController;
use App\Http\Controllers\Dueno\ReporteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function (Request $request) {
        return $request->user()->rol === 'admin'
            ? redirect('/admin/razas')
            : redirect()->route('dueno.agenda.index');
    })->name('dashboard');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('razas', RazaController::class)->except(['show']);
    Route::resource('etapas', EtapaController::class)->except(['show']);
    Route::resource('enfermedades', EnfermedadController::class)
        ->except(['show'])
        ->parameters(['enfermedades' => 'enfermedad']);
    Route::resource('dietas', DietaController::class)->except(['show']);
    Route::resource('actividades', ActividadCompensacionController::class)
        ->except(['show'])
        ->parameters(['actividades' => 'actividad']);

    Route::resource('alternativas', AlternativaController::class)->except(['show']);
    Route::resource('usuarios', UsuarioController::class)
        ->only(['index', 'edit', 'update'])
        ->parameters(['usuarios' => 'usuario']);
});

Route::middleware(['auth'])->prefix('dueno')->name('dueno.')->group(function () {
    Route::resource('perros', PerroController::class)->except(['show']);
    Route::resource('perros.enfermedades', PerroEnfermedadController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['enfermedades' => 'registro']);
    Route::get('horario', [HorarioController::class, 'index'])->name('horario.index');
    Route::put('horario/horas', [HorarioController::class, 'actualizarHoras'])->name('horario.horas');
    Route::post('horario', [HorarioController::class, 'store'])->name('horario.store');
    Route::delete('horario/{horario}', [HorarioController::class, 'destroy'])->name('horario.destroy');
    Route::resource('contactos', ContactoController::class)->except('show');
    Route::get('alternativas',[DuenoAlternativaController::class, 'index'])->name('alternativas.index');
    Route::put('alternativas',[DuenoAlternativaController::class, 'guardar'])->name('alternativas.guardar');
    Route::get('agenda',[AgendaController::class,'index'])->name('agenda.index');
    Route::post('agenda',[AgendaController::class,'generar'])->name('agenda.generar');
    Route::put('agenda/perro/{registro}', [AgendaController::class, 'marcar'])->name('agenda.marcar');
    Route::get('agenda/evento/{evento}', [AgendaController::class, 'evento'])->name('agenda.evento');
    Route::put('agenda/evento/{evento}', [AgendaController::class, 'guardarEvento'])->name('agenda.guardar');
    Route::get('reporte', [ReporteController::class, 'index'])->name('reporte.index');
});




require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
