@extends('layouts.dashboard')

@section('title', 'O Meu Perfil')

@section('content')
    @php
        $papel = $user->rotuloPapel();
        $doisFatoresAtivo = (bool) $user->two_factor_confirmed_at;
    @endphp

    <div class="mx-auto max-w-5xl animate-fade-in space-y-6">
        <div>
            <h1 class="page-title text-3xl md:text-3xl">O Meu Perfil</h1>
            <p class="page-subtitle">Gere a tua conta e as definições de segurança.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            {{-- Coluna lateral: foto, identificação e ações rápidas --}}
            <div class="space-y-6 md:col-span-1">
                <section class="glass-card flex flex-col items-center rounded-2xl p-6 text-center">
                    <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="relative mb-4">
                        @csrf
                        @include('partials.avatar', [
                            'nome' => $user->name,
                            'id' => $user->id,
                            'foto' => $user->avatar,
                            'classes' => 'h-24 w-24 border-4 border-card-solid text-3xl shadow-xl',
                        ])
                        <label class="absolute right-0 bottom-0 flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 border-card-solid bg-primary text-primary-foreground transition-colors hover:bg-primary/80 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ring"
                            title="Mudar foto de perfil">
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                data-submeter-ao-mudar aria-label="Mudar foto de perfil">
                            <i data-lucide="camera" class="h-4 w-4"></i>
                        </label>
                    </form>

                    @include('partials.erro', ['campo' => 'avatar'])

                    <h2 class="font-display text-xl font-bold">{{ $user->name }}</h2>
                    <p class="mt-1 text-sm break-all text-muted-foreground">{{ $user->email }}</p>
                    <span class="chip-primary mt-4">{{ $papel }}</span>

                    @if ($user->avatar)
                        <form method="POST" action="{{ route('profile.avatar.destroy') }}" class="mt-4"
                            data-confirmar-envio="Remover a tua imagem de perfil?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-danger">
                                <i data-lucide="trash" class="h-3.5 w-3.5"></i> Remover imagem
                            </button>
                        </form>
                    @else
                        <p class="field-help mt-4">Carrega na câmara para adicionar uma foto (JPG, PNG ou WEBP, até 2 MB) ou escolhe um avatar abaixo.</p>
                    @endif
                </section>

                {{-- Avatares predefinidos (pixel art): alternativa a carregar uma foto --}}
                @php $avatarAtual = \App\Support\Avatares::idPredefinido($user->avatar); @endphp
                <section id="avatares" class="glass-card scroll-mt-24 rounded-2xl p-6" aria-labelledby="titulo-avatares">
                    <h2 id="titulo-avatares" class="border-b border-border pb-2 font-bold">Escolher um avatar</h2>
                    <form method="POST" action="{{ route('profile.avatar.predefinido') }}" class="mt-4 space-y-4">
                        @csrf
                        @foreach (\App\Support\Avatares::porGrupo() as $grupo => $avatares)
                            <fieldset>
                                <legend class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">{{ $grupo }}</legend>
                                <div class="grid grid-cols-3 gap-3">
                                    @foreach ($avatares as $id => $nome)
                                        <label class="avatar-opcao" title="{{ $nome }}">
                                            <input type="radio" name="avatar_predefinido" value="{{ $id }}" class="sr-only" @checked($avatarAtual === $id) required>
                                            <img src="{{ asset("images/avatares/{$id}.svg") }}" alt="" width="56" height="56" loading="lazy">
                                            <span class="sr-only">{{ $nome }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                        @include('partials.erro', ['campo' => 'avatar_predefinido'])
                        <button type="submit" class="btn-primary w-full"><i data-lucide="check" class="h-4 w-4"></i> Usar este avatar</button>
                    </form>
                </section>

                <section class="glass-card space-y-3 rounded-2xl p-6">
                    <h2 class="border-b border-border pb-2 font-bold">Ações da Conta</h2>
                    <a href="{{ route('users.perfil', $user->id) }}"
                        class="flex w-full items-center gap-3 rounded-xl border border-border bg-secondary/50 px-4 py-2.5 text-sm font-bold text-foreground hover:bg-secondary">
                        <i data-lucide="eye" class="h-4 w-4 text-muted-foreground"></i> Ver perfil público
                    </a>
                    <a href="#alterar-password"
                        class="flex w-full items-center gap-3 rounded-xl border border-border bg-secondary/50 px-4 py-2.5 text-sm font-bold text-foreground hover:bg-secondary">
                        <i data-lucide="key" class="h-4 w-4 text-muted-foreground"></i> Alterar Password
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex w-full items-center gap-3 rounded-xl border border-border bg-secondary/50 px-4 py-2.5 text-sm font-bold text-foreground hover:bg-secondary">
                            <i data-lucide="log-out" class="h-4 w-4 text-muted-foreground"></i> Terminar Sessão
                        </button>
                    </form>
                </section>
            </div>

            {{-- Coluna principal --}}
            <div class="space-y-6 md:col-span-2">
                {{-- Dados pessoais --}}
                <section class="glass-card rounded-2xl p-6 md:p-8">
                    <div class="mb-6 flex items-center gap-3 border-b border-border pb-4">
                        <span class="rounded-lg bg-cyan/10 p-2"><i data-lucide="user-round" class="h-5 w-5 text-cyan"></i></span>
                        <h2 class="font-display text-xl font-bold">Dados Pessoais</h2>
                    </div>
                    <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-5"
                        data-confirmar-envio="Confirmas as alterações aos teus dados pessoais?">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="name" class="field-label">Nome</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="field-input"
                                    autocomplete="name" required
                                    @error('name', 'updateProfileInformation') aria-invalid="true" @enderror
                                    @error('name') aria-invalid="true" @enderror>
                                @include('partials.erro', ['campo' => 'name'])
                                @error('name', 'updateProfileInformation')
                                    <p class="field-error"><i data-lucide="circle-alert" class="h-4 w-4"></i>{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="email" class="field-label">Email</label>
                                {{-- O email é a identidade da conta e não se pode mudar (não é enviado no formulário) --}}
                                <input id="email" type="email" value="{{ $user->email }}" class="field-input cursor-not-allowed opacity-70"
                                    readonly aria-describedby="ajuda-email">
                                <p id="ajuda-email" class="field-help flex items-center gap-1.5"><i data-lucide="lock" class="h-3 w-3"></i> O email da conta não pode ser alterado.</p>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="btn-primary">Guardar Alterações</button>
                        </div>
                    </form>
                </section>

                {{-- Password --}}
                <section id="alterar-password" class="glass-card scroll-mt-24 rounded-2xl p-6 md:p-8">
                    <div class="mb-6 flex items-center gap-3 border-b border-border pb-4">
                        <span class="rounded-lg bg-violet/10 p-2"><i data-lucide="key" class="h-5 w-5 text-violet"></i></span>
                        <h2 class="font-display text-xl font-bold">Alterar Password</h2>
                    </div>
                    <p class="mb-5 flex items-start gap-2 text-sm text-muted-foreground">
                        <i data-lucide="mail-check" class="mt-0.5 h-4 w-4 shrink-0 text-primary"></i>
                        Por segurança, a nova password só passa a valer depois de a confirmares no link que enviamos para {{ $user->email }}.
                    </p>
                    @if ($passwordPendente)
                        <p class="mb-5 rounded-xl border border-gold/30 bg-gold/5 px-4 py-3 text-sm text-foreground">
                            Tens uma nova password à espera de confirmação. Vê o teu email (e a pasta de spam). Se pedires outra, o link anterior deixa de funcionar.
                        </p>
                    @endif
                    <form method="POST" action="{{ route('password.alterar') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="current_password" class="field-label">Password atual</label>
                            <input id="current_password" type="password" name="current_password" class="field-input"
                                autocomplete="current-password" required>
                            @include('partials.erro', ['campo' => 'current_password'])
                            @error('current_password', 'updatePassword')
                                <p class="field-error"><i data-lucide="circle-alert" class="h-4 w-4"></i>{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="nova_password" class="field-label">Nova Password</label>
                                <input id="nova_password" type="password" name="password" class="field-input"
                                    autocomplete="new-password" required>
                            </div>
                            <div>
                                <label for="nova_password_confirmation" class="field-label">Confirmar</label>
                                <input id="nova_password_confirmation" type="password" name="password_confirmation"
                                    class="field-input" autocomplete="new-password" required data-confirmar="#nova_password">
                            </div>
                        </div>
                        <p data-confirmar-aviso class="field-help -mt-2" aria-live="polite"></p>
                        @error('password', 'updatePassword')
                            <p class="field-error"><i data-lucide="circle-alert" class="h-4 w-4"></i>{{ $message }}</p>
                        @enderror

                        <div class="flex justify-end">
                            <button type="submit" class="btn-secondary"><i data-lucide="send" class="h-4 w-4"></i> Enviar confirmação por email</button>
                        </div>
                    </form>
                </section>

                {{-- Segurança: 2FA e passkeys (#dois-fatores: link do aviso para admins) --}}
                <section id="dois-fatores" class="glass-card scroll-mt-24 rounded-2xl p-6 md:p-8">
                    <div class="mb-6 flex items-center gap-3 border-b border-border pb-4">
                        <span class="rounded-lg bg-primary/10 p-2"><i data-lucide="shield" class="h-5 w-5 text-primary"></i></span>
                        <h2 class="font-display text-xl font-bold">Segurança</h2>
                    </div>

                    <div class="space-y-8">
                        {{-- 2FA --}}
                        <div>
                            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                                <div>
                                    <h3 class="flex items-center gap-2 font-bold">
                                        Autenticação de Dois Fatores (2FA)
                                        @if ($doisFatoresAtivo)
                                            <i data-lucide="circle-check" class="h-4 w-4 text-primary"></i>
                                        @endif
                                    </h3>
                                    <p class="mt-1 text-sm text-muted-foreground">
                                        @if ($doisFatoresAtivo)
                                            Está ativa nesta conta. Cada login pede um código da tua aplicação.
                                        @else
                                            Protege a tua conta com um passo extra no login (Google Authenticator, Authy, etc.).
                                        @endif
                                    </p>
                                </div>
                                <div id="duasFatoresAcoes" class="flex shrink-0 items-center gap-3">
                                    @if ($doisFatoresAtivo)
                                        <button type="button" class="text-sm font-bold text-primary hover:underline" data-acao="verCodigosRecuperacao">Ver Códigos</button>
                                    @endif
                                    <button type="button" role="switch" aria-checked="{{ $doisFatoresAtivo ? 'true' : 'false' }}"
                                        aria-label="{{ $doisFatoresAtivo ? 'Desativar 2FA' : 'Ativar 2FA' }}"
                                        data-acao="{{ $doisFatoresAtivo ? 'desativarDoisFatores' : 'ativarDoisFatores' }}"
                                        @class([
                                            'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                                            'bg-primary' => $doisFatoresAtivo,
                                            'bg-secondary' => ! $doisFatoresAtivo,
                                        ])>
                                        <span @class([
                                            'inline-block h-4 w-4 rounded-full bg-white transition-transform',
                                            'translate-x-6' => $doisFatoresAtivo,
                                            'translate-x-1' => ! $doisFatoresAtivo,
                                        ])></span>
                                    </button>
                                </div>
                            </div>

                            <div id="duasFatoresSetup" class="mt-5 rounded-xl border border-border bg-background p-5" hidden>
                                <p class="text-sm text-muted-foreground">1. Digitaliza este código QR com a tua aplicação de autenticação:</p>
                                <div id="duasFatoresQr" class="my-4 inline-block rounded-xl bg-white p-3"></div>
                                <p class="text-sm text-muted-foreground">Ou introduz esta chave manualmente:
                                    <code id="duasFatoresChave" class="rounded bg-secondary px-1.5 py-0.5 font-mono text-xs text-foreground"></code>
                                </p>
                                <div class="mt-4 max-w-56">
                                    <label for="duasFatoresCodigo" class="field-label">2. Código gerado pela aplicação</label>
                                    <input type="text" id="duasFatoresCodigo" class="field-input text-center font-mono tracking-[0.3em]"
                                        inputmode="numeric" autocomplete="one-time-code" maxlength="6">
                                </div>
                                <button type="button" class="btn-primary mt-4" data-acao="confirmarDoisFatores">Confirmar</button>
                            </div>

                            <div id="duasFatoresRecuperacao" class="mt-5 rounded-xl border border-border bg-background p-5" hidden>
                                <p class="text-sm text-muted-foreground">Guarda estes códigos num local seguro. Cada um só pode ser usado uma vez.</p>
                                <ul id="duasFatoresListaRecuperacao" class="mt-3 grid grid-cols-1 gap-2 font-mono text-sm sm:grid-cols-2"></ul>
                            </div>
                        </div>

                        <div class="h-px w-full bg-border"></div>

                        {{-- Passkeys --}}
                        <div>
                            <div class="mb-4 flex items-center justify-between gap-4">
                                <div>
                                    <h3 class="font-bold">Passkeys Registados</h3>
                                    <p class="mt-1 text-sm text-muted-foreground">Inicia sessão sem password, com a impressão digital, rosto ou PIN do dispositivo.</p>
                                </div>
                                <button type="button" class="btn-secondary btn-sm shrink-0" data-acao="registarPasskey">
                                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> Adicionar
                                </button>
                            </div>

                            <div class="space-y-3">
                                @forelse ($passkeys as $passkey)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-border bg-background p-3">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <i data-lucide="smartphone" class="h-5 w-5 shrink-0 text-muted-foreground"></i>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold">{{ $passkey->name }}</p>
                                                <p class="text-xs text-muted-foreground">Adicionado a {{ \Carbon\Carbon::parse($passkey->created_at)->format('d/m/Y') }}</p>
                                            </div>
                                        </div>
                                        <button type="button" class="rounded-lg p-1.5 text-muted-foreground hover:bg-danger/10 hover:text-danger"
                                            data-acao="removerPasskey" data-id="{{ $passkey->id }}" title="Remover passkey" aria-label="Remover passkey {{ $passkey->name }}">
                                            <i data-lucide="x" class="h-4 w-4"></i>
                                        </button>
                                    </div>
                                @empty
                                    <p class="rounded-xl border border-dashed border-border p-4 text-center text-sm text-muted-foreground">Ainda não tens nenhum passkey registado.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>

                {{-- RGPD: direito de acesso e portabilidade --}}
                <section class="glass-card rounded-2xl p-6 md:p-8">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 font-bold">
                                <i data-lucide="download" class="h-5 w-5 text-cyan"></i> Os teus dados
                            </h2>
                            <p class="mt-1 max-w-[60ch] text-sm text-muted-foreground">
                                Descarrega tudo o que o {{ config('app.name') }} guarda sobre ti (conta, reviews, respostas, favoritos, quem segues)
                                num ficheiro JSON. É um direito teu pelo RGPD.
                            </p>
                        </div>
                        <a href="{{ route('profile.dados') }}" class="btn-secondary shrink-0" download>
                            <i data-lucide="download" class="h-4 w-4"></i> Descarregar os meus dados
                        </a>
                    </div>
                </section>

                {{-- Zona de perigo --}}
                <section class="glass-card rounded-2xl border-danger/20 p-6 md:p-8">
                    <h2 class="font-bold text-danger">Zona de Perigo</h2>
                    <p class="mt-1 mb-4 text-sm text-muted-foreground">
                        Eliminar a conta é irreversível. Todos os teus dados pessoais e reviews serão apagados permanentemente.
                    </p>
                    <form method="POST" action="{{ route('profile.destroy') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start"
                        data-confirmar-envio="Tens a certeza? Esta ação vai eliminar a tua conta permanentemente e não pode ser revertida.">
                        @csrf
                        @method('DELETE')

                        <div class="flex-1">
                            <label for="password_eliminar" class="sr-only">Password atual</label>
                            <input id="password_eliminar" type="password" name="password" class="field-input"
                                placeholder="Password atual" autocomplete="current-password" required
                                @error('password') aria-invalid="true" aria-describedby="erro-password" @enderror>
                            @include('partials.erro', ['campo' => 'password'])
                        </div>
                        <button type="submit" class="btn-danger shrink-0">
                            <i data-lucide="trash" class="h-4 w-4"></i> Eliminar Conta
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
        <script nonce="{{ Vite::cspNonce() }}">
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            // Faz um pedido "sensível" (2FA/passkeys). Se a password não tiver
            // sido confirmada há pouco tempo, o servidor responde 423 e mandamos
            // o utilizador confirmar a password, voltando aqui a seguir.
            async function pedidoSeguranca(url, options = {}) {
                const resp = await fetch(url, {
                    ...options,
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        ...(options.headers || {}),
                    },
                });

                if (resp.status === 423) {
                    window.location.href = '{{ route('password.confirm.redirect') }}';
                    throw new Error('A redirecionar para confirmação de password...');
                }

                return resp;
            }

            // ---------- 2FA ----------
            async function ativarDoisFatores() {
                const resp = await pedidoSeguranca('{{ route('two-factor.enable') }}', { method: 'POST' });
                if (!resp.ok) {
                    alert('Não foi possível ativar o 2FA.');
                    return;
                }
                await mostrarQrCode();
            }

            async function mostrarQrCode() {
                const [qrResp, chaveResp] = await Promise.all([
                    pedidoSeguranca('{{ route('two-factor.qr-code') }}'),
                    pedidoSeguranca('{{ route('two-factor.secret-key') }}'),
                ]);
                const qr = await qrResp.json();
                const chave = await chaveResp.json();

                document.getElementById('duasFatoresQr').innerHTML = qr.svg;
                document.getElementById('duasFatoresChave').textContent = chave.secretKey;
                document.getElementById('duasFatoresAcoes').hidden = true;
                document.getElementById('duasFatoresSetup').hidden = false;
                document.getElementById('duasFatoresCodigo').focus();
            }

            async function confirmarDoisFatores() {
                const codigo = document.getElementById('duasFatoresCodigo').value;
                const resp = await pedidoSeguranca('{{ route('two-factor.confirm') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code: codigo }),
                });

                if (resp.ok) {
                    alert('2FA ativado com sucesso!');
                    location.reload();
                } else {
                    const erro = await resp.json().catch(() => null);
                    alert((erro && erro.message) || 'Código inválido. Tenta novamente.');
                }
            }

            async function verCodigosRecuperacao() {
                const resp = await pedidoSeguranca('{{ route('two-factor.recovery-codes') }}');
                if (!resp.ok) {
                    alert('Não foi possível obter os códigos de recuperação.');
                    return;
                }
                const codigos = await resp.json();
                const lista = document.getElementById('duasFatoresListaRecuperacao');
                lista.innerHTML = '';
                codigos.forEach(codigo => {
                    const li = document.createElement('li');
                    li.className = 'rounded-lg border border-border bg-secondary/40 px-3 py-2';
                    li.textContent = codigo;
                    lista.appendChild(li);
                });
                document.getElementById('duasFatoresRecuperacao').hidden = false;
            }

            async function desativarDoisFatores() {
                if (!confirm('Tens a certeza que queres desativar o 2FA?')) return;

                const resp = await pedidoSeguranca('{{ route('two-factor.disable') }}', { method: 'DELETE' });
                if (resp.ok) {
                    alert('2FA desativado.');
                    location.reload();
                } else {
                    alert('Não foi possível desativar o 2FA.');
                }
            }

            // ---------- Passkeys ----------
            async function registarPasskey() {
                if (!window.PublicKeyCredential) {
                    alert('O teu navegador não suporta passkeys.');
                    return;
                }

                const nome = prompt('Nome para este passkey (ex.: "O meu portátil"):');
                if (!nome) return;

                try {
                    const optsResp = await pedidoSeguranca('{{ route('passkey.registration-options') }}');
                    if (!optsResp.ok) {
                        alert('Não foi possível iniciar o registo do passkey.');
                        return;
                    }
                    const { options } = await optsResp.json();
                    const creationOptions = PublicKeyCredential.parseCreationOptionsFromJSON(options);
                    const credential = await navigator.credentials.create({ publicKey: creationOptions });

                    const storeResp = await pedidoSeguranca('{{ route('passkey.store') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ name: nome, credential: credential.toJSON() }),
                    });

                    if (storeResp.ok) {
                        alert('Passkey adicionado com sucesso!');
                        location.reload();
                    } else {
                        const erro = await storeResp.json().catch(() => null);
                        alert((erro && erro.message) || 'Não foi possível guardar o passkey.');
                    }
                } catch (e) {
                    alert('Não foi possível criar o passkey: ' + e.message);
                }
            }

            async function removerPasskey(id) {
                if (!confirm('Remover este passkey?')) return;

                const url = '{{ route('passkey.destroy', '__ID__') }}'.replace('__ID__', id);
                const resp = await pedidoSeguranca(url, { method: 'DELETE' });
                if (resp.ok) {
                    location.reload();
                } else {
                    alert('Não foi possível remover o passkey.');
                }
            }
            const ACOES = { verCodigosRecuperacao, ativarDoisFatores, desativarDoisFatores, confirmarDoisFatores, registarPasskey, removerPasskey };
            // Botões com data-acao="nomeDaFuncao" (sem onclick="...", que a
            // Content-Security-Policy bloqueia)
            document.addEventListener('click', (evento) => {
                const botao = evento.target.closest('[data-acao]');
                const funcao = botao && ACOES[botao.dataset.acao];
                if (funcao) funcao(botao.dataset.id ? Number(botao.dataset.id) : undefined);
            });
        </script>
    @endpush
@endsection
