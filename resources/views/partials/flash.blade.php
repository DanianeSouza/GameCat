{{-- Mensagem de confirmação depois de uma ação (session('message') / session('status')). --}}
@php
    $estadosFortify = [
        'profile-information-updated' => 'Dados pessoais atualizados.',
        'password-updated' => 'Password atualizada.',
        'two-factor-authentication-enabled' => '2FA ativado.',
        'two-factor-authentication-disabled' => '2FA desativado.',
    ];
    $mensagem = session('message') ?? ($estadosFortify[session('status')] ?? null);
@endphp
@if ($mensagem)
    <div data-flash role="status"
        class="glass-card mb-6 flex animate-fade-in items-start gap-3 rounded-2xl border-primary/25 px-5 py-4">
        <i data-lucide="circle-check" class="mt-0.5 h-5 w-5 shrink-0 text-primary"></i>
        <p class="flex-1 text-sm font-medium text-foreground">{{ $mensagem }}</p>
        <button type="button" data-flash-close class="rounded-lg p-1 text-muted-foreground hover:bg-secondary/60 hover:text-foreground"
            aria-label="Fechar mensagem">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
@endif

{{-- Avisos (ex.: área de gestão bloqueada sem 2FA) --}}
@if (session('aviso'))
    <div role="alert" class="glass-card mb-6 flex items-start gap-3 rounded-2xl border-gold/30 px-5 py-4">
        <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-gold"></i>
        <p class="flex-1 text-sm font-medium text-foreground">{{ session('aviso') }}</p>
    </div>
@endif

{{-- Admins e moderadores sem 2FA: lembrete em todas as páginas exceto no perfil --}}
@auth
    @if (auth()->user()->podeModerar() && ! auth()->user()->hasEnabledTwoFactorAuthentication() && ! request()->routeIs('profile.edit') && ! session('aviso'))
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-gold/30 bg-gold/5 px-5 py-3 text-sm">
            <i data-lucide="shield-alert" class="h-5 w-5 shrink-0 text-gold"></i>
            <p class="flex-1 text-foreground">A tua conta tem permissões de gestão. Ativa a autenticação de dois fatores para a proteger.</p>
            <a href="{{ route('profile.edit') }}#dois-fatores" class="font-semibold text-gold hover:underline">Ativar 2FA</a>
        </div>
    @endif
@endauth
