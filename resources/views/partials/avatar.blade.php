{{--
    Avatar de um utilizador ou estúdio.
    Parâmetros:
      $nome    nome a mostrar (a inicial é usada quando não há foto)
      $id      id usado para escolher sempre a mesma cor para a mesma pessoa
      $foto    caminho no disco "public" (ex.: avatars/abc.jpg), avatar predefinido
               ("predefinido:gato", ver App\Support\Avatares) ou null
      $classes tamanho/forma (ex.: "h-10 w-10 text-sm")
      $forma   "circulo" (pessoas, por omissão) ou "quadrado" (estúdios)
--}}
@php
    // Sem foto: inicial sobre uma cor lisa da paleta (sempre a mesma por pessoa)
    $cores = ['bg-primary/25 text-primary', 'bg-cyan/20 text-cyan', 'bg-gold/20 text-gold', 'bg-danger/20 text-danger', 'bg-secondary text-foreground'];
    $gradiente = $cores[($id ?? 0) % count($cores)];
    $inicial = mb_strtoupper(mb_substr(trim($nome ?? '?'), 0, 1));
    $forma = ($forma ?? 'circulo') === 'quadrado' ? 'rounded-2xl' : 'rounded-full';
@endphp
<span class="avatar {{ $forma }} {{ $gradiente }} {{ $classes ?? 'h-10 w-10 text-sm' }}">
    @if ($urlFoto = \App\Support\Avatares::url($foto ?? null))
        <img src="{{ $urlFoto }}" alt="" loading="lazy">
    @else
        <span aria-hidden="true">{{ $inicial }}</span>
    @endif
</span>
