@extends('errors.layout')

@section('head')
    {{-- Reintenta sola cada 30 s: cuando termine el mantenimiento, la página carga normal. --}}
    <meta http-equiv="refresh" content="30">
@endsection

@section('codigo', '503')
@section('titulo', 'Sistema en mantenimiento')
@section('mensaje', 'Estamos realizando tareas de mantenimiento para mejorar SIGIP. Volveremos en unos minutos.')

@section('acciones')
    <button class="btn btn-primario" type="button" onclick="location.reload()">Reintentar</button>
@endsection

@section('nota', 'Esta página se actualiza automáticamente.')
