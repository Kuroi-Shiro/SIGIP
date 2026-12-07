<?php
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\EntregaReporteController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;


Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

// Vista previa de las páginas de error (solo en entorno local): /errores/403, /errores/404, ...
if (app()->environment('local')) {
    Route::get('/errores/{codigo}', fn (int $codigo) => abort($codigo))
        ->whereIn('codigo', [403, 404, 419, 429, 500, 503]);
}

Route::middleware(['auth', 'verified'])->group(function () {
 Route::get('/dashboard',[DashboardController::class,'index'])->name('dashboard');
 Route::get('/catalogo',[CatalogoController::class,'index'])->name('catalogo.index');
 Route::get('/catalogo/descargar',[CatalogoController::class,'descargar'])->name('catalogo.descargar');
 Route::put('/catalogo',[CatalogoController::class,'actualizar'])->name('catalogo.actualizar');
 Route::get('/productos',[ProductoController::class,'index'])->name('productos.index');
 Route::middleware('admin')->group(function () {
  Route::put('/dashboard/estadisticas',[DashboardController::class,'guardarEstadisticas'])->name('dashboard.estadisticas');
  Route::get('/productos/create',[ProductoController::class,'create'])->name('productos.create');
  Route::post('/productos',[ProductoController::class,'store'])->name('productos.store');
  Route::get('/productos/{producto}/edit',[ProductoController::class,'edit'])->name('productos.edit');
  Route::put('/productos/{producto}',[ProductoController::class,'update'])->name('productos.update');
  Route::patch('/productos/{producto}/archivar',[ProductoController::class,'archivar'])->name('productos.archivar');
  Route::patch('/productos/{producto}/restaurar',[ProductoController::class,'restaurar'])->name('productos.restaurar');
  Route::delete('/productos/{producto}',[ProductoController::class,'destroy'])->name('productos.destroy');
  Route::resource('categorias',CategoriaController::class);
  Route::patch('/categorias/{categoria}/archivar',[CategoriaController::class,'archivar'])->name('categorias.archivar');
  Route::patch('/categorias/{categoria}/restaurar',[CategoriaController::class,'restaurar'])->name('categorias.restaurar');
  Route::resource('proveedores',ProveedorController::class)->parameters(['proveedores'=>'proveedor']);
  Route::patch('/proveedores/{proveedor}/archivar',[ProveedorController::class,'archivar'])->name('proveedores.archivar');
  Route::patch('/proveedores/{proveedor}/restaurar',[ProveedorController::class,'restaurar'])->name('proveedores.restaurar');
  Route::resource('usuarios',UsuarioController::class);
  Route::patch('/usuarios/{usuario}/archivar',[UsuarioController::class,'archivar'])->name('usuarios.archivar');
  Route::patch('/usuarios/{usuario}/restaurar',[UsuarioController::class,'restaurar'])->name('usuarios.restaurar');
 });
 Route::get('/productos/{producto}',[ProductoController::class,'show'])->name('productos.show');
 Route::get('/movimientos',[MovimientoController::class,'index'])->name('movimientos.index');
 Route::get('/movimientos/create',[MovimientoController::class,'create'])->name('movimientos.create');
 Route::post('/movimientos',[MovimientoController::class,'store'])->name('movimientos.store');
 Route::get('/movimientos/{movimiento}',[MovimientoController::class,'show'])->name('movimientos.show');
 Route::middleware('admin')->group(function () {
  Route::get('/movimientos/{movimiento}/edit',[MovimientoController::class,'edit'])->name('movimientos.edit');
  Route::put('/movimientos/{movimiento}',[MovimientoController::class,'update'])->name('movimientos.update');
  Route::patch('/movimientos/{movimiento}/cancelar',[MovimientoController::class,'cancelar'])->name('movimientos.cancelar');
 });
 // IMPORTANTE: antes del resource, para que /entregas/reporte no se tome como /entregas/{entrega}
 Route::get('/entregas/reporte',[EntregaReporteController::class,'index'])->name('entregas.reporte');
 Route::get('/entregas/reporte/pdf',[EntregaReporteController::class,'pdf'])->name('entregas.reporte.pdf');
 Route::resource('entregas',EntregaController::class)->except('destroy');
 Route::delete('/entregas/{entrega}',[EntregaController::class,'destroy'])->middleware('admin')->name('entregas.destroy');
});
