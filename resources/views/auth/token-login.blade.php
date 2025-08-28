@extends('layouts.app')

@section('styles')
    {{-- Bootstrap Icons (necesario para que se vean los iconos) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/token-login.css') }}">


@section('content')
{{-- capa visual de la línea diagonal --}}
<div class="bg-cut" aria-hidden="true"></div>

<div class="container login-card with-anim">
    <div class="login-header">
        <div class="login-icon-wrap">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h2 class="login-title">Validar Acceso</h2>
        <p class="login-subtitle">
            <i class="bi bi-info-circle-fill me-1"></i>
            Ingresa tu <strong>cédula</strong> y confirma el <strong>token</strong> recibido.
        </p>
    </div>

    <div class="login-fields">
        @if(session('error'))
            <div class="alert alert-danger animate-shake">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('token.login.submit', ['token' => $token]) }}" class="login-form">
            @csrf

            {{-- CÉDULA --}}
            <div class="mb-3 field">
                <label for="cedula" class="form-label">
                    <i class="bi bi-person-vcard-fill me-1"></i> Cédula
                </label>
                <div class="input-with-icon">
                    <i class="bi bi-123 input-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="cedula"
                        class="form-control focus-bounce"
                        id="cedula"
                        required
                        inputmode="numeric"
                        maxlength="10"
                        pattern="[0-9]*"
                        autocomplete="off"
                        placeholder="Tu cédula (10 dígitos)"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                    >
                </div>
            </div>

            {{-- TOKEN --}}
            <div class="mb-3 field">
                <label for="token" class="form-label">
                    <i class="bi bi-check-square-fill me-1"></i> Token
                </label>
                <div class="input-with-icon">
                    <i class="bi bi-shield-lock-fill input-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        class="form-control readonly-ghost"
                        id="token"
                        name="token"
                        value="{{ $token }}"
                        readonly
                    >
                </div>
                <div class="tiny-hint">
                    <i class="bi bi-lightning-charge-fill me-1"></i>
                    Este token expira; úsalo pronto.
                </div>
            </div>

            {{-- BOTÓN --}}
            <button type="submit" class="btn btn-primary w-100 btn-validate">
                <span class="btn-sheen" aria-hidden="true"></span>
                <i class="bi bi-shield-check me-2"></i>
                <span class="btn-label">Validar</span>
            </button>
        </form>
    </div>
</div>
@endsection
