import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            // Entradas do design atual: o CSS (Tailwind) e o JavaScript base
            // (ícones Lucide, menu mobile, partilhar reviews...). As antigas
            // animações React foram retiradas das páginas e estão guardadas em
            // _backup_design_antigo/ para serem reintegradas mais tarde.
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        // O plugin do React fica ativo para quando as animações voltarem.
        react(),
    ],
    server: {
        // Em alguns Windows, "localhost" resolve para [::1] (IPv6), mas o
        // Vite só ficava a ouvir em IPv4, e os assets não carregavam em modo
        // de desenvolvimento. Fixar em 127.0.0.1 elimina a ambiguidade.
        host: '127.0.0.1',
        strictPort: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
