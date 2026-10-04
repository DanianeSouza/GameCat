@extends('layouts.dashboard')

@section('title', 'Termos de Utilização')

{{--
    Termos de Utilização do site, escritos para o que o site realmente
    faz: catálogo gratuito, contas, reviews e API. Não há vendas, por isso
    as regras de lojas online (preços, pagamentos, entregas, devoluções)
    não se aplicam. As cláusulas seguem o regime das cláusulas contratuais
    gerais (Decreto-Lei n.º 446/85): sem exclusões totais de
    responsabilidade nem alterações ou suspensões "sem aviso e sem motivo",
    que seriam nulas perante um consumidor.
--}}
@section('content')
    @php
        $site = config('app.name');
        $responsavel = config('legal.responsavel');
        $email = config('legal.contacto_email');
        $atualizado = \Illuminate\Support\Carbon::parse(config('legal.atualizado_em'))->locale('pt')->translatedFormat('j \d\e F \d\e Y');
        $contacto = $email ? "pelo email {$email}" : 'pelos contactos indicados no repositório do projeto';

        $seccoes = [
            ['titulo' => 'Quem somos', 'paragrafos' => [
                "O {$site} é um projeto académico gratuito, criado e mantido por {$responsavel}, para catalogar jogos de mobile, PC e consolas e partilhar opiniões sobre eles. Podes contactar-nos {$contacto}.",
                "O {$site} não é afiliado, patrocinado nem aprovado por nenhum fabricante de consolas ou editora. PlayStation (Sony), Xbox (Microsoft), Nintendo Switch (Nintendo), Android (Google), iOS e App Store (Apple), Steam (Valve) e as restantes marcas pertencem aos respetivos titulares e são usadas aqui apenas para identificar onde cada jogo está disponível.",
            ]],
            ['titulo' => 'Aceitação destes termos', 'paragrafos' => [
                'Estes Termos de Utilização aplicam-se a quem visita o site e a quem cria conta. Ao criar conta, aceitas estes termos de forma expressa (caixa no formulário de registo ou aviso ao continuar com a Google) e guardamos a data dessa aceitação. Se não concordares, podes continuar a ver o catálogo sem conta, ou eliminar a tua conta a qualquer momento.',
            ]],
            ['titulo' => 'A tua conta', 'lista' => [
                'Tens de ter pelo menos ' . config('legal.idade_minima') . ' anos para criar conta.',
                'Os dados da conta devem ser verdadeiros, e cada conta pertence a uma só pessoa.',
                'És responsável por manter a tua password em segredo. Recomendamos que atives a autenticação de dois fatores (2FA) no teu perfil.',
                'Se suspeitares que alguém entrou na tua conta, muda a password (isso também cancela os tokens da API) e avisa-nos.',
            ]],
            ['titulo' => 'Regras de utilização', 'paragrafos' => ["Ao usar o {$site}, comprometes-te a não:"], 'lista' => [
                'publicar conteúdo ilegal, ofensivo, discriminatório, que incite ao ódio ou à violência, ou que assedie outras pessoas;',
                'fazer-te passar por outra pessoa ou publicar dados pessoais de terceiros sem autorização;',
                'enviar spam, publicidade ou avaliações falsas (por exemplo, várias contas para inflacionar a nota de um jogo);',
                'carregar ficheiros com vírus ou outro código malicioso, ou imagens que não tens direito a usar;',
                'tentar contornar a segurança do site, aceder a contas ou áreas que não são tuas, ou ultrapassar os limites de pedidos;',
                'sobrecarregar o site (por exemplo, com ataques de negação de serviço) ou extrair dados de forma automática ("scraping"). Para usar os dados de forma automática, usa a API, dentro dos limites indicados abaixo.',
            ]],
            ['titulo' => 'O teu conteúdo (reviews, respostas e imagens)', 'paragrafos' => [
                "O que escreves e carregas continua a ser teu. Ao publicar, dás ao {$site} autorização gratuita e não exclusiva para o mostrar no site enquanto estiver publicado. Se apagares o conteúdo ou a conta, deixa de ser mostrado.",
                'És responsável pelo que publicas. Qualquer pessoa com conta pode denunciar uma review que viole estas regras; os moderadores analisam as denúncias e podem remover o conteúdo. Se um conteúdo teu for removido, podes pedir-nos o motivo e contestar a decisão ' . $contacto . '.',
            ]],
            ['titulo' => 'Propriedade intelectual', 'paragrafos' => [
                "O código, o design e os textos do {$site} pertencem a {$responsavel}. O site usa bibliotecas e componentes de terceiros ao abrigo das respetivas licenças.",
                'As informações e imagens dos jogos (nomes, capas, capturas de ecrã, descrições) vêm da base de dados RAWG (rawg.io), que é indicada como fonte em todas as páginas. Os jogos, capas e marcas pertencem às respetivas editoras e estúdios. Se és titular de algum destes conteúdos e queres que seja retirado, contacta-nos.',
            ]],
            ['titulo' => 'API', 'lista' => [
                'A API serve para consultar o catálogo de forma automática, com um token pessoal.',
                'O token é só teu: não o partilhes nem o publiques (por exemplo, em código num repositório público).',
                'Há um limite de 60 pedidos por minuto, e os tokens expiram ao fim de 7 dias.',
                'Podemos cancelar tokens usados de forma abusiva ou contrária a estes termos.',
            ]],
            ['titulo' => 'Disponibilidade e responsabilidade', 'paragrafos' => [
                "O {$site} é gratuito e fornecido tal como está. Por ser um projeto académico, pode ter interrupções, mudar ou ser descontinuado. Avisaremos com antecedência sempre que possível, para poderes descarregar os teus dados.",
                'As informações dos jogos vêm de uma fonte externa e podem ter erros ou estar desatualizadas.',
                'Não somos responsáveis por danos causados pelo uso do site por terceiros nem por sites externos. Nada nestes termos exclui ou limita a nossa responsabilidade em casos de dolo ou culpa grave, nem os direitos que a lei te garante e que não podem ser afastados por contrato.',
            ]],
            ['titulo' => 'Ligações para outros sites', 'paragrafos' => [
                'O site tem ligações para serviços externos, como a RAWG e o login com a Google. Esses serviços têm os seus próprios termos e políticas de privacidade, que não controlamos.',
            ]],
            ['titulo' => 'Eliminação da conta e medidas em caso de violação', 'paragrafos' => [
                'Podes eliminar a tua conta a qualquer momento, em "O Meu Perfil".',
                'Se violares estas regras, podemos remover o conteúdo em causa e, em casos graves ou repetidos, suspender ou eliminar a conta. Nesse caso informamos-te do motivo, e podes contestar a decisão ' . $contacto . '.',
            ]],
            ['titulo' => 'Privacidade', 'paragrafos' => [
                'A forma como tratamos os teus dados pessoais, os cookies que usamos e os teus direitos (acesso, correção, portabilidade, eliminação) estão explicados na Política de Privacidade.',
            ], 'ligacao' => ['rota' => 'privacidade', 'texto' => 'Ler a Política de Privacidade']],
            ['titulo' => 'Alterações a estes termos', 'paragrafos' => [
                'Se alterarmos estes termos, avisamos no site com pelo menos ' . config('legal.aviso_alteracoes_dias') . " dias de antecedência e atualizamos a data no topo desta página. Se não concordares com a nova versão, podes eliminar a conta antes de as alterações entrarem em vigor.",
            ]],
            ['titulo' => 'Lei aplicável e litígios', 'paragrafos' => [
                'Estes termos regem-se pela lei portuguesa. Os litígios são resolvidos nos tribunais portugueses, sem prejuízo das regras que protegem os consumidores, incluindo o direito de recorrer ao tribunal da tua área de residência.',
                "Como o {$site} é gratuito e não vende produtos nem serviços, não está abrangido pela obrigação de indicar entidades de resolução alternativa de litígios de consumo (Lei n.º 144/2015) nem pelo Livro de Reclamações Eletrónico. Mesmo assim, se tiveres alguma queixa, contacta-nos primeiro e tentaremos resolver.",
                'Se alguma parte destes termos for considerada inválida, o resto continua a aplicar-se.',
            ]],
        ];
    @endphp

    <div class="mx-auto max-w-3xl animate-fade-in space-y-8">
        <header>
            <h1 class="page-title text-3xl md:text-3xl">Termos de <span class="text-gradient">Utilização</span></h1>
            <p class="page-subtitle">Última atualização: {{ $atualizado }}.</p>
        </header>

        {{-- Índice: salta para cada secção --}}
        <nav aria-label="Índice" class="glass-card rounded-2xl p-5">
            <p class="mb-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase">Índice</p>
            <ol class="grid gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2">
                @foreach ($seccoes as $seccao)
                    <li><a href="#seccao-{{ $loop->iteration }}" class="text-muted-foreground hover:text-primary"><span class="tabular-nums">{{ $loop->iteration }}.</span> {{ $seccao['titulo'] }}</a></li>
                @endforeach
            </ol>
        </nav>

        @foreach ($seccoes as $seccao)
            <section id="seccao-{{ $loop->iteration }}" class="scroll-mt-24 space-y-3" aria-labelledby="titulo-seccao-{{ $loop->iteration }}">
                <h2 id="titulo-seccao-{{ $loop->iteration }}" class="font-display text-lg font-bold">
                    <span class="mr-1 text-primary tabular-nums">{{ $loop->iteration }}.</span> {{ $seccao['titulo'] }}
                </h2>
                @foreach ($seccao['paragrafos'] ?? [] as $paragrafo)
                    <p class="max-w-[65ch] text-sm leading-relaxed text-muted-foreground">{{ $paragrafo }}</p>
                @endforeach
                @if (! empty($seccao['lista']))
                    <ul class="max-w-[65ch] list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-muted-foreground marker:text-primary">
                        @foreach ($seccao['lista'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
                @if (! empty($seccao['ligacao']))
                    <a href="{{ route($seccao['ligacao']['rota']) }}" class="link inline-block text-sm">{{ $seccao['ligacao']['texto'] }}</a>
                @endif
            </section>
        @endforeach
    </div>
@endsection
