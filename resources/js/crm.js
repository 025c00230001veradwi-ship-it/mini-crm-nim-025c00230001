import * as bootstrap from 'bootstrap';
import { Chart, registerables } from 'chart.js';
import './behaviors';
import './crm-layout';
import './crm-dashboard';
import './crm-report';

// Bootstrap (dropdown/collapse lewat atribut data-bs-*) dan Chart.js dibundel lokal oleh Vite,
// sehingga aplikasi tetap utuh saat demo offline dan CSP tidak perlu mengizinkan CDN.
Chart.register(...registerables);
window.bootstrap = bootstrap;
window.Chart = Chart;
