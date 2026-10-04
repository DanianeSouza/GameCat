{{--
    Campos do formulário de estúdio (criar e editar).
    $estudio = null ao criar; o estúdio existente ao editar.
--}}
@php $estudio = $estudio ?? null; @endphp

<div class="grid gap-6 sm:grid-cols-[10rem_minmax(0,1fr)]">
    <div>
        <span class="field-label">Logo</span>
        <label class="upload-box h-40 w-40">
            <input type="file" name="logo" accept="image/*" data-preview="#preview-logo" aria-describedby="ajuda-logo">
            <img id="preview-logo" alt="Pré-visualização do logo" class="absolute inset-0 h-full w-full object-cover"
                @if ($estudio && $estudio->logo) src="{{ asset('storage/' . $estudio->logo) }}" @else hidden @endif>
            <span data-upload-placeholder class="flex flex-col items-center gap-2" @if ($estudio && $estudio->logo) hidden @endif>
                <i data-lucide="image-plus" class="h-7 w-7"></i>
                <span class="text-xs font-bold">Escolher imagem</span>
            </span>
        </label>
        <p id="ajuda-logo" class="field-help">JPG, PNG ou WEBP, até 2 MB.</p>
        @include('partials.erro', ['campo' => 'logo'])
    </div>

    <div class="space-y-5">
        <div>
            <label for="nome" class="field-label">Nome do Estúdio</label>
            <input id="nome" type="text" name="nome" value="{{ old('nome', $estudio->nome ?? '') }}" class="field-input"
                maxlength="100" required @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
            @include('partials.erro', ['campo' => 'nome'])
        </div>

        <div>
            <label for="localizacao" class="field-label">Localização <span class="normal-case tracking-normal font-medium">(opcional)</span></label>
            <div class="field-search">
                <i data-lucide="map-pin"></i>
                <input id="localizacao" type="text" name="localizacao" value="{{ old('localizacao', $estudio->localizacao ?? '') }}"
                    class="field-input h-auto py-3" placeholder="Cidade, País" maxlength="120"
                    @error('localizacao') aria-invalid="true" aria-describedby="erro-localizacao" @enderror>
            </div>
            @include('partials.erro', ['campo' => 'localizacao'])
        </div>
    </div>
</div>
