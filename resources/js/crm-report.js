/** Grafik halaman Laporan. Data dikirim dari Blade lewat <script type="application/json" id="report-data">. */
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

// Tombol "Cetak / PDF": memakai atribut data-print agar tidak ada onclick inline (CSP).
document.addEventListener('click', (event) => {
    if (event.target instanceof Element && event.target.closest('[data-print]')) {
        window.print();
    }
});

const el = document.getElementById('report-data');

if (el) try {
    const d = JSON.parse(el.textContent || '{}');
    const rupiahJt = (v) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(v / 1000000)} jt`;
    const colors = ['#0ea5e9', '#6366f1', '#f59e0b', '#10b981', '#ef4444'];
    const stage = document.getElementById('repStageChart');
    const closed = document.getElementById('repClosedChart');
    const sales = document.getElementById('repSalesChart');

    if (stage) {
        new Chart(stage, {
            type: 'bar',
            data: { labels: d.stages, datasets: [{ label: 'Lead', data: d.total, backgroundColor: colors, borderRadius: 6 }] },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { afterLabel: (c) => `Nilai: ${rupiahJt(d.value[c.dataIndex] ?? 0)}` } },
                },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    }

    if (closed) {
        new Chart(closed, {
            type: 'doughnut',
            data: { labels: ['Won', 'Lost'], datasets: [{ data: [d.won, d.lost], backgroundColor: ['#10b981', '#ef4444'], borderWidth: 2 }] },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });
    }

    if (sales) {
        new Chart(sales, {
            type: 'bar',
            data: {
                labels: d.sales.map((s) => s.name),
                datasets: [
                    { label: 'Lead Masuk', data: d.sales.map((s) => s.total), backgroundColor: '#6366f1', borderRadius: 6 },
                    { label: 'Won (ditutup)', data: d.sales.map((s) => s.won), backgroundColor: '#10b981', borderRadius: 6 },
                ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { x: { ticks: { maxRotation: 0, autoSkip: true } }, y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    }

    // Tandai kotak grafik berhasil dimuat; tanpa tanda ini CSS menampilkan pesan bantuan (bukan kotak kosong).
    document.querySelectorAll('.chart-box').forEach((box) => box.setAttribute('data-ready', ''));
} catch (error) {
    console.error('Grafik laporan gagal dimuat:', error);
}
