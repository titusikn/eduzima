import Chart from 'chart.js/auto';

window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    window.dispatchEvent(new CustomEvent('portal-charts-ready'));
});
