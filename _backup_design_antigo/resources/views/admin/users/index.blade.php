@extends('layouts.dashboard')

@section('content')
    <div class="page-toolbar page-toolbar-heading">
        <h1 class="mb-0">Gestão de Utilizadores</h1>
        <a href="{{ route('admin.users.export') }}" class="btn btn-outline-light">Exportar CSV</a>
    </div>

    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Email</th>
                    <th>Papel</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                @php
                    // Mostra só o email parcialmente, reduzindo a exposição
                    // de dados pessoais na listagem de administração.
                    $emailLocal = \Illuminate\Support\Str::before($u->email, '@');
                    $emailDomain = \Illuminate\Support\Str::after($u->email, '@');
                    $emailVisivel = min(2, strlen($emailLocal));
                    $emailMascarado = \Illuminate\Support\Str::mask($emailLocal, '*', $emailVisivel) . '@' . $emailDomain;
                @endphp
                @php
                    $rotulosPapel = [
                        \App\Models\User::USER_ADMIN => ['Admin', 'role-badge-admin'],
                        \App\Models\User::USER_MODERATOR => ['Moderador', 'role-badge-moderador'],
                        \App\Models\User::USER_NORMAL => ['Normal', 'role-badge-normal'],
                    ];
                    [$rotuloPapel, $classePapel] = $rotulosPapel[$u->user_type] ?? ['Normal', 'role-badge-normal'];
                @endphp
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $emailMascarado }}</td>
                    <td>
                        <span class="role-badge {{ $classePapel }}">{{ $rotuloPapel }}</span>
                    </td>
                    <td>
                        <form action="{{ route('admin.users.updateRole', $u->id) }}" method="POST" class="table-role-form"
                            onsubmit="return confirm('Confirmas a alteração do papel de {{ $u->name }}?')">
                            @csrf
                            @method('PUT')
                            <select name="user_type" class="form-control form-select w-auto">
                                <option value="2" {{ $u->user_type == 2 ? 'selected' : '' }}>Normal</option>
                                <option value="3" {{ $u->user_type == 3 ? 'selected' : '' }}>Moderador</option>
                                <option value="1" {{ $u->user_type == 1 ? 'selected' : '' }}>Admin</option>
                            </select>
                            <button type="submit" class="table-link-action">Alterar Papel</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
