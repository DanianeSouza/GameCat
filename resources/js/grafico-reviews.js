/**
 * Gráfico "reviews por dia" do dashboard do admin (Chart.js).
 *
 * O Chart.js vem do npm e é empacotado pelo Vite (antes vinha de um CDN,
 * o que fazia o browser contactar outro site e executar código sem
 * verificação de integridade). Só é descarregado quando a página tem o
 * gráfico.
 *
 * Os dados vêm do atributo data-dias do <canvas>: {"2026-10-01": 3, ...}.
 */
export async function iniciarGraficoReviews() {
    const canvas = document.getElementById('graficoReviews');
    if (!canvas) return;

    const { Chart, LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip } = await import('chart.js');
    Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip);

    let porDia = {};
    try {
        porDia = JSON.parse(canvas.dataset.dias || '{}');
    } catch {
        return;
    }

    // As cores vêm dos tokens do design (resources/css/app.css)
    const estilos = getComputedStyle(document.documentElement);
    const corPrimaria = estilos.getPropertyValue('--color-primary').trim();
    const corTexto = estilos.getPropertyValue('--color-muted-foreground').trim();
    const corGrelha = estilos.getPropertyValue('--color-secondary').trim();

    const etiquetas = Object.keys(porDia).map((dia) => {
        const [, mes, d] = dia.split('-');
        return `${d}/${mes}`;
    });

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: etiquetas,
            datasets: [{
                label: 'Reviews criadas',
                data: Object.values(porDia),
                borderColor: corPrimaria,
                backgroundColor: corPrimaria + '22',
                pointRadius: 0,
                pointHoverRadius: 4,
                borderWidth: 2,
                tension: 0.35,
                fill: true,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { ticks: { color: corTexto, maxTicksLimit: 8 }, grid: { display: false }, border: { color: corGrelha } },
                y: { beginAtZero: true, ticks: { precision: 0, color: corTexto }, grid: { color: corGrelha + '80' }, border: { display: false } },
            },
            plugins: { legend: { display: false } },
        },
    });
}
