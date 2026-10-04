@extends('layouts.dashboard')

@section('content')
    <h1 class="page-title-center">Editar Jogo</h1>

    <div class="form-card form-card-split">
        <form method="POST" action="{{ route('jogos.update', $jogo->id) }}" enctype="multipart/form-data"
            class="form-split-grid" onsubmit="return confirm('Confirmas as alterações a este jogo?')">
            @csrf
            @method('PUT')

            <label class="upload-dropzone upload-dropzone-rect">
                <input type="file" name="capa" accept="image/*" class="upload-input">
                @if ($jogo->capa)
                    <img src="{{ asset('storage/' . $jogo->capa) }}" class="upload-preview" alt="Capa atual">
                @else
                    <span class="upload-plus">+</span>
                    <span class="upload-label">CAPA</span>
                @endif
            </label>

            <div class="form-split-fields">
                <div class="mb-3">
                    <label class="form-label">Título do Jogo</label>
                    <input type="text" name="nome" value="{{ old('nome', $jogo->nome) }}" class="form-control" required>
                </div>
                @error('nome')
                    <p class="text-danger">{{ $message }}</p>
                @enderror

                <div class="form-grid-2col">
                    <div class="mb-3">
                        <label class="form-label">Estúdio</label>
                        <select name="estudio_id" class="form-control" required>
                            @foreach ($estudios as $estudio)
                                <option value="{{ $estudio->id }}" {{ $jogo->estudio_id == $estudio->id ? 'selected' : '' }}>
                                    {{ $estudio->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Data Lançamento</label>
                        <input type="date" name="data_lancamento" value="{{ old('data_lancamento', $jogo->data_lancamento) }}"
                            class="form-control" required>
                    </div>
                </div>
                @error('estudio_id')
                    <p class="text-danger">{{ $message }}</p>
                @enderror
                @error('data_lancamento')
                    <p class="text-danger">{{ $message }}</p>
                @enderror

                <div class="form-grid-2col">
                    <div class="mb-3">
                        <label class="form-label">Género</label>
                        <input type="text" name="genero" value="{{ old('genero', $jogo->genero) }}" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">PEGI</label>
                        <input type="text" name="pegi" value="{{ old('pegi', $jogo->pegi) }}" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Plataforma</label>
                    <select name="plataforma" class="form-control">
                        <option value="Xbox One" {{ $jogo->plataforma == 'Xbox One' ? 'selected' : '' }}>Xbox One</option>
                        <option value="Xbox Series S/X" {{ $jogo->plataforma == 'Xbox Series S/X' ? 'selected' : '' }}>
                            Xbox Series S/X</option>
                    </select>
                </div>

                <div class="form-actions">
                    <a href="{{ route('jogos.porEstudio', $jogo->estudio_id) }}" class="btn btn-outline-light">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar Alterações</button>
                </div>
            </div>
        </form>
    </div>
@endsection
