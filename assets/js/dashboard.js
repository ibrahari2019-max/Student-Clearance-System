/**
 * NILEST Student's Clearance & Result Processing System
 * Dashboard Visualizations & Native Canvas Charts (No External Chart Libraries)
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Counter Animations for Metric Values
  document.querySelectorAll('.metric-value[data-count]').forEach(el => {
    const target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (target === 0) return;
    let current = 0;
    const duration = 800; // ms
    const stepTime = Math.max(15, Math.floor(duration / target));
    const timer = setInterval(() => {
      current += Math.ceil(target / (duration / stepTime));
      if (current >= target) {
        el.textContent = target.toLocaleString();
        clearInterval(timer);
      } else {
        el.textContent = current.toLocaleString();
      }
    }, stepTime);
  });

  // 2. Render Native Canvas Clearance Donut Chart
  const donutCanvas = document.getElementById('clearanceDonutChart');
  if (donutCanvas && donutCanvas.getContext) {
    const ctx = donutCanvas.getContext('2d');
    const approved = parseInt(donutCanvas.getAttribute('data-approved') || 0, 10);
    const pending = parseInt(donutCanvas.getAttribute('data-pending') || 0, 10);
    const rejected = parseInt(donutCanvas.getAttribute('data-rejected') || 0, 10);
    const total = approved + pending + rejected || 1;

    const data = [
      { value: approved, color: '#10B981' }, // Green
      { value: pending, color: '#F59E0B' },  // Orange
      { value: rejected, color: '#EF4444' }  // Red
    ];

    const centerX = donutCanvas.width / 2;
    const centerY = donutCanvas.height / 2;
    const radius = Math.min(centerX, centerY) - 15;
    const innerRadius = radius * 0.62;

    let startAngle = -0.5 * Math.PI;

    data.forEach(slice => {
      const sliceAngle = (slice.value / total) * 2 * Math.PI;
      ctx.beginPath();
      ctx.arc(centerX, centerY, radius, startAngle, startAngle + sliceAngle);
      ctx.arc(centerX, centerY, innerRadius, startAngle + sliceAngle, startAngle, true);
      ctx.closePath();
      ctx.fillStyle = slice.color;
      ctx.fill();
      startAngle += sliceAngle;
    });

    // Inner center circle text
    ctx.fillStyle = '#0A2540';
    ctx.font = 'bold 16px -apple-system, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(`${approved + pending + rejected}`, centerX, centerY - 6);
    ctx.font = '10px -apple-system, sans-serif';
    ctx.fillStyle = '#64748B';
    ctx.fillText('REQUESTS', centerX, centerY + 12);
  }

  // 3. Render Native Canvas Monthly Clearance Bar Chart
  const monthlyCanvas = document.getElementById('monthlyClearanceChart');
  if (monthlyCanvas && monthlyCanvas.getContext) {
    const ctx = monthlyCanvas.getContext('2d');
    const rawData = monthlyCanvas.getAttribute('data-series') || '';
    // Format: "Jan:12,Feb:18,Mar:25..."
    const series = rawData ? rawData.split(',').map(s => {
      const parts = s.split(':');
      return { label: parts[0], val: parseInt(parts[1], 10) || 0 };
    }) : [
      { label: 'Jan', val: 5 }, { label: 'Feb', val: 12 }, { label: 'Mar', val: 18 },
      { label: 'Apr', val: 14 }, { label: 'May', val: 24 }, { label: 'Jun', val: 32 }
    ];

    const maxVal = Math.max(...series.map(s => s.val), 10);
    const paddingLeft = 35;
    const paddingBottom = 30;
    const paddingTop = 20;
    const paddingRight = 15;
    const chartW = monthlyCanvas.width - paddingLeft - paddingRight;
    const chartH = monthlyCanvas.height - paddingTop - paddingBottom;
    const colW = chartW / series.length;
    const barW = Math.min(28, colW * 0.55);

    // Draw baseline
    ctx.strokeStyle = '#E2E8F0';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(paddingLeft, monthlyCanvas.height - paddingBottom);
    ctx.lineTo(monthlyCanvas.width - paddingRight, monthlyCanvas.height - paddingBottom);
    ctx.stroke();

    series.forEach((item, idx) => {
      const x = paddingLeft + (idx * colW) + (colW - barW) / 2;
      const barH = (item.val / maxVal) * chartH;
      const y = monthlyCanvas.height - paddingBottom - barH;

      // Draw Bar with gradient
      const grad = ctx.createLinearGradient(0, y, 0, monthlyCanvas.height - paddingBottom);
      grad.addColorStop(0, '#2563EB');
      grad.addColorStop(1, '#0A2540');
      ctx.fillStyle = grad;
      ctx.beginPath();
      ctx.roundRect ? ctx.roundRect(x, y, barW, barH, [4, 4, 0, 0]) : ctx.rect(x, y, barW, barH);
      ctx.fill();

      // Bar Value
      ctx.fillStyle = '#0F172A';
      ctx.font = 'bold 10px sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(item.val.toString(), x + (barW / 2), y - 5);

      // Label
      ctx.fillStyle = '#64748B';
      ctx.font = '11px sans-serif';
      ctx.fillText(item.label, x + (barW / 2), monthlyCanvas.height - 10);
    });
  }
});
