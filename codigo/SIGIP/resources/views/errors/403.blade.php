@extends('errors.layout')

@section('codigo', '403')
@section('titulo', 'Acceso denegado')

@section('mensaje')
@php
    // Si el middleware/abort() trae un mensaje propio en español, se muestra; si no, uno genérico.
    $texto = trim((string) (isset($exception) ? $exception->getMessage() : ''));
    if ($texto === '' || $texto === 'This action is unauthorized.') {
        $texto = 'No cuenta con permisos para acceder a esta sección.';
    }
@endphp
{{ $texto }} Si considera que se trata de un error, comuníquese con el administrador.
@endsection
