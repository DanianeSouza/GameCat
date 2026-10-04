@extends('layouts.dashboard')

@section('content')
    <h1 class="mb-4">A minha conta</h1>

    <div class="dashboard-panel form-panel">
        <h4 class="mb-3">Dados Pessoais</h4>
        <form method="POST" action="{{ route('user-profile-information.update') }}"
            onsubmit="return confirm('Confirmas as alterações aos teus dados pessoais?')">
            @csrf
            @method('PUT')

            <div class="form-grid-2col">
                <div class="mb-3">
                    <label class="form-label">Nome</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>
            </div>
            @error('name')
                <p class="text-danger">{{ $message }}</p>
            @enderror
            @error('email')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn btn-primary">Guardar Alterações</button>
        </form>
    </div>

    <div class="dashboard-panel form-panel mt-4">
        <h4 class="mb-3">Alterar Password</h4>
        <form method="POST" action="{{ route('user-password.update') }}"
            onsubmit="return confirm('Confirmas a alteração da password?')">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Password atual</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            @error('current_password')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <div class="form-grid-2col">
                <div class="mb-3">
                    <label class="form-label">Nova Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirmar</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
            </div>
            @error('password')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn btn-outline-light">Atualizar Password</button>
        </form>
    </div>

    <div class="dashboard-panel form-panel mt-4">
        <h4 class="mb-3">Segurança</h4>

        <div class="security-block">
            <div class="security-block-head">
                <div>
                    <strong>Autenticação de Dois Fatores (2FA)</strong>
                    <p class="card-meta mb-0">
                        @if($user->two_factor_confirmed_at)
                            Está ativa nesta conta.
                        @else
                            Adiciona uma camada extra de segurança com uma aplicação de autenticação (Google Authenticator, Authy, etc.).
                        @endif
                    </p>
                </div>
                <span class="security-status {{ $user->two_factor_confirmed_at ? 'security-status-on' : 'security-status-off' }}">
                    {{ $user->two_factor_confirmed_at ? 'Ativo' : 'Inativo' }}
                </span>
            </div>

            <div id="duasFatoresAcoes" class="mt-3">
                @if($user->two_factor_confirmed_at)
                    <button type="button" class="btn btn-outline-light btn-sm" onclick="verCodigosRecuperacao()">Ver Códigos de Recuperação</button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="desativarDoisFatores()">Desativar 2FA</button>
                @else
                    <button type="button" class="btn btn-primary btn-sm" onclick="ativarDoisFatores()">Ativar 2FA</button>
                @endif
            </div>

            <div id="duasFatoresSetup" class="mt-3" style="display: none;">
                <p class="card-meta">1. Digitaliza este código QR com a tua aplicação de autenticação:</p>
                <div id="duasFatoresQr" class="mb-3"></div>
                <p class="card-meta">Ou introduz esta chave manualmente: <code id="duasFatoresChave"></code></p>
                <div class="mb-2" style="max-width: 220px;">
                    <label class="form-label">2. Introduz o código gerado pela aplicação para confirmar</label>
                    <input type="text" id="duasFatoresCodigo" class="form-control" inputmode="numeric" autocomplete="one-time-code">
                </div>
                <button type="button" class="btn btn-primary btn-sm" onclick="confirmarDoisFatores()">Confirmar</button>
            </div>

            <div id="duasFatoresRecuperacao" class="mt-3" style="display: none;">
                <p class="card-meta">Guarda estes códigos num local seguro. Cada um só pode ser usado uma vez.</p>
                <ul id="duasFatoresListaRecuperacao" class="recovery-codes-list"></ul>
            </div>
        </div>

        <hr class="auth-divider">

        <div class="security-block">
            <div class="security-block-head">
                <div>
                    <strong>Passkeys</strong>
                    <p class="card-meta mb-0">Inicia sessão sem password, com a impressão digital, rosto ou PIN do dispositivo.</p>
                </div>
                <button type="button" class="btn btn-outline-light btn-sm" onclick="registarPasskey()">Adicionar Passkey</button>
            </div>

            <div class="mt-3">
                @forelse($passkeys as $passkey)
                    <div class="rating-row">
                        <span>{{ $passkey->name }}</span>
                        <span class="card-meta">Criado em {{ \Carbon\Carbon::parse($passkey->created_at)->format('d/m/Y') }}</span>
                        <button type="button" class="table-link-danger" onclick="removerPasskey({{ $passkey->id }})">Remover</button>
                    </div>
                @empty
                    <p class="card-meta">Ainda não tens nenhum passkey registado.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="dashboard-panel form-panel mt-4">
        <h4 class="mb-3">Eliminar Conta</h4>
        <p class="card-meta mb-3">
            Esta ação é irreversível. Todos os teus dados pessoais e reviews associadas à tua conta serão
            eliminados permanentemente.
        </p>
        <form method="POST" action="{{ route('profile.destroy') }}"
            onsubmit="return confirm('Tens a certeza? Esta ação vai eliminar a tua conta permanentemente e não pode ser revertida.')">
            @csrf
            @method('DELETE')

            <div class="mb-3">
                <label class="form-label">Password atual</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            @error('password')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn btn-danger">Eliminar Conta</button>
        </form>
    </div>

    @push('scripts')
        <script>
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
                document.getElementById('duasFatoresAcoes').style.display = 'none';
                document.getElementById('duasFatoresSetup').style.display = 'block';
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
                    li.textContent = codigo;
                    lista.appendChild(li);
                });
                document.getElementById('duasFatoresRecuperacao').style.display = 'block';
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
        </script>
    @endpush
@endsection
