import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Chart = Chart;

if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
