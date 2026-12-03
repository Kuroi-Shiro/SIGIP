@extends('errors.layout')

@section('codigo', '419')
@section('titulo', 'Su sesión expiró')
@section('mensaje', 'Por seguridad, la página estuvo inactiva demasiado tiempo. Inicie sesión de nuevo para continuar.')

@section('acciones')
    <a class="btn btn-primario" href="{{ url('/login') }}">Iniciar sesión</a>
@endsection
