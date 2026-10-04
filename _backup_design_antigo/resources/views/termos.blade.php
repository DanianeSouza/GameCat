@extends('layouts.dashboard')

@section('content')
    <h1 class="mb-4">Termos de Segurança e Privacidade</h1>

    <div class="dashboard-panel form-panel">
        <h4 class="mb-3">Que dados guardamos</h4>
        <p class="card-meta">
            Ao criares uma conta na Xbox CRM guardamos o teu nome, o teu endereço de email e a tua password
            (nunca em texto simples — a password é sempre encriptada antes de ser guardada). Se deixares reviews
            nos jogos, guardamos também a avaliação e o comentário que escreveres, associados ao teu utilizador.
        </p>
    </div>

    <div class="dashboard-panel form-panel mt-4">
        <h4 class="mb-3">Quem tem acesso aos teus dados</h4>
        <p class="card-meta">
            Só tu tens acesso aos teus próprios dados pessoais (nome, email e password) através da página
            "A minha conta". Os administradores da plataforma podem consultar o teu nome, email e papel
            (Normal ou Admin) na área de Gestão de Utilizadores, apenas para efeitos de administração da
            conta — nunca conseguem ver a tua password. As tuas reviews são públicas e visíveis a qualquer
            visitante do site, junto com o teu nome.
        </p>
    </div>

    <div class="dashboard-panel form-panel mt-4">
        <h4 class="mb-3">Os teus direitos</h4>
        <p class="card-meta">
            Podes atualizar o teu nome, email e password a qualquer momento na página "A minha conta".
            Podes também pedir a eliminação definitiva da tua conta e de todos os dados pessoais associados
            a partir dessa mesma página, na secção "Eliminar Conta".
        </p>
    </div>

    <div class="dashboard-panel form-panel mt-4">
        <h4 class="mb-3">Base legal</h4>
        <p class="card-meta">
            Este tratamento de dados pessoais segue o Regulamento (UE) 2016/679 do Parlamento Europeu e do
            Conselho, de 27 de abril de 2016 (Regulamento Geral sobre a Proteção de Dados, RGPD), e a
            Lei n.º 58/2019, de 8 de agosto, que assegura a execução do RGPD na ordem jurídica portuguesa.
        </p>
    </div>
@endsection
