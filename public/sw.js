// Service Worker do site.
//
// Propósito único: tornar o site instalável (PWA) e dar uma cache leve
// aos ficheiros estáticos (CSS, ícones). NUNCA intercepta pedidos
// dinâmicos (páginas HTML, formulários POST, rotas autenticadas) — isso
// evitaria problemas com sessões e tokens CSRF numa aplicação Laravel.

// Mudar a versão (v2, v3...) apaga a cache antiga nos browsers dos visitantes.
const CACHE_NAME = 'catalogo-estaticos-v4'; // v4: cache com limite de ficheiros

// Máximo de ficheiros guardados: as capas de centenas de jogos enchiam o
// disco do visitante sem limite. Passando disto, saem os mais antigos.
const MAXIMO_FICHEIROS = 150;
const FICHEIROS_PARA_CACHE = [
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(FICHEIROS_PARA_CACHE))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((chaves) => Promise.all(
            chaves.filter((chave) => chave !== CACHE_NAME).map((chave) => caches.delete(chave))
        ))
    );
    self.clients.claim();
});

// Extensões consideradas "estáticas" — só estas passam pela cache.
const EXTENSOES_ESTATICAS = ['.css', '.png', '.jpg', '.jpeg', '.webp', '.svg', '.ico', '.woff', '.woff2'];

/** Apaga os ficheiros mais antigos da cache quando passa do máximo. */
async function aparar(cache) {
    const chaves = await cache.keys();
    await Promise.all(chaves.slice(0, Math.max(0, chaves.length - MAXIMO_FICHEIROS)).map((pedido) => cache.delete(pedido)));
}

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    // Só GET, só mesma origem, só ficheiros estáticos — todo o resto
    // (páginas, POST/PUT/DELETE, pedidos a outra origem) vai direto à rede.
    const ehEstatico = event.request.method === 'GET'
        && url.origin === self.location.origin
        && EXTENSOES_ESTATICAS.some((ext) => url.pathname.endsWith(ext));

    if (!ehEstatico) {
        return;
    }

    event.respondWith(
        caches.match(event.request).then((respostaCache) => {
            const pedidoRede = fetch(event.request).then((respostaRede) => {
                // Só respostas boas: um 404 ou 500 não fica guardado como se fosse a imagem
                if (respostaRede.ok) {
                    const copia = respostaRede.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copia).then(() => aparar(cache)));
                }
                return respostaRede;
            }).catch(() => respostaCache);

            // Stale-while-revalidate: mostra a versão em cache já (se existir)
            // e atualiza a cache em segundo plano para a próxima vez.
            return respostaCache || pedidoRede;
        })
    );
});
