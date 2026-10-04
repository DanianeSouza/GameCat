@extends('layouts.dashboard')

@section('content')
    <h1 class="mb-4">Moderação — Reviews Denunciadas</h1>

    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Jogo</th>
                    <th>Autor</th>
                    <th>Review</th>
                    <th>Denúncias</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviewsDenunciadas as $item)
                    <tr>
                        <td><a href="{{ route('jogos.show', $item->jogo_id) }}">{{ $item->jogo_nome }}</a></td>
                        <td><a href="{{ route('users.perfil', $item->autor_id) }}">{{ $item->autor }}</a></td>
                        <td>
                            <span class="stars">{{ str_repeat('★', $item->rating) }}{{ str_repeat('☆', 5 - $item->rating) }}</span>
                            @if($item->comentario)
                                <p class="review-card-comment mb-0">{{ $item->comentario }}</p>
                            @endif
                        </td>
                        <td><span class="pegi-badge">{{ $item->total_denuncias }}</span></td>
                        <td>
                            <div class="table-actions">
                                <form action="{{ route('admin.denuncias.ignorar', $item->review_id) }}" method="POST"
                                    onsubmit="return confirm('Ignorar as denúncias desta review?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="table-link-action">Ignorar</button>
                                </form>
                                <form action="{{ route('reviews.destroy', $item->review_id) }}" method="POST"
                                    onsubmit="return confirm('Apagar definitivamente esta review?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="table-link-danger">Apagar Review</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="card-meta">Não há reviews denunciadas de momento.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
