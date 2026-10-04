@extends('layouts.dashboard')

@section('title', 'Política de Privacidade')

@section('content')
    @php
        $seccoes = [
            [
                'icone' => 'user-round',
                'cor' => 'text-cyan bg-cyan/10',
                'titulo' => 'Que dados guardamos',
                'texto' => 'Ao criares uma conta guardamos o teu nome, o teu email e a tua password (nunca em texto simples: é guardada cifrada com bcrypt, que não se consegue reverter). Se carregares uma foto de perfil, guardamos essa imagem. Guardamos ainda a data em que aceitaste os Termos de Utilização e o que fazes no site: reviews, respostas, favoritos, estúdios e pessoas que segues e denúncias que fazes. Se entrares com a Google, recebemos da Google apenas o teu nome e email.',
            ],
            [
                'icone' => 'lock',
                'cor' => 'text-violet bg-violet/10',
                'titulo' => 'Quem tem acesso aos teus dados',
                'texto' => 'Só tu vês os teus dados pessoais completos, na página "O Meu Perfil". Os administradores veem o teu nome, email e papel na Gestão de Utilizadores, apenas para administrar contas: na lista o email aparece parcialmente escondido; a exportação em CSV, usada só para administração, inclui o email completo. Ninguém consegue ver a tua password. As tuas reviews, a tua foto e o teu perfil público são visíveis a qualquer visitante. Não vendemos nem partilhamos dados com terceiros.',
            ],
            [
                'icone' => 'globe',
                'cor' => 'text-primary bg-primary/10',
                'titulo' => 'Cookies e serviços externos',
                'texto' => 'Usamos apenas cookies necessários para o site funcionar: "' . config('session.cookie') . '" (mantém a sessão iniciada, apagado ao fim de ' . config('session.lifetime') . ' minutos sem atividade), "XSRF-TOKEN" (proteção contra pedidos forjados) e "remember_web_…" (só se escolheres manter a sessão). Como são todos estritamente necessários ou pedidos por ti, a lei não exige um aviso de consentimento. No teu browser (armazenamento local, não enviado ao servidor) guardamos ainda o recorde do Gato corredor, se o som dos jogos está ligado e se já viste o ecrã de carregamento nesta visita. Não usamos cookies de publicidade nem ferramentas de estatística ou rastreio. As fontes, os gráficos e as imagens dos jogos (vindas da RAWG) estão no nosso servidor: ao visitares o site, o teu browser não contacta a Google, a RAWG nem outros serviços, a não ser que escolhas entrar com a conta Google.',
            ],
            [
                'icone' => 'calendar-days',
                'cor' => 'text-gold bg-gold/10',
                'titulo' => 'Durante quanto tempo',
                'texto' => 'Guardamos os teus dados enquanto tiveres conta. Se a eliminares, apagamos de imediato a conta, a foto, as reviews, as respostas, os favoritos, quem segues, as passkeys e os tokens da API. O registo de auditoria das ações de administração mantém a ação feita (ex.: "jogo apagado"), mas deixa de a associar a ti.',
            ],
            [
                'icone' => 'shield',
                'cor' => 'text-primary bg-primary/10',
                'titulo' => 'Como protegemos os dados',
                'texto' => 'Em produção, todo o tráfego é cifrado com HTTPS (com HSTS, que impede o browser de voltar a http). Podes ativar a autenticação de dois fatores (2FA) com uma app como o Google Authenticator, ou entrar com passkeys. Há limites de tentativas no login, no registo, na recuperação de password e na API, e o registo tem proteção contra bots. Os tokens da API expiram ao fim de 7 dias e são cancelados quando mudas a password.',
            ],
            [
                'icone' => 'scroll-text',
                'cor' => 'text-cyan bg-cyan/10',
                'titulo' => 'Os teus direitos',
                'texto' => 'Em "O Meu Perfil" podes, a qualquer momento: corrigir o nome, email, foto e password (retificação); descarregar todos os teus dados num ficheiro (acesso e portabilidade); e eliminar a conta (apagamento). Se achares que os teus dados não estão a ser bem tratados, podes apresentar queixa à Comissão Nacional de Proteção de Dados (CNPD, www.cnpd.pt).',
            ],
            [
                'icone' => 'file-text',
                'cor' => 'text-violet bg-violet/10',
                'titulo' => 'Base legal',
                'texto' => 'O tratamento segue o Regulamento Geral sobre a Proteção de Dados (Regulamento (UE) 2016/679, RGPD) e a Lei n.º 58/2019, de 8 de agosto, que o executa em Portugal. Os dados da conta são tratados para prestar o serviço que pedes ao registar-te (artigo 6.º, n.º 1, alínea b) do RGPD). As regras sobre cookies seguem a Lei n.º 41/2004 (privacidade nas comunicações eletrónicas).',
            ],
            [
                'icone' => 'eye',
                'cor' => 'text-gold bg-gold/10',
                'titulo' => 'Acessibilidade',
                'texto' => 'O site segue as Diretrizes de Acessibilidade WCAG 2.1, nível AA: pode ser usado só com o teclado (o primeiro Tab mostra "Saltar para o conteúdo"), funciona com leitores de ecrã, tem contraste suficiente e respeita a opção "reduzir movimento" do sistema, desligando as animações. O carrossel da página inicial pode ser parado. Todas as páginas são verificadas automaticamente com o axe-core em cada execução dos testes.',
            ],
        ];
    @endphp

    <div class="mx-auto max-w-3xl animate-fade-in space-y-6">
        <div>
            <h1 class="page-title text-3xl md:text-3xl">Política de <span class="text-gradient">Privacidade</span></h1>
            <p class="page-subtitle">Como tratamos os teus dados no {{ config('app.name') }}. Última atualização: {{ \Illuminate\Support\Carbon::parse(config('legal.atualizado_em'))->locale('pt')->translatedFormat('j \d\e F \d\e Y') }}.
                Ver também os <a href="{{ route('termos') }}" class="link">Termos de Utilização</a>.</p>
        </div>

        @foreach ($seccoes as $seccao)
            <section class="glass-card rounded-2xl p-6 md:p-8">
                <h2 class="mb-3 flex items-center gap-3 font-display text-lg font-bold">
                    <span class="rounded-lg p-2 {{ $seccao['cor'] }}"><i data-lucide="{{ $seccao['icone'] }}" class="h-4 w-4"></i></span>
                    {{ $seccao['titulo'] }}
                </h2>
                <p class="max-w-[65ch] text-sm leading-relaxed text-muted-foreground">{{ $seccao['texto'] }}</p>
            </section>
        @endforeach
    </div>
@endsection
