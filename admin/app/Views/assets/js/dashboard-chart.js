var chartCanvas = document.getElementById('mainChart');
var organStats = window.lifeBridgeOrganStats || { labels: [], values: [] };

if (chartCanvas) {
  new Chart(chartCanvas, {
    type: 'bar',
    data: {
      labels: organStats.labels,
      datasets: [{
        label: "Suivi des dons d'organes vivants",
        data: organStats.values,
        backgroundColor: [
          '#198754', '#6c757d', '#ffc107', '#0d6efd', '#adb5bd', '#343a40'
        ],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });
}
