{{--
    Capa de um jogo (ou logo de um estúdio).
    Sem imagem guardada, mostra um bloco com gradiente e o ícone do comando,
    em vez de depender de um serviço externo de imagens.
    Parâmetros:
      $imagem   caminho no disco "public" ou null
      $nome     nome do jogo (texto alternativo)
      $id       id usado para escolher o gradiente
      $classes  tamanho e forma (ex.: "h-48 w-full rounded-xl")
      $icone    tamanho do ícone de recurso (por omissão "h-8 w-8")
      $decorativa  true quando o nome do jogo já está escrito ao lado (ex.: numa
                   linha de tabela): a imagem fica com alt="" para o leitor de
                   ecrã não ler o nome duas vezes
--}}
@php
    $gradientesCapa = [
        'from-primary/30 via-secondary to-background',
        'from-cyan/30 via-secondary to-background',
        'from-violet/30 via-secondary to-background',
        'from-gold/25 via-secondary to-background',
        'from-danger/25 via-secondary to-background',
    ];
    $gradienteCapa = $gradientesCapa[($id ?? 0) % count($gradientesCapa)];
@endphp
@if (! empty($imagem))
    {{-- O invólucro mostra o "esqueleto" (brilho) enquanto a imagem carrega --}}
    <span class="esqueleto block overflow-hidden {{ $classes ?? '' }}">
        <img src="{{ \App\Support\Imagens::urlMiniatura($imagem) }}" alt="{{ ($decorativa ?? false) ? '' : $nome }}" loading="lazy" decoding="async"
            class="img-suave h-full w-full object-cover">
    </span>
@else
    <span @if ($decorativa ?? false) aria-hidden="true" @else role="img" aria-label="{{ $nome }}" @endif
        class="flex items-center justify-center bg-gradient-to-br {{ $gradienteCapa }} {{ $classes ?? '' }}">
        <i data-lucide="gamepad-2" class="{{ $icone ?? 'h-8 w-8' }} text-foreground/40"></i>
    </span>
@endif
