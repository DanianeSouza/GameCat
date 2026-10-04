import { createRoot } from 'react-dom/client';
import { useEffect, useRef, useState } from 'react';
import FloatingGallery from './FloatingGallery.tsx';

// Mesmo mecanismo de escala usado em estudios-gallery.jsx: o FloatingGallery
// desenha sempre dentro de um "palco" interno fixo de 1200x800px, por isso
// aplicamos um scale proporcional ao espaço real do card "Em destaque" da
// página inicial, para nenhuma logo ficar cortada.
const NATIVE_W = 1200;
const NATIVE_H = 800;

function ScaledFloatingGallery({ images }) {
    const wrapRef = useRef(null);
    const [scale, setScale] = useState(1);

    useEffect(() => {
        const el = wrapRef.current;
        if (!el) return undefined;

        const update = () => {
            const w = el.clientWidth;
            const h = el.clientHeight;
            if (w > 0 && h > 0) {
                setScale(Math.min(w / NATIVE_W, h / NATIVE_H));
            }
        };

        update();
        const observer = new ResizeObserver(update);
        observer.observe(el);
        return () => observer.disconnect();
    }, []);

    return (
        <div ref={wrapRef} style={{ position: 'absolute', inset: 0, overflow: 'hidden' }}>
            <div
                style={{
                    position: 'absolute',
                    top: '50%',
                    left: '50%',
                    width: NATIVE_W,
                    height: NATIVE_H,
                    marginLeft: -NATIVE_W / 2,
                    marginTop: -NATIVE_H / 2,
                    transformOrigin: 'center center',
                    transform: `scale(${scale})`,
                }}
            >
                <FloatingGallery
                    images={images}
                    background="transparent"
                    cardWidth={150}
                    cardHeight={150}
                    rounded={22}
                    speed={26}
                    reach={0}
                    fade={35}
                />
            </div>
        </div>
    );
}

const mountPoint = document.getElementById('home-destaques-gallery-root');

if (mountPoint) {
    const images = window.__HOME_DESTAQUES_IMAGES || [];
    createRoot(mountPoint).render(<ScaledFloatingGallery images={images} />);
}
