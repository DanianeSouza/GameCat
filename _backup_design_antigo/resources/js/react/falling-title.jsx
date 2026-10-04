import { createRoot } from 'react-dom/client';
import GravityFall from './GravityFall.tsx';

document.querySelectorAll('[data-falling-title]').forEach((el) => {
    const text = el.dataset.text || '';
    const tag = el.dataset.tag || 'h1';

    createRoot(el).render(
        <GravityFall
            text={text}
            tag={tag}
            color="#f8fafc"
            font={{
                fontFamily: '"Space Grotesk", "Segoe UI", Arial, sans-serif',
                fontWeight: 600,
                fontSize: 26,
                lineHeight: 1.2,
                letterSpacing: '0em',
                textAlign: 'center',
            }}
            split="char"
            startY={-40}
            startOpacity={0}
            stagger={0.025}
            transition={{ type: 'spring', stiffness: 380, damping: 22, mass: 0.6 }}
        />
    );
});
