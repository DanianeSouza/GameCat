import { createRoot } from 'react-dom/client';
import Vortex from './Tornado.tsx';

const mountPoint = document.getElementById('tornado-hero-root');

if (mountPoint) {
    createRoot(mountPoint).render(
        <Vortex
            background="transparent"
            topRadius={260}
            waistRadius={40}
            waistPosition={50}
            bottomRadius={620}
            twist={2.4}
            zoom={72}
            speed={7}
            lineOptions={{ count: 60, color: '#00e676', glow: 7 }}
            dots
            dotOptions={{ count: 500, size: 16, color: '#00e5ff', glow: 7, flicker: 9 }}
            comets
            cometOptions={{ count: 3, speed: 5, color: '#ffd54f', glow: 6, tail: 12, delay: 10, collide: 5 }}
            repel={false}
        />
    );
}
