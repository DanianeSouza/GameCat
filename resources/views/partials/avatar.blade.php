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
    $gradientes = [
        'from-blue-500 to-cyan-500',
        'from-pink-500 to-rose-500',
        'from-amber-500 to-orange-500',
        'from-emerald-500 to-green-500',
        'from-danger to-violet',
        'from-cyan to-indigo-500',
        'from-purple-500 to-indigo-500',
    ];
    $gradiente = $gradientes[($id ?? 0) % count($gradientes)];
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
