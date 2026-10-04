{{-- Linha divisória com texto ao centro (ex.: "ou entrar com"). Parâmetro: $texto --}}
<div class="my-4 flex items-center gap-3" role="separator">
    <span class="h-px flex-1 bg-border"></span>
    <span class="text-sm text-muted-foreground">{{ $texto }}</span>
    <span class="h-px flex-1 bg-border"></span>
</div>
