@extends('layouts.app')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/gracias.css') }}">

@section('content')
<div class="container" style="max-width: 600px; margin: 80px auto;">
    <div class="alert alert-success text-center p-5">
        <h2>¡Gracias!</h2>
        <p>El proceso ha finalizado correctamente.<br>
        Si necesitas más información, por favor comunícate con nuestro equipo.</p>
    </div>
</div>
@endsection