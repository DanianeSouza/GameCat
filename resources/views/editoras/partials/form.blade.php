{{-- Campos do formulário de editora (criar e editar). $editora = null ao criar. --}}
@php $editora = $editora ?? null; @endphp

<div>
    <label for="nome" class="field-label">Nome da editora</label>
    <input id="nome" type="text" name="nome" value="{{ old('nome', $editora->nome ?? '') }}" class="field-input"
        maxlength="120" required autofocus @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
    @include('partials.erro', ['campo' => 'nome'])
    <p class="field-help">Ex.: Ubisoft, Electronic Arts, Nintendo. As editoras importadas da RAWG também podem ser corrigidas aqui.</p>
</div>
