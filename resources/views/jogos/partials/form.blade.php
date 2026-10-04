{{--
    Campos do formulário de jogo (criar e editar).
    $jogo = null ao criar; $estudios = lista para o select;
    $estudioSelecionado = estúdio pré-escolhido ao criar (vindo da página do estúdio).
--}}
@php
    $jogo = $jogo ?? null;
    $estudioAtual = old('estudio_id', $jogo->estudio_id ?? ($estudioSelecionado ?? null));
    $plataformasAtuais = array_map('intval', old('plataformas', $jogo->plataformas_ids ?? []));
@endphp

<div class="grid gap-8 md:grid-cols-[14rem_minmax(0,1fr)]">
    <div>
        <span class="field-label">Capa</span>
        <label class="upload-box aspect-[3/4] w-full max-w-56">
            <input type="file" name="capa" accept="image/*" data-preview="#preview-capa" aria-describedby="ajuda-capa">
            <img id="preview-capa" alt="Pré-visualização da capa" class="absolute inset-0 h-full w-full object-cover"
                @if ($jogo && $jogo->capa) src="{{ asset('storage/' . $jogo->capa) }}" @else hidden @endif>
            <span data-upload-placeholder class="flex flex-col items-center gap-2" @if ($jogo && $jogo->capa) hidden @endif>
                <i data-lucide="image-plus" class="h-8 w-8"></i>
                <span class="text-xs font-bold">Escolher capa</span>
            </span>
        </label>
        <p id="ajuda-capa" class="field-help">JPG, PNG ou WEBP, até 2 MB.</p>
        @include('partials.erro', ['campo' => 'capa'])
    </div>

    <div class="space-y-5">
        <div>
            <label for="nome" class="field-label">Título do Jogo</label>
            <input id="nome" type="text" name="nome" value="{{ old('nome', $jogo->nome ?? '') }}" class="field-input"
                maxlength="150" required @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
            @include('partials.erro', ['campo' => 'nome'])
        </div>

        <div>
            <label for="descricao" class="field-label">Descrição <span class="font-medium tracking-normal normal-case">(opcional)</span></label>
            <textarea id="descricao" name="descricao" rows="4" maxlength="2000" class="field-input min-h-28"
                placeholder="Uma ou duas frases sobre o jogo."
                @error('descricao') aria-invalid="true" aria-describedby="erro-descricao" @enderror>{{ old('descricao', $jogo->descricao ?? '') }}</textarea>
            @include('partials.erro', ['campo' => 'descricao'])
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="estudio_id" class="field-label">Estúdio</label>
                <select id="estudio_id" name="estudio_id" class="field-input" required
                    @error('estudio_id') aria-invalid="true" aria-describedby="erro-estudio_id" @enderror>
                    @unless ($jogo)
                        <option value="">Seleciona...</option>
                    @endunless
                    @foreach ($estudios as $estudio)
                        <option value="{{ $estudio->id }}" @selected($estudioAtual == $estudio->id)>{{ $estudio->nome }}</option>
                    @endforeach
                </select>
                @include('partials.erro', ['campo' => 'estudio_id'])
            </div>

            <div>
                <label for="data_lancamento" class="field-label">Data de lançamento</label>
                <input id="data_lancamento" type="date" name="data_lancamento"
                    value="{{ old('data_lancamento', $jogo->data_lancamento ?? '') }}" class="field-input [color-scheme:dark]" required
                    @error('data_lancamento') aria-invalid="true" aria-describedby="erro-data_lancamento" @enderror>
                @include('partials.erro', ['campo' => 'data_lancamento'])
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <label for="genero" class="field-label">Género</label>
                <input id="genero" type="text" name="genero" value="{{ old('genero', $jogo->genero ?? '') }}" class="field-input"
                    maxlength="100" placeholder="Ex.: RPG"
                    @error('genero') aria-invalid="true" aria-describedby="erro-genero" @enderror>
                @include('partials.erro', ['campo' => 'genero'])
            </div>

            <div>
                <label for="pegi" class="field-label">PEGI</label>
                <select id="pegi" name="pegi" class="field-input"
                    @error('pegi') aria-invalid="true" aria-describedby="erro-pegi" @enderror>
                    <option value="">Sem classificação</option>
                    @foreach (\App\Models\Jogo::PEGIS as $pegiOpcao)
                        <option value="{{ $pegiOpcao }}" @selected((string) old('pegi', $jogo->pegi ?? '') === $pegiOpcao)>PEGI {{ $pegiOpcao }}</option>
                    @endforeach
                </select>
                @include('partials.erro', ['campo' => 'pegi'])
            </div>

            <div class="sm:col-span-3">
                <label for="premios" class="field-label">Prémios <span class="font-normal normal-case text-muted-foreground">(opcional)</span></label>
                <input id="premios" type="text" name="premios" value="{{ old('premios', $jogo->premios ?? '') }}" class="field-input"
                    maxlength="200" placeholder="Ex.: Jogo do Ano · The Game Awards 2023" aria-describedby="ajuda-premios"
                    @error('premios') aria-invalid="true" @enderror>
                <p id="ajuda-premios" class="field-help">Os jogos com prémio aparecem na secção "Premiados e indicados" da página inicial.</p>
                @include('partials.erro', ['campo' => 'premios'])
            </div>

            {{-- Plataformas: um jogo pode estar em várias, agrupadas por família --}}
            <fieldset class="sm:col-span-3" @error('plataformas') aria-describedby="erro-plataformas" @enderror>
                <legend class="field-label">Plataformas</legend>
                <div class="grid gap-4 rounded-xl border border-border p-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($plataformasPorFamilia as $familia => $opcoes)
                        <div>
                            <p class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">{{ \App\Support\Plataformas::nome($familia) }}</p>
                            <div class="space-y-1.5">
                                @foreach ($opcoes as $opcao)
                                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                                        <input type="checkbox" name="plataformas[]" value="{{ $opcao->id }}" @checked(in_array($opcao->id, $plataformasAtuais, true))
                                            class="h-4 w-4 rounded border-border bg-background accent-primary">
                                        {{ $opcao->nome }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @include('partials.erro', ['campo' => 'plataformas'])
            </fieldset>
        </div>
    </div>
</div>
