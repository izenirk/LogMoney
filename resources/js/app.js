import { dashboardPage } from './dashboard';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Chart = Chart;
window.dashboardPage = dashboardPage;

if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
