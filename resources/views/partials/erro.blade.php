{{-- Mensagem de erro de validação por baixo de um campo. Parâmetro: $campo (nome do input) --}}
@error($campo)
    <p class="field-error" id="erro-{{ str_replace(['[', ']', '.'], '-', $campo) }}">
        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i>{{ $message }}
    </p>
@enderror
