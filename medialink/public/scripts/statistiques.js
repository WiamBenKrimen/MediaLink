document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    for (const id of ['evolution', 'types', 'sites']) {
        const canvas = document.getElementById(id);
        if (!canvas) continue;
        const rows = JSON.parse(canvas.dataset.chart);
        new Chart(canvas, {type: 'bar', data: {labels: rows.map(row => row.mois || row.libelle), datasets: [{label: id === 'evolution' ? 'Emprunts' : 'Documents', data: rows.map(row => Number(row.nombre)), backgroundColor: '#f58220', borderColor: '#2b2f36', borderWidth: 1}]}, options: {responsive: true, plugins: {legend: {display: false}}, scales: {y: {beginAtZero: true, ticks: {precision: 0}}}}});
    }
});