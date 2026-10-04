{{--
    Logótipo da aplicação: o emblema do GameCat (gato com comando) + o nome.
    $compacto = versão mais pequena (cabeçalho mobile).
    $soEmblema = só a imagem, com o nome para leitores de ecrã (barra de ícones).
    Imagens em public/images/marca (geradas a partir do logótipo original).
--}}
@php
    $compacto = $compacto ?? false;
    $soEmblema = $soEmblema ?? false;
@endphp
<a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="marca group flex items-center gap-3 rounded-xl">
    <img src="{{ asset('images/marca/gamecat-emblema-80.webp') }}"
        srcset="{{ asset('images/marca/gamecat-emblema-80.webp') }} 1x, {{ asset('images/marca/gamecat-emblema-160.webp') }} 2x"
        alt="" width="40" height="40" decoding="async"
        @class([
            'marca__emblema shrink-0 object-cover ring-1 ring-white/10',
            'h-9 w-9 rounded-lg' => $compacto,
            'h-11 w-11 rounded-xl' => ! $compacto,
        ])>
    <span @class(['font-display font-bold tracking-tight texto-destaque', 'text-lg' => $compacto, 'text-xl' => ! $compacto, 'sr-only' => $soEmblema])>{{ config('app.name') }}</span>
</a>
