import { createRoot } from 'react-dom/client';
import { useEffect, useState } from 'react';
import OrbGrid from './OrbGrid.tsx';

const STORAGE_KEY = 'xboxcrm_splash_seen';
const MIN_VISIBLE_MS = 1100;
const FADE_MS = 400;

function BootLoader() {
    const [visible, setVisible] = useState(true);
    const [fading, setFading] = useState(false);

    useEffect(() => {
        const timer = setTimeout(() => {
            setFading(true);
            setTimeout(() => setVisible(false), FADE_MS);
        }, MIN_VISIBLE_MS);
        return () => clearTimeout(timer);
    }, []);

    if (!visible) return null;

    return (
        <div
            style={{
                position: 'fixed',
                inset: 0,
                zIndex: 9999,
                background: '#0a0e17',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                flexDirection: 'column',
                gap: '1.5rem',
                opacity: fading ? 0 : 1,
                transition: `opacity ${FADE_MS}ms ease`,
                pointerEvents: fading ? 'none' : 'auto',
            }}
        >
            <div style={{ width: 160, height: 160 }}>
                <OrbGrid
                    dotColor="#00e676"
                    accentColor="#00e5ff"
                    density={160}
                    dotSize={90}
                    speed={60}
                    spinTurns={1}
                    ball={{ spread: 100, turn: 0, tilt: 10 }}
                    pointer={{ drag: 0, damping: 20 }}
                />
            </div>
            <span
                style={{
                    fontFamily: '"Space Grotesk", "Segoe UI", Arial, sans-serif',
                    fontWeight: 600,
                    letterSpacing: '0.08em',
                    color: '#f8fafc',
                    fontSize: '1rem',
                    textTransform: 'uppercase',
                }}
            >
                Xbox CRM
            </span>
        </div>
    );
}

const mountPoint = document.getElementById('boot-loader-root');

if (mountPoint) {
    let alreadySeen = false;
    try {
        alreadySeen = !!sessionStorage.getItem(STORAGE_KEY);
        if (!alreadySeen) sessionStorage.setItem(STORAGE_KEY, '1');
    } catch (e) {
        // sessionStorage unavailable — treat as not seen, splash still shows once
    }

    if (alreadySeen) {
        mountPoint.remove();
    } else {
        createRoot(mountPoint).render(<BootLoader />);
    }
}
