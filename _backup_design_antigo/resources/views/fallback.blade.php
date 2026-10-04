@extends('layouts.dashboard')

@section('content')
    <div class="page-hero text-center">
        <h1>Página não encontrada</h1>
        <p>O link que seguiste não existe ou foi removido.</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-3">Voltar ao início</a>
    </div>
@endsection
