<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Producto extends Model
{
    use HasFactory;

    protected $fillable = [
        'categoria_id',
        'codigo',
        'nombre',
        'descripcion',
        'imagen',
        'precio',
        'stock_actual',
        'stock_minimo',
        'activo',
        'visible_catalogo',
    ];



    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock_actual' => 'integer',
            'stock_minimo' => 'integer',
            'activo' => 'boolean',
            'visible_catalogo' => 'boolean',
        ];
    }

    /**
     * URL pública de la imagen: enlace externo tal cual, o archivo del disco público.
     */
    protected function urlImagen(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->imagen) {
                return null;
            }

            return Str::startsWith($this->imagen, ['http://', 'https://'])
                ? $this->imagen
                : asset('storage/' . ltrim($this->imagen, '/'));
        });
    }

    /**
     * Indica si la imagen es un archivo guardado en el servidor (no un enlace externo).
     */
    public function imagenEsLocal(): bool
    {
        return $this->imagen && ! Str::startsWith($this->imagen, ['http://', 'https://']);
    }

    /**
     * Productos que aparecen en el catálogo: activos y marcados como visibles.
     */
    public function scopeEnCatalogo(Builder $consulta): Builder
    {
        return $consulta->where('activo', true)->where('visible_catalogo', true);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }



    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(
            Proveedor::class,
            'proveedor_producto'
        )->withTimestamps();
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    public function entregas(): BelongsToMany
    {
        return $this->belongsToMany(
            Entrega::class,
            'entrega_producto'
        )->withPivot('cantidad')->withTimestamps();
    }
}