# GameCat

[![Testes](https://github.com/DanianeSouza/GameCat/actions/workflows/testes.yml/badge.svg)](https://github.com/DanianeSouza/GameCat/actions/workflows/testes.yml)
[![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP_8.3-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net)
[![React](https://img.shields.io/badge/React-20232A?style=flat&logo=react&logoColor=61DAFB)](https://react.dev)
[![Tailwind](https://img.shields.io/badge/Tailwind_CSS_4-06B6D4?style=flat&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Playwright](https://img.shields.io/badge/Playwright-2EAD33?style=flat&logo=playwright&logoColor=white)](https://playwright.dev)

Catálogo de jogos de **mobile, PC e consolas** (Android, iOS, PC, PlayStation, Xbox e Nintendo), com estúdios, editoras, lojas e reviews da comunidade, feito em Laravel.

> Começou como "Xbox CRM" (só jogos Xbox). O nome que aparece no site vem de `APP_NAME` no `.env` (`APP_NAME="GameCat"`), por isso pode ser mudado a qualquer momento sem tocar no código.

Projeto académico de **Daniane Souza**, desenvolvido para a unidade curricular **Testes e Qualidade de Software**. Além das funcionalidades, o foco é a qualidade: testes automáticos (PHPUnit e Playwright), acessibilidade WCAG 2.1 AA, segurança e conformidade com o RGPD.

## Destaques

- **Catálogo real** com jogos importados da API RAWG, filtros, comparador, pesquisa rápida (`Ctrl+K`) e estatísticas.
- **Comunidade:** reviews, respostas, favoritos, seguir estúdios e utilizadores, denúncias e moderação por papéis.
- **Segurança:** 2FA e passkeys, login com Google, limites de pedidos, cabeçalhos de segurança, CSP e proteção contra bots.
- **Privacidade (RGPD):** exportar os meus dados, eliminar conta, Termos e Política de Privacidade.
- **Qualidade:** testes PHPUnit e Playwright, verificação de acessibilidade WCAG 2.1 AA com axe-core e auditoria de dependências, tudo a correr no GitHub Actions.
- **Arquitetura em camadas** (Controller → Service / Query), garantida por um teste automático.

## Demonstração em vídeo

[![Vídeo de demonstração do GameCat](https://img.youtube.com/vi/EpEHxcE96Xs/maxresdefault.jpg)](https://youtu.be/EpEHxcE96Xs)

Percurso pelas principais funcionalidades (clica na imagem para ver no YouTube).

## Capturas de ecrã

<!-- Guarda as capturas em docs/screenshots/ com estes nomes e elas aparecem aqui -->
| Página inicial | Ficha do jogo |
| --- | --- |
| ![Página inicial](docs/screenshots/inicio.png) | ![Ficha do jogo](docs/screenshots/jogo.png) |
| **Catálogo e filtros** | **Estatísticas** |
| ![Catálogo](docs/screenshots/catalogo.png) | ![Estatísticas](docs/screenshots/estatisticas.png) |

## Índice

- [Destaques](#destaques)
- [Demonstração em vídeo](#demonstração-em-vídeo)
- [Capturas de ecrã](#capturas-de-ecrã)
- [Funcionalidades](#funcionalidades)
- [Tecnologias](#tecnologias)
- [Instalação](#instalação)
- [Configuração (.env)](#configuração-env)
- [Comandos do projeto](#comandos-do-projeto)
- [Testes](#testes)
- [Segurança e privacidade](#segurança-e-privacidade)
- [API](#api)
- [Organização do código](#organização-do-código)
- [Publicar em produção](#publicar-em-produção)
- [Créditos](#créditos)
- [Contacto](#contacto)

## Funcionalidades

**Catálogo**

- Jogos reais importados da API [RAWG](https://rawg.io), equilibrados por secção, com capas, galerias e descrições guardadas no próprio servidor.
- **Secções por plataforma:** Mobile (Android, iOS), PC e Consolas (PlayStation, Xbox, Nintendo). Cada jogo pode estar em várias plataformas, e cada secção pode ser filtrada pela plataforma concreta (PS5, PS4...).
- **Estúdios** (quem desenvolve) e **editoras** (quem publica: Ubisoft, EA, Sony, Nintendo...), cada um com a sua página.
- **Lojas** onde cada jogo está à venda (Steam, PlayStation Store, eShop, Google Play, App Store...).
- Página inicial com montra de destaques (troca automática, com botão para parar), atalhos para as secções, jogos populares e estúdios em mosaico de capas.
- Catálogo em capas com pesquisa e filtros (plataforma, estúdio, editora, loja, género, PEGI) e comparação de até 4 jogos.
- Comparador de jogos lado a lado.
- Ficha de cada jogo com a capa em destaque (com a cor dominante da capa), painel **Onde jogar** (plataformas, lojas, estúdio e editoras), galeria 3D, reviews e **jogos semelhantes**.
- **Pesquisa rápida** em todas as páginas com `Ctrl+K` ou `/`, com capas e navegação pelo teclado.
- Página pública de **estatísticas**: lançamentos por ano, géneros, plataformas, PEGI, estúdios e editoras com mais jogos e avaliações.

**Comunidade**

- Reviews de 1 a 5 estrelas, respostas, denúncias e partilha.
- Favoritos, seguir estúdios (com aviso por email quando lançam um jogo novo) e seguir outros utilizadores.
- Perfil público com foto.

**Contas e segurança**

- Registo, login, verificação de email e recuperação de password (Laravel Fortify).
- Autenticação de dois fatores (2FA) e passkeys; login com conta Google (Laravel Socialite).
- No perfil: **descarregar os meus dados** (RGPD) e eliminar a conta.

**Papéis**

| Papel | Pode |
| --- | --- |
| Visitante | Ver o catálogo, as reviews e as estatísticas. |
| Normal | Escrever reviews e respostas, favoritos, seguir, denunciar e editar jogos. |
| Moderador | Tratar denúncias e apagar reviews ou respostas de outros utilizadores. |
| Administrador | Criar e apagar estúdios, jogos, editoras e plataformas; mudar papéis; suspender/reativar contas (com motivo); enviar o link de reposição de password; desativar o 2FA de quem perdeu o telemóvel; apagar contas a pedido (as reviews ficam como "Utilizador removido"); exportar CSV e ver o registo de auditoria. |

O administrador **não cria contas nem edita o nome, email ou password de outras pessoas**, de propósito: cada pessoa regista-se e trata dos seus dados, e um admin que soubesse ou mudasse a password de alguém podia entrar na conta dessa pessoa. Também não suspende nem apaga outro administrador (tem de lhe tirar o papel primeiro). Tudo fica na auditoria.

**Interface**

- Design escuro próprio em azul elétrico e magenta, com animações WebGL da Originkit (componentes gratuitos), entradas ao fazer scroll, cartões com inclinação 3D e transição da capa da lista para a ficha do jogo.
- Respeita a opção "reduzir movimento" do sistema, desligando as animações.
- Instalável como aplicação (PWA).

## Tecnologias

- **Back-end:** PHP 8.3+, Laravel 13, Fortify, Sanctum, Socialite, Scout, MySQL.
- **Front-end:** Blade, Tailwind CSS 4, Vite, JavaScript sem frameworks, React só nas animações Originkit (three.js), ícones Lucide.
- **Testes:** PHPUnit (SQLite em memória), Playwright e axe-core.

## Instalação

**Requisitos:**

- PHP 8.3 ou superior, com as extensões `pdo_mysql`, `pdo_sqlite` (para os testes), `gd` (imagens), `mbstring` e `fileinfo`.
- Composer, Node.js 20+ e MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# configura a base de dados MySQL no .env antes de continuar
php artisan migrate
php artisan storage:link
npm run build          # ou "npm run dev" durante o desenvolvimento
php artisan serve
```

### Importar o catálogo (RAWG)

1. Cria uma conta gratuita em [rawg.io/apidocs](https://rawg.io/apidocs) e copia a chave.
2. No `.env`, preenche `RAWG_API_KEY=a_tua_chave`.
3. Importa os jogos:

```bash
php artisan jogos:importar --limpar   # 1.ª vez: apaga o catálogo atual e importa 20 jogos por secção
php artisan jogos:cores               # calcula a cor de destaque de cada capa
```

As imagens ficam em `storage/app/public`, por isso as visitas ao site não dependem da RAWG. O plano gratuito da RAWG obriga a mostrar um link para a fonte, que está no rodapé de todas as páginas.

Depois de atualizar o código, corre sempre `php artisan migrate` para aplicar as migrations novas.

## Configuração (.env)

Além da base de dados, estas são as variáveis próprias do projeto (todas estão no `.env.example`):

| Variável | Para que serve |
| --- | --- |
| `APP_NAME` | Nome do site (aparece no logótipo, nos títulos, nos emails, nos Termos e na app instalável). |
| `RAWG_API_KEY` | Chave da API RAWG, usada só no servidor para importar jogos. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Login com a Google. |
| `MAIL_*` | Envio de emails (verificação, recuperação de password, avisos). Em desenvolvimento usa-se o Mailtrap, que apanha os emails sem os entregar. |
| `FORCAR_HTTPS` | Redireciona http para https e gera os links em https. Ligado sozinho quando `APP_ENV=production`. |
| `SESSION_SECURE_COOKIE` | Cookie de sessão só por https. Por omissão ligado quando `APP_ENV=production`. |
| `SEGURANCA_CSP` | Content-Security-Policy (só scripts do próprio site). Ligado por omissão. |
| `EXIGIR_2FA_PAPEIS` | Administradores e moderadores só usam a gestão com 2FA ativo. |
| `LEGAL_RESPONSAVEL` | Nome que aparece nos Termos de Utilização como responsável pelo site. |
| `LEGAL_CONTACTO_EMAIL` | Email de contacto mostrado nos Termos. Se ficar vazio, os Termos remetem para os contactos deste repositório. |

## Comandos do projeto

```bash
php artisan jogos:importar                          # atualiza o catálogo sem duplicar (20 jogos por secção)
php artisan jogos:importar --por-seccao=40          # mais jogos de cada secção
php artisan jogos:importar --seccoes=android,ios    # só algumas secções (android, ios, pc, playstation, xbox, nintendo)
php artisan jogos:extras                            # links das lojas e trailers dos jogos já importados (--todos para refazer)
php artisan catalogo:verificar                      # procura dados suspeitos sem precisar da RAWG (imagens repetidas entre jogos, estúdios de portes, nomes repetidos, imagens em falta)
php artisan catalogo:reparar                        # compara cada jogo com a ficha da RAWG e mostra o que está diferente, sem mudar nada
php artisan catalogo:reparar --aplicar              # corrige com os dados da RAWG (junta repetidos, estúdio principal, plataformas)
php artisan catalogo:reparar --aplicar --imagens    # e volta a descarregar a capa e a galeria de cada jogo
php artisan jogos:cores                     # cor de destaque dos jogos que ainda não a têm (--todos recalcula)
php artisan imagens:otimizar                # reduz as imagens (máx. 1600 px) e cria as miniaturas WebP dos cartões
php artisan imagens:limpar-orfas             # apaga imagens que já nenhum jogo, estúdio ou utilizador usa (pede confirmação)
php artisan dados:limpar                    # apaga pedidos de password expirados e pontuações antigas do ranking
php artisan schedule:work                   # corre as tarefas agendadas (ver routes/console.php) enquanto estiver aberto
```

`jogos:cores` e `imagens:otimizar` precisam da extensão `gd` do PHP e avisam se ela não estiver ativa.

## Testes

### Testes unitários e de funcionalidade (PHPUnit)

```bash
php artisan test
```

`tests/Unit` tem as funções que não precisam da base de dados (validação de URLs, máscara de email, badges); `tests/Feature` testa pedidos HTTP completos. Usam SQLite em memória (ver `phpunit.xml`), por isso não mexem na base de dados MySQL. Cobrem as regras de negócio, as permissões de cada papel, as correções da auditoria de segurança, as páginas de erro e cada ponto da checklist de segurança e RGPD.

### Testes no browser (E2E) e acessibilidade

O Playwright abre o site num Chromium a sério e faz o que um utilizador faria: usar a montra, pesquisar com `Ctrl+K`, filtrar o catálogo, comparar jogos, entrar, favoritar, escrever uma review e sair.

```bash
npx playwright install chromium   # só na primeira vez
npm run build                     # os testes usam os ficheiros compilados (fecha o "npm run dev" antes)
npm run test:e2e                  # ou: npm run test:e2e -- --ui  (modo visual)
npx playwright show-report        # relatório em HTML do último resultado
```

O servidor de testes arranca sozinho (ver `playwright.config.js`) com uma base SQLite própria (`database/e2e.sqlite`), recriada em cada execução com o `E2ESeeder`. Nenhum email é enviado e a base MySQL não é tocada.

`tests/e2e/acessibilidade.spec.js` corre o **axe-core** (o motor do Lighthouse) em todas as páginas contra as regras WCAG 2.1 A/AA e falha se houver problemas graves. Verificado também: navegação só com teclado (link "Saltar para o conteúdo", foco visível, setas na montra e na pesquisa), botão para parar a montra (WCAG 2.2.2) e a opção "reduzir movimento".

### Testes automáticos no GitHub (GitHub Actions)

`.github/workflows/testes.yml` corre tudo sozinho a cada `git push` e em cada pull request, numa máquina limpa (sem `.env` nem base de dados: usa o `.env.example` e SQLite):

| Job | O que faz |
| --- | --- |
| Testes PHP (PHPUnit) | instala as dependências, compila o front-end e corre `php artisan test` |
| Testes E2E (Playwright) | só depois do anterior passar: instala o Chromium e corre os testes no browser, incluindo a acessibilidade; se falhar, guarda o relatório em "Artifacts" |
| Dependências | `composer audit` e `npm audit`: falha se algum pacote tiver uma vulnerabilidade conhecida |

O resultado aparece no separador **Actions** do repositório, com um visto verde ou uma cruz vermelha em cada commit, e no selo no topo deste README. Também se pode lançar à mão: Actions > Testes > Run workflow. Não precisa de segredos: nenhuma chave (RAWG, Google, email) é usada nos testes.

## Segurança e privacidade

| Ponto | Como está tratado |
| --- | --- |
| HTTPS e cifra do tráfego | Em produção, os pedidos http são redirecionados para https (`ForcarHttps`) e é enviado HSTS durante 1 ano. O certificado e a sua renovação automática são do alojamento (ex.: Let's Encrypt). |
| Passwords | Guardadas com bcrypt; mínimo de 8 caracteres, com letras e números. |
| 2FA / MFA | Códigos de uma app autenticadora (com códigos de recuperação) e passkeys. Admins e moderadores sem 2FA veem um aviso, e com `EXIGIR_2FA_PAPEIS=true` ficam bloqueados na gestão. |
| Chaves e tokens | Chaves só no `.env` (fora do Git) e usadas apenas no servidor. Os tokens da API expiram em 7 dias e são revogados quando a password muda. |
| Bots | Registo com campo-armadilha e tempo mínimo de preenchimento; limite por IP no registo e na recuperação de password; email verificado obrigatório. |
| Abuso e DDoS (na aplicação) | Limites por minuto: login 5, API 60, pesquisa 60, e 10 para reviews, respostas, denúncias e imagens. Um DDoS de rede trava-se à frente do servidor (ex.: Cloudflare). |
| Cabeçalhos | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` e HSTS (`SecurityHeaders`). |
| RGPD | Política de Privacidade em `/privacidade` (dados, cookies, prazos, direitos, CNPD). No perfil dá para corrigir os dados, descarregá-los em JSON e eliminar a conta. Só há cookies necessários e nenhum rastreio, por isso não é preciso aviso de consentimento. |
| Termos de Utilização | Página `/termos`, adaptada a um site gratuito sem vendas. Aceitação expressa no registo, com a data guardada em `users.termos_aceites_em`. Responsável e contacto em `config/legal.php`. |
| Acessibilidade | WCAG 2.1 AA, verificada automaticamente com axe-core. |

Os testes destes pontos estão em `tests/Feature/SegurancaRgpdTest.php` e `tests/Feature/TermosUtilizacaoTest.php`.

## API

Todas as rotas ficam em `/api` e, exceto o login, exigem o cabeçalho `Authorization: Bearer <token>`. Limite de 60 pedidos por minuto.

| Método | Rota | Descrição |
| --- | --- | --- |
| POST | `/api/login` | Devolve um token (email e password; `code` ou `recovery_code` se a conta tiver 2FA). Limite de 5 tentativas por minuto. |
| POST | `/api/logout` | Revoga o token atual. |
| GET | `/api/me` | Dados públicos do utilizador autenticado. |
| GET | `/api/jogos`, `/api/jogos/{id}` | Lista paginada / detalhe de jogos. |
| GET | `/api/jogos/pesquisar?q=` | Pesquisa de jogos (Laravel Scout). |
| GET | `/api/estudios`, `/api/estudios/{id}` | Lista paginada / detalhe de estúdios. |

## Organização do código

O código está organizado em camadas, e cada pedido segue sempre o mesmo caminho:

```
Rota → Middleware → Form Request → Controller → Service (escrita) / Query (leitura) → Vista
```

| Pasta | Responsabilidade |
| --- | --- |
| `routes/web.php`, `routes/api.php` | Endereços e quem lhes pode aceder (`auth`, `admin`, `moderator`, `exigir2fa`, limites de pedidos). |
| `app/Http/Middleware` | `ForcarHttps`, `SecurityHeaders`, `ProtecaoFormulariosPublicos` (bots), `Exigir2faPapeis`, papéis e idioma. |
| `app/Http/Requests` | Validação de cada formulário, num só sítio (ex.: `JogoRequest` serve para criar e editar). |
| `app/Http/Controllers` | Recebem o pedido, chamam um Service ou uma Query e devolvem a resposta. Não tocam na base de dados. |
| `app/Services` | Casos de uso que **alteram** dados: `JogoService`, `EstudioService`, `ComunidadeService`, `GaleriaService`, `ContaService`, `GestaoUtilizadoresService`, `PasswordService`, `SessoesService`, `InteracoesService`, `ManutencaoService`... Em `Rawg/` fica a importação e a reparação do catálogo com a API RAWG. |
| `app/Queries` | Consultas de **leitura**: `JogosQuery`, `EstudiosQuery`, `EditorasQuery`, `PlataformasQuery`, `InicioQuery`, `DashboardQuery`, `PerfilQuery`, `UtilizadoresQuery`, `ComunidadeQuery`, `DenunciasQuery`, `PesquisaRapidaQuery`, `AuditoriaQuery`, `ApiQuery`, `EstatisticasQuery`, `RankingQuery`. |
| `app/Support/Plataformas.php` | Famílias de plataformas (Android, iOS, PC, PlayStation, Xbox, Nintendo) e secções (Mobile, PC, Consolas). A família de cada plataforma é deduzida do slug da RAWG. |
| `app/Console/Commands` | Comandos `php artisan` do projeto (`jogos:importar`, `jogos:extras`, `jogos:cores`, `catalogo:verificar`, `catalogo:reparar`, `imagens:otimizar`, `imagens:limpar-orfas`, `dados:limpar`). Só mostram o progresso; o trabalho é feito pelos Services. |
| `app/Providers/PermissoesServiceProvider.php` | Todas as permissões (Gates), usadas nas rotas, nos controllers e nas vistas com `@can`. |
| `app/Support` | Peças pequenas sem base de dados: exportação CSV, ficheiros, imagens, pesquisa LIKE, máscara de email, plurais (`@contar`) e datas (`@haQuanto`), badges, prémios. A exceção é `Auditoria::registar()`, que funciona como um log chamado pelos Services. |
| `app/Models` | `User` (papéis: `isAdmin()`, `isModerator()`, `podeModerar()`) e `Jogo` (constante `PEGIS`, pesquisa Scout). |
| `config/seguranca.php`, `config/legal.php` | Opções de segurança (HTTPS, 2FA, anti-bot) e dados dos Termos (responsável, contacto, data). |
| `resources/views` | Vistas Blade. As páginas de erro estão em `resources/views/errors`. |
| `resources/js` | `movimento.js` (montra, entradas, inclinação 3D, transição de capas), `pesquisa.js` (Ctrl+K), `animacoes.js` (Originkit). |
| `tests/Feature`, `tests/e2e` | Testes PHPUnit e testes no browser (Playwright + axe). |

Regra das camadas: **só `app/Queries` e `app/Services` usam a base de dados** (`DB::`). O teste `ArquiteturaTest::test_so_queries_e_services_acedem_a_base_de_dados` falha se um controller, comando, provider ou peça de `app/Support` o fizer.

O projeto usa o query builder (`DB::table`) em vez de Models Eloquent, por isso as permissões usam Gates (que aceitam os objetos simples devolvidos pelo `DB::table`) em vez de Policies.

## Publicar em produção

1. Alojamento com HTTPS e certificado com renovação automática (ex.: Let's Encrypt).
2. No `.env` do servidor:
   - `APP_ENV=production` e `APP_DEBUG=false`;
   - `APP_URL` com o domínio real (os links dos emails usam-no) e `EXIGIR_2FA_PAPEIS=true` (o cookie de sessão fica só por https automaticamente em produção);
   - email real em `MAIL_*`, em vez do Mailtrap;
   - `LEGAL_CONTACTO_EMAIL` com um email que alguém leia.
3. `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`, `php artisan storage:link` e `php artisan optimize`.
4. Agendador (limpezas diárias, ver `routes/console.php`): no cron do servidor, `* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1`.
5. Opcional: Cloudflare à frente do site, para proteção contra DDoS.

## Créditos

- Dados e imagens dos jogos: [RAWG](https://rawg.io).
- Animações: componentes gratuitos da Originkit (Tornado, Particle Saturn, Globe Study, Sphere Gallery 3D, Glyph Ripple e Gyro Loader).
- Ícones: [Lucide](https://lucide.dev). Fontes: Plus Jakarta Sans, Bricolage Grotesque e Pixelify Sans (via Fontsource, alojadas no próprio site).

Este projeto não é afiliado, patrocinado nem aprovado por nenhum fabricante de consolas ou editora. PlayStation (Sony), Xbox (Microsoft), Nintendo Switch (Nintendo), Android (Google), iOS e App Store (Apple), Steam (Valve) e as restantes marcas pertencem aos respetivos titulares. Os jogos, capas e marcas pertencem às respetivas editoras e estúdios.

## Contacto

Para dúvidas, sugestões, pedidos sobre dados pessoais ou para reportar um problema, abre uma **issue** neste repositório. Se for definido um `LEGAL_CONTACTO_EMAIL`, esse email aparece também nos Termos de Utilização do site (`/termos`).

---

© 2026 Daniane Souza. Projeto académico; todos os direitos reservados.
