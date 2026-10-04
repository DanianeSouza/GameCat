{{--
    Caixa de pesquisa rápida (Ctrl+K), presente em todas as páginas do
    layout principal. O comportamento está em resources/js/pesquisa.js e
    os resultados vêm de route('pesquisa.rapida') em JSON.
--}}
<dialog id="pesquisa-rapida" class="pesquisa" data-url="{{ route('pesquisa.rapida') }}" @auth data-guardar="{{ route('pesquisa.guardar') }}" @endauth aria-labelledby="pesquisa-rotulo">
    <div class="flex items-center gap-3 border-b border-border px-4">
        <i data-lucide="search" class="h-5 w-5 shrink-0 text-muted-foreground"></i>
        <label id="pesquisa-rotulo" for="pesquisa-campo" class="sr-only">Pesquisar jogos e estúdios</label>
        <input id="pesquisa-campo" type="text" enterkeyhint="search" data-pesquisa-campo autocomplete="off" spellcheck="false" maxlength="100"
            role="combobox" aria-expanded="false" aria-controls="pesquisa-lista" aria-autocomplete="list"
            placeholder="Pesquisar jogos e estúdios..."
            class="h-14 min-w-0 flex-1 bg-transparent text-base text-foreground placeholder:text-muted-foreground focus:outline-none">
        <kbd class="tecla">Esc</kbd>
    </div>

    <p data-pesquisa-titulo class="px-5 pt-4 pb-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase" hidden></p>
    <ul id="pesquisa-lista" data-pesquisa-lista role="listbox" aria-label="Resultados da pesquisa" class="max-h-[60vh] overflow-y-auto p-2"></ul>
    <p data-pesquisa-estado class="sr-only" aria-live="polite"></p>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-border px-4 py-2.5 text-xs text-muted-foreground">
        <span><kbd class="tecla">↑</kbd> <kbd class="tecla">↓</kbd> escolher</span>
        <span><kbd class="tecla">Enter</kbd> abrir</span>
        <span class="ml-auto hidden sm:inline">Atalho: <kbd class="tecla">Ctrl</kbd> <kbd class="tecla">K</kbd></span>
    </div>
</dialog>
