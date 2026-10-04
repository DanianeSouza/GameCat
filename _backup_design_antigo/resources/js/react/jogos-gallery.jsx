import { createRoot } from 'react-dom/client';
import RotatingGallery from './RotatingGallery.tsx';

const mountPoint = document.getElementById('jogos-gallery-root');

if (mountPoint) {
    const images = window.__JOGOS_GALLERY_IMAGES || [];
    createRoot(mountPoint).render(
        <RotatingGallery
            images={images}
            background="transparent"
            spacing={26}
            cardWidth={220}
            cardHeight={130}
            radius={14}
            rotation={{ spin: 1.2, twist: 0.5, axis: 'y' }}
            tap
            scrollLock={false}
            hold={2}
            scrollSensitivity={8}
            smoothing={4}
            drag
            dragSensitivity={8}
        />
    );
}
