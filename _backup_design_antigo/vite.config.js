import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/react/home-hero.jsx',
                'resources/js/react/estudios-gallery.jsx',
                'resources/js/react/home-destaques-gallery.jsx',
                'resources/js/react/jogos-gallery.jsx',
                'resources/js/react/boot-loader.jsx',
                'resources/js/react/falling-title.jsx',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        react(),
    ],
    server: {
        // Em alguns Windows, "localhost" resolve para [::1] (IPv6), mas o
        // Vite só ficava a ouvir em IPv4 — os scripts apontavam para um
        // endereço a que o browser não conseguia ligar-se, e por isso
        // NENHUM componente React (Tornado, galerias, etc.) carregava em
        // modo de desenvolvimento. Fixar em 127.0.0.1 elimina a ambiguidade.
        host: '127.0.0.1',
        strictPort: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
