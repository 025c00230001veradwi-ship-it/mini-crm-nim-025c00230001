/** Grafik dashboard. Data dikirim dari Blade lewat <script type="application/json" id="dashboard-data">. */
import { Chart, registerables } from 'chart.js';

// PERBAIKAN: Chart diimpor langsung di sini. Sebelumnya skrip ini bergantung pada variabel global yang baru
// di-set di crm.js SETELAH impor modul ini dieksekusi (aturan ES module), sehingga grafik tidak pernah tampil.
Chart.register(...registerables);

const dataEl = document.getElementById('dashboard-data');

if (dataEl) try {
    const { trend, sources, pipeline, closed, channels } = JSON.parse(dataEl.textContent || '{}');
    const wide = window.innerWidth >= 576; // judul sumbu disembunyikan di layar sempit
    // Saat data masih nol, Chart.js memilih skala amat kecil (mis. "Rp 0.000001 jt"). Beri batas atas wajar.
    const maxWon = Math.max(0, ...(trend?.won ?? []));
    const maxLead = Math.max(0, ...(trend?.leads ?? []));
    const rupiahJt = (v) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(v / 1000000)} jt`;

    Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';

    const trendCanvas = document.getElementById('trendChart');
    if (trendCanvas && trend) {
        new Chart(trendCanvas, {
            data: {
                labels: trend.labels,
                datasets: [
                    { type: 'bar', label: 'Nilai Deal Won', data: trend.won, yAxisID: 'yValue', backgroundColor: 'rgba(16,185,129,.75)', borderRadius: 6, order: 2 },
                    { type: 'line', label: 'Lead Baru', data: trend.leads, yAxisID: 'yLead', borderColor: '#4f46e5', backgroundColor: '#4f46e5', tension: 0.3, pointRadius: 4, order: 1 },
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    // Sesuai modul: legenda di atas, urutan "Nilai Deal Won" lalu "Lead Baru" (urut dataset, bukan urut gambar).
                    legend: { position: 'top', labels: { sort: (a, b) => a.datasetIndex - b.datasetIndex } },
                    tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${c.dataset.yAxisID === 'yValue' ? rupiahJt(c.parsed.y) : c.parsed.y}` } },
                },
                scales: {
                    x: { ticks: { maxRotation: 0, autoSkip: true } },
                    yLead: { position: 'left', beginAtZero: true, suggestedMax: maxLead === 0 ? 5 : undefined, ticks: { precision: 0, maxTicksLimit: 6 }, title: { display: wide, text: 'Lead' } },
                    yValue: { position: 'right', beginAtZero: true, suggestedMax: maxWon === 0 ? 1000000 : undefined, grid: { drawOnChartArea: false }, ticks: { callback: rupiahJt, maxTicksLimit: 6 }, title: { display: wide, text: 'Nilai Deal Won' } },
                },
            },
        });
    }

    const sourceCanvas = document.getElementById('sourceChart');
    if (sourceCanvas && Array.isArray(sources)) {
        new Chart(sourceCanvas, {
            type: 'doughnut',
            data: {
                labels: sources.map((s) => s.label),
                datasets: [{ data: sources.map((s) => s.total), backgroundColor: ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#94a3b8'], borderWidth: 2 }],
            },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });
    }

    // Sales Pipeline: jumlah lead per tahap (bar horizontal), tooltip menampilkan nilai rupiah.
    const pipelineCanvas = document.getElementById('pipelineChart');
    if (pipelineCanvas && pipeline) {
        new Chart(pipelineCanvas, {
            type: 'bar',
            data: {
                labels: pipeline.labels,
                datasets: [{ label: 'Jumlah Lead', data: pipeline.counts, backgroundColor: ['#0ea5e9', '#6366f1', '#f59e0b', '#10b981', '#ef4444'], borderRadius: 6 }],
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { afterLabel: (c) => `Nilai: ${rupiahJt(pipeline.values[c.dataIndex] ?? 0)}` } },
                },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    }

    // Won vs Lost.
    const closedCanvas = document.getElementById('closedChart');
    if (closedCanvas && closed) {
        new Chart(closedCanvas, {
            type: 'doughnut',
            data: { labels: ['Won', 'Lost'], datasets: [{ data: [closed.won, closed.lost], backgroundColor: ['#10b981', '#ef4444'], borderWidth: 2 }] },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });
    }

    // Aktivitas follow-up per kanal (Phone / WhatsApp / Email / Meeting).
    const channelCanvas = document.getElementById('channelChart');
    if (channelCanvas && channels) {
        new Chart(channelCanvas, {
            type: 'bar',
            data: { labels: channels.labels, datasets: [{ label: 'Aktivitas', data: channels.counts, backgroundColor: ['#0ea5e9', '#10b981', '#6366f1', '#f59e0b'], borderRadius: 6 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });
    }

    // Tandai kotak grafik berhasil dimuat; tanpa tanda ini CSS menampilkan pesan bantuan (bukan kotak kosong).
    document.querySelectorAll('.chart-box').forEach((box) => box.setAttribute('data-ready', ''));
} catch (error) {
    console.error('Grafik dashboard gagal dimuat:', error);
}
