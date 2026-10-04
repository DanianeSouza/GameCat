@extends('layouts.dashboard')

@section('content')
    <h1 class="page-title-center">Editar Estúdio</h1>

    <div class="form-card form-card-centered">
        <form method="POST" action="{{ route('estudios.update', $estudio->id) }}" enctype="multipart/form-data"
            onsubmit="return confirm('Confirmas as alterações a este estúdio?')">
            @csrf
            @method('PUT')

            <label class="upload-dropzone">
                <input type="file" name="logo" accept="image/*" class="upload-input">
                @if ($estudio->logo)
                    <img src="{{ asset('storage/' . $estudio->logo) }}" class="upload-preview" alt="Logo atual">
                @else
                    <span class="upload-plus">+</span>
                    <span class="upload-label">LOGO</span>
                @endif
            </label>

            <div class="mb-3">
                <label class="form-label">Nome do Estúdio</label>
                <input type="text" name="nome" value="{{ old('nome', $estudio->nome) }}" class="form-control" required>
            </div>
            @error('nome')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <div class="form-actions">
                <a href="{{ route('estudios.index') }}" class="btn btn-outline-light">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar Alterações</button>
            </div>
        </form>
    </div>
@endsection
