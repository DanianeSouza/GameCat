@extends('layouts.dashboard')

@section('content')
    <h1 class="page-title-center">Novo Estúdio</h1>

    <div class="form-card form-card-centered">
        <form method="POST" action="{{ route('estudios.store') }}" enctype="multipart/form-data">
            @csrf

            <label class="upload-dropzone">
                <input type="file" name="logo" accept="image/*" class="upload-input">
                <span class="upload-plus">+</span>
                <span class="upload-label">LOGO</span>
            </label>

            <div class="mb-3">
                <label class="form-label">Nome do Estúdio</label>
                <input type="text" name="nome" value="{{ old('nome') }}" class="form-control" required>
            </div>
            @error('nome')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <div class="form-actions">
                <a href="{{ route('estudios.index') }}" class="btn btn-outline-light">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar Estúdio</button>
            </div>
        </form>
    </div>
@endsection
