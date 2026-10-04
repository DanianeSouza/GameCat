{{-- Avaliação de 1 a 5 em estrelas. Parâmetros: $rating (número), $tamanho (classes, opcional). --}}
<span class="inline-flex items-center gap-0.5" role="img" aria-label="{{ $rating }} de 5 estrelas">
    @for ($i = 1; $i <= 5; $i++)
        <i data-lucide="star" @class([
            $tamanho ?? 'h-4 w-4',
            'fill-gold text-gold' => $i <= $rating,
            'text-muted-foreground/70' => $i > $rating, // contraste 3:1 (WCAG 1.4.11)
        ])></i>
    @endfor
</span>
