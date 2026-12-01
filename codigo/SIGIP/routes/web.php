<?php
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\UsuarioController;
use App\Models\Producto;
use App\Models\Movimiento;
use App\Models\Entrega;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));
Route::middleware(['auth', 'verified'])->group(function () {
 Route::get('/dashboard', function () {
  $u=auth()->user();
  if ($u->rol==='Administrador') return view('dashboard.index',['esAdmin'=>true]);
  return view('dashboard.index',[
   'esAdmin'=>false,
   'productosActivos'=>Producto::where('activo',true)->count(),
   'sinStock'=>Producto::where('activo',true)->where('stock_actual',0)->count(),
   'stockBajo'=>Producto::where('activo',true)->whereColumn('stock_actual','<=','stock_minimo')->where('stock_actual','>',0)->count(),
   'entregasPendientes'=>Entrega::where('usuario_id',$u->usuario_id)->where('estado','pendiente')->count(),
   'movimientosMes'=>Movimiento::where('usuario_id',$u->usuario_id)->whereMonth('fecha_movimiento',now()->month)->whereYear('fecha_movimiento',now()->year)->count(),
   'misEntregasRecientes'=>Entrega::with('productos')->where('usuario_id',$u->usuario_id)->latest('fecha_entrega')->limit(5)->get(),
  ]);
 })->name('dashboard');
 Route::get('/productos',[ProductoController::class,'index'])->name('productos.index');
 Route::middleware('admin')->group(function () {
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
  Route::resource('usuarios',UsuarioController::class);
  Route::patch('/usuarios/{usuario}/archivar',[UsuarioController::class,'archivar'])->name('usuarios.archivar');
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
 Route::resource('entregas',EntregaController::class)->except('destroy');
 Route::delete('/entregas/{entrega}',[EntregaController::class,'destroy'])->middleware('admin')->name('entregas.destroy');
});
