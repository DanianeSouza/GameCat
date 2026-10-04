@extends('layouts.dashboard')

@section('content')
    <h1 class="mb-4">Registo de Auditoria</h1>

    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Utilizador</th>
                    <th>Ação</th>
                    <th>Detalhes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registos as $registo)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($registo->created_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $registo->utilizador_nome ?? 'Sistema' }}</td>
                        <td><span class="pegi-badge">{{ $registo->acao }}</span></td>
                        <td class="card-meta">{{ $registo->detalhes }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="card-meta">Ainda não há nenhum registo de auditoria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $registos->links('pagination::bootstrap-5') }}
    </div>
@endsection
