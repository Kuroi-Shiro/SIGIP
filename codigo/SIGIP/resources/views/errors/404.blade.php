@extends('errors.layout')

@section('codigo', '404')
@section('titulo', 'Página no encontrada')

@section('mensaje')
@php
    // Registro inexistente (ej. /productos/9999) vs. ruta inexistente. No se expone el mensaje interno.
    $registro = isset($exception) && $exception->getPrevious() instanceof \Illuminate\Database\Eloquent\ModelNotFoundException;
@endphp
@if($registro)
    El registro que busca no existe o fue eliminado.
@else
    La dirección que intentó abrir no existe o fue movida. Revise que esté bien escrita.
@endif
@endsection
