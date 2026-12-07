document.addEventListener('DOMContentLoaded', () => {
  const styles = getComputedStyle(document.documentElement);
  const colorPrimary = styles.getPropertyValue('--brand-primary').trim() || '#0d6efd';
  const colorAccent = styles.getPropertyValue('--brand-accent').trim() || '#ff6f1e';
  const lockChartOptions = {
    responsive: true,
    animation: false,
    maintainAspectRatio: false,
    hover: { animationDuration: 0 },
    transitions: {
      active: { animation: { duration: 0 } },
      resize: { animation: { duration: 0 } }
    },
    plugins: {
      tooltip: { enabled: true }
    }
  };
  
  
  
  
  
  const trendSelect = document.getElementById('metricTrendType');
  if (trendSelect) {
    const lineCanvas = document.getElementById('metricTrendLine');
    const chartsBox = document.getElementById('metricTrendCharts');
    const emptyBox = document.getElementById('metricTrendEmpty');
    let lineChart = null;
    const loadTrend = (type) => {
      const trendUrl = 'index.php?route=api/metric_series&type=' + encodeURIComponent(type);
      fetch(trendUrl).then(r => r.json()).then((trendRes) => {
          const yearLabelsRaw = trendRes.labels || [];
          const yearData = trendRes.data || [];
          const hasYearData = yearLabelsRaw.length > 0;
          const hasData = hasYearData;
          if (chartsBox) chartsBox.style.display = hasData ? '' : 'none';
          if (emptyBox) emptyBox.style.display = hasData ? 'none' : '';
          if (lineChart) { lineChart.destroy(); lineChart = null; }
          if (!hasData) return;
          const label = trendSelect.options[trendSelect.selectedIndex].text;
          
          if (hasYearData) {
            const yearLabels = yearLabelsRaw.map(String);
            lineChart = new Chart(lineCanvas, {
              type: 'line',
              data: { labels: yearLabels, datasets: [{ label, data: yearData, borderColor: colorAccent, backgroundColor: colorAccent, tension: 0.25, fill: false }] },
              options: lockChartOptions
            });
          }
        });
    };
    loadTrend(trendSelect.value);
    trendSelect.addEventListener('change', () => loadTrend(trendSelect.value));
  }

  
  
  
  
  
  const barCanvas = document.getElementById('metricTrendBar');
  if (barCanvas) {
    const bidangUrl = 'index.php?route=api/datasets_by_bidang';
    fetch(bidangUrl).then(r => r.json()).then((bidangRes) => {
      const bidangLabels = bidangRes.labels || [];
      const bidangData = bidangRes.data || [];
      if (!bidangLabels.length) return;
      const bidangColors = bidangLabels.map((_, i) => {
        const palette = [colorPrimary, colorAccent, '#198754'];
        return palette[i % palette.length];
      });
      new Chart(barCanvas, {
        type: 'bar',
        data: {
          labels: bidangLabels,
          datasets: [{
            label: 'Jumlah Dataset',
            data: bidangData,
            backgroundColor: bidangColors,
            maxBarThickness: 60,
            barPercentage: 0.7,
            categoryPercentage: 0.85
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: { duration: 800, easing: 'easeOutQuart' },
          scales: {
            x: { ticks: { autoSkip: false, maxRotation: 0, minRotation: 0 } },
            y: { beginAtZero: true, ticks: { precision: 0 } }
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: function(ctx) { return ctx.parsed.y + ' dataset'; }
              }
            }
          }
        }
      });
    });
  }
  const contactMapEl = document.getElementById('contact-map');
  if (contactMapEl) {
    const map2 = L.map('contact-map').setView([-7.3299952, 112.7270208], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap'
    }).addTo(map2);
    L.marker([-7.3299952, 112.7270208]).addTo(map2).bindPopup('<strong>BRIDA Jawa Timur</strong><br>Jl. Gayung Kebonsari No.56<br>Gayungan, Surabaya 60235');
  }
});


(function () {
  let openMenu = null;
  let openToggle = null;

  function closeOpenMenu() {
    if (openMenu) {
      openMenu.classList.remove('si-dropdown-menu-open');
    }
    if (openToggle) {
      openToggle.setAttribute('aria-expanded', 'false');
    }
    openMenu = null;
    openToggle = null;
  }

  function positionMenu(toggle, menu) {
    const margin = 8;
    const rect = toggle.getBoundingClientRect();

    menu.style.minWidth = Math.max(rect.width, 180) + 'px';
    menu.classList.add('si-dropdown-menu-open');

    const menuRect = menu.getBoundingClientRect();

    let top = rect.bottom + 4;
    if (top + menuRect.height > window.innerHeight - margin) {
      top = rect.top - menuRect.height - 4;
      if (top < margin) top = margin;
    }

    let left = rect.left;
    if (left + menuRect.width > window.innerWidth - margin) {
      left = window.innerWidth - menuRect.width - margin;
    }
    if (left < margin) left = margin;

    menu.style.top = top + 'px';
    menu.style.left = left + 'px';
  }

  window.siToggleDropdown = function (toggle) {
    const menu = toggle._siMenu || (toggle._siMenu = toggle.parentElement.querySelector('.si-dropdown-menu'));
    if (!menu) return;

    if (openMenu === menu) {
      closeOpenMenu();
      return;
    }

    closeOpenMenu();

    if (menu.parentElement !== document.body) {
      document.body.appendChild(menu);
    }

    positionMenu(toggle, menu);
    toggle.setAttribute('aria-expanded', 'true');
    openMenu = menu;
    openToggle = toggle;
  };

  document.addEventListener('click', function (e) {
    if (!openMenu) return;
    if (openMenu.contains(e.target) || openToggle.contains(e.target)) return;
    closeOpenMenu();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeOpenMenu();
  });

  window.addEventListener('scroll', closeOpenMenu, true);
  window.addEventListener('resize', closeOpenMenu);
})();
