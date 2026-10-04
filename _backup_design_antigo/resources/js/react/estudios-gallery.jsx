import { createRoot } from 'react-dom/client';
import { useEffect, useRef, useState } from 'react';
import FloatingGallery from './FloatingGallery.tsx';

// FloatingGallery renderiza sempre num "palco" interno fixo de 1200x800px
// (ver FloatingGallery.tsx, minWidth/minHeight). O nosso card na página de
// Estúdios é muito mais pequeno do que isso, o que fazia a maior parte das
// imagens ficarem escondidas fora da área visível (cortadas pelo overflow).
// Este wrapper mede o espaço real disponível e aplica um scale proporcional
// para que TODAS as imagens fiquem sempre visíveis, centradas no card.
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
                    speed={30}
                    reach={0}
                    fade={35}
                />
            </div>
        </div>
    );
}

const mountPoint = document.getElementById('estudios-gallery-root');

if (mountPoint) {
    const images = window.__ESTUDIOS_GALLERY_IMAGES || [];
    createRoot(mountPoint).render(<ScaledFloatingGallery images={images} />);
}
