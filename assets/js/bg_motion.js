/**
 * VoltGrid — Live Ambient Energy Background (60fps Canvas)
 * Subtle, modern, video-like atmospheric motion tailored for Light & Dark modes.
 */
(function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  function init() {
    if (document.getElementById('vg-ambient-canvas')) return;

    var canvas = document.createElement('canvas');
    canvas.id = 'vg-ambient-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = [
      'position:fixed',
      'inset:0',
      'width:100%',
      'height:100%',
      'z-index:0',
      'pointer-events:none',
      'display:block'
    ].join(';');
    document.body.insertBefore(canvas, document.body.firstChild);

    var ctx = canvas.getContext('2d');
    var w = 0, h = 0, dpr = 1;

    function resize() {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      w = window.innerWidth;
      h = window.innerHeight;
      canvas.width = Math.floor(w * dpr);
      canvas.height = Math.floor(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    resize();
    window.addEventListener('resize', resize);

    // Soft organic ambient light orbs (cinematic slow drift)
    var orbs = [
      { bx: 0.16, by: 0.22, r: 0.42, spx: 0.00018, spy: 0.00014, ph: 0.0 },
      { bx: 0.84, by: 0.18, r: 0.38, spx: 0.00015, spy: 0.00019, ph: 2.1 },
      { bx: 0.52, by: 0.82, r: 0.46, spx: 0.00013, spy: 0.00016, ph: 4.2 },
      { bx: 0.78, by: 0.72, r: 0.34, spx: 0.00021, spy: 0.00012, ph: 5.5 }
    ];

    // Refined floating particles (solar energy flow)
    var COUNT = 44;
    var particles = [];
    for (var i = 0; i < COUNT; i++) {
      particles.push({
        x: Math.random() * w,
        y: Math.random() * h,
        vx: (Math.random() - 0.5) * 0.26,
        vy: -0.10 - Math.random() * 0.22,
        size: 1.1 + Math.random() * 2.0,
        alpha: 0.20 + Math.random() * 0.42,
        pulse: Math.random() * Math.PI * 2
      });
    }

    function isDark() {
      return document.documentElement.getAttribute('data-theme') === 'dark';
    }

    var t0 = performance.now();

    function frame(now) {
      var t = now - t0;
      var dark = isDark();

      // Base surface gradient
      var base = ctx.createLinearGradient(0, 0, w, h);
      if (dark) {
        base.addColorStop(0, '#07111a');
        base.addColorStop(0.5, '#0b1824');
        base.addColorStop(1, '#081b18');
      } else {
        base.addColorStop(0, '#f4faf7');
        base.addColorStop(0.5, '#f2f7fb');
        base.addColorStop(1, '#f8faf6');
      }
      ctx.fillStyle = base;
      ctx.fillRect(0, 0, w, h);

      // Drifting atmospheric color fields
      var lightColors = [
        'rgba(16, 185, 129, 0.20)',
        'rgba(14, 165, 233, 0.17)',
        'rgba(245, 158, 11, 0.12)',
        'rgba(52, 211, 153, 0.16)'
      ];
      var darkColors = [
        'rgba(16, 185, 129, 0.22)',
        'rgba(14, 165, 233, 0.18)',
        'rgba(245, 158, 11, 0.09)',
        'rgba(6, 182, 212, 0.14)'
      ];
      var palette = dark ? darkColors : lightColors;
      var maxDim = Math.max(w, h);

      for (var o = 0; o < orbs.length; o++) {
        var orb = orbs[o];
        var ox = (orb.bx + Math.sin(t * orb.spx + orb.ph) * 0.13) * w;
        var oy = (orb.by + Math.cos(t * orb.spy + orb.ph) * 0.11) * h;
        var rad = orb.r * maxDim * (0.94 + Math.sin(t * 0.00025 + orb.ph) * 0.08);

        var grad = ctx.createRadialGradient(ox, oy, 0, ox, oy, rad);
        grad.addColorStop(0, palette[o]);
        grad.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(ox, oy, rad, 0, Math.PI * 2);
        ctx.fill();
      }

      // Subtle diagonal architectural shimmer wave
      var sweep = ((t * 0.000045) % 1.8) - 0.4;
      var sx = sweep * w;
      var beam = ctx.createLinearGradient(sx - 240, 0, sx + 240, h);
      beam.addColorStop(0, 'rgba(255,255,255,0)');
      beam.addColorStop(0.5, dark ? 'rgba(52, 211, 153, 0.045)' : 'rgba(255, 255, 255, 0.34)');
      beam.addColorStop(1, 'rgba(255,255,255,0)');
      ctx.fillStyle = beam;
      ctx.fillRect(0, 0, w, h);

      // Floating energy particles & delicate connection lines
      var lineRGB = dark ? '52, 211, 153' : '16, 185, 129';
      var dotRGB = dark ? '110, 231, 183' : '5, 150, 105';
      var maxDist = 125;

      for (var i = 0; i < particles.length; i++) {
        var p = particles[i];
        p.x += p.vx;
        p.y += p.vy;
        p.pulse += 0.015;

        if (p.y < -12) { p.y = h + 12; p.x = Math.random() * w; }
        if (p.x < -12) p.x = w + 12;
        if (p.x > w + 12) p.x = -12;

        var a = p.alpha * (0.65 + 0.35 * Math.sin(p.pulse));
        ctx.fillStyle = 'rgba(' + dotRGB + ',' + (dark ? a : a * 0.8) + ')';
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
        ctx.fill();

        for (var j = i + 1; j < particles.length; j++) {
          var q = particles[j];
          var dx = p.x - q.x;
          var dy = p.y - q.y;
          var d = Math.sqrt(dx * dx + dy * dy);
          if (d < maxDist) {
            var la = (1 - d / maxDist) * (dark ? 0.16 : 0.13);
            ctx.strokeStyle = 'rgba(' + lineRGB + ',' + la + ')';
            ctx.lineWidth = 0.8;
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(q.x, q.y);
            ctx.stroke();
          }
        }
      }

      requestAnimationFrame(frame);
    }

    requestAnimationFrame(frame);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();