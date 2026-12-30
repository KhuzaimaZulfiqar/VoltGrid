/**
 * VoltGrid — Studio-Grade Fluid Energy Mesh & Aurora Ribbon Background
 * Smooth 60fps organic silk waves + precision architectural grid,
 * calibrated for both Light Mode and Dark Mode.
 */
(function () {
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function init() {
    if (document.getElementById('vg-ambient-canvas')) return;

    var canvas = document.createElement('canvas');
    canvas.id = 'vg-ambient-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;z-index:0;pointer-events:none;display:block;';
    document.body.insertBefore(canvas, document.body.firstChild);

    var ctx = canvas.getContext('2d', { alpha: false });
    var w = 0, h = 0, dpr = 1;
    var mx = 0.5, my = 0.5, tx = 0.5, ty = 0.5;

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
    window.addEventListener('mousemove', function (e) {
      tx = e.clientX / Math.max(w, 1);
      ty = e.clientY / Math.max(h, 1);
    }, { passive: true });

    function isDark() {
      return document.documentElement.getAttribute('data-theme') === 'dark';
    }

    // Smooth silk-ribbon wave definitions
    var ribbons = [
      { yBase: 0.28, amp1: 58, amp2: 32, freq1: 0.0019, freq2: 0.0037, speed1: 0.00055, speed2: -0.00038, thickness: 260, phase: 0.0 },
      { yBase: 0.52, amp1: 72, amp2: 38, freq1: 0.0015, freq2: 0.0029, speed1: -0.00046, speed2: 0.00032, thickness: 320, phase: 2.2 },
      { yBase: 0.76, amp1: 54, amp2: 28, freq1: 0.0021, freq2: 0.0041, speed1: 0.00041, speed2: 0.00027, thickness: 240, phase: 4.5 }
    ];

    var start = performance.now();

    function drawFrame(now) {
      var t = reduced ? 0 : (now - start);
      var dark = isDark();

      // Smooth pointer parallax easing
      mx += (tx - mx) * 0.035;
      my += (ty - my) * 0.035;
      var px = (mx - 0.5) * 32;
      var py = (my - 0.5) * 24;

      // 1. Rich Studio Base Gradient
      var bg = ctx.createLinearGradient(0, 0, w, h);
      if (dark) {
        bg.addColorStop(0, '#040914');
        bg.addColorStop(0.5, '#071220');
        bg.addColorStop(1, '#041417');
      } else {
        bg.addColorStop(0, '#f8fafc');
        bg.addColorStop(0.5, '#f2f7f9');
        bg.addColorStop(1, '#f4faf7');
      }
      ctx.fillStyle = bg;
      ctx.fillRect(0, 0, w, h);

      // 2. Large Soft Atmospheric Mesh Glows (Stripe / Apple style)
      var blobs = dark ? [
        { x: 0.18, y: 0.20, r: 0.52, c0: 'rgba(16, 185, 129, 0.24)', c1: 'rgba(16, 185, 129, 0)', sx: 0.00022, sy: 0.00017, ph: 0.4 },
        { x: 0.82, y: 0.24, r: 0.50, c0: 'rgba(14, 165, 233, 0.22)', c1: 'rgba(14, 165, 233, 0)', sx: -0.00018, sy: 0.00021, ph: 1.9 },
        { x: 0.52, y: 0.84, r: 0.56, c0: 'rgba(6, 182, 212, 0.18)', c1: 'rgba(6, 182, 212, 0)', sx: 0.00016, sy: -0.00019, ph: 3.7 },
        { x: 0.76, y: 0.74, r: 0.40, c0: 'rgba(245, 158, 11, 0.10)', c1: 'rgba(245, 158, 11, 0)', sx: -0.00024, sy: -0.00014, ph: 5.1 }
      ] : [
        { x: 0.16, y: 0.18, r: 0.52, c0: 'rgba(16, 185, 129, 0.22)', c1: 'rgba(16, 185, 129, 0)', sx: 0.00022, sy: 0.00017, ph: 0.4 },
        { x: 0.84, y: 0.22, r: 0.48, c0: 'rgba(56, 189, 248, 0.22)', c1: 'rgba(56, 189, 248, 0)', sx: -0.00018, sy: 0.00021, ph: 1.9 },
        { x: 0.50, y: 0.85, r: 0.55, c0: 'rgba(52, 211, 153, 0.18)', c1: 'rgba(52, 211, 153, 0)', sx: 0.00016, sy: -0.00019, ph: 3.7 },
        { x: 0.78, y: 0.70, r: 0.42, c0: 'rgba(251, 191, 36, 0.14)', c1: 'rgba(251, 191, 36, 0)', sx: -0.00024, sy: -0.00014, ph: 5.1 }
      ];

      var maxDim = Math.max(w, h);
      for (var b = 0; b < blobs.length; b++) {
        var bl = blobs[b];
        var bx = (bl.x + Math.sin(t * bl.sx + bl.ph) * 0.11) * w + px * (0.4 + b * 0.15);
        var by = (bl.y + Math.cos(t * bl.sy + bl.ph) * 0.09) * h + py * (0.4 + b * 0.15);
        var br = bl.r * maxDim;
        var g = ctx.createRadialGradient(bx, by, 0, bx, by, br);
        g.addColorStop(0, bl.c0);
        g.addColorStop(1, bl.c1);
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.arc(bx, by, br, 0, Math.PI * 2);
        ctx.fill();
      }

      // 3. Flowing Silk Energy Ribbons (Smooth Video-Like Motion)
      var ribbonStyles = dark ? [
        { fill0: 'rgba(16, 185, 129, 0.16)', fill1: 'rgba(16, 185, 129, 0)', stroke: 'rgba(52, 211, 153, 0.28)' },
        { fill0: 'rgba(14, 165, 233, 0.15)', fill1: 'rgba(14, 165, 233, 0)', stroke: 'rgba(56, 189, 248, 0.24)' },
        { fill0: 'rgba(20, 184, 166, 0.12)', fill1: 'rgba(20, 184, 166, 0)', stroke: 'rgba(45, 212, 191, 0.20)' }
      ] : [
        { fill0: 'rgba(16, 185, 129, 0.14)', fill1: 'rgba(16, 185, 129, 0)', stroke: 'rgba(16, 185, 129, 0.24)' },
        { fill0: 'rgba(14, 165, 233, 0.13)', fill1: 'rgba(14, 165, 233, 0)', stroke: 'rgba(14, 165, 233, 0.20)' },
        { fill0: 'rgba(245, 158, 11, 0.09)', fill1: 'rgba(245, 158, 11, 0)', stroke: 'rgba(16, 185, 129, 0.16)' }
      ];

      var step = Math.max(18, Math.floor(w / 64));
      for (var r = 0; r < ribbons.length; r++) {
        var rb = ribbons[r];
        var st = ribbonStyles[r];
        var baseY = rb.yBase * h + py * (0.5 + r * 0.2);

        ctx.beginPath();
        for (var x = -step; x <= w + step; x += step) {
          var y = baseY
            + Math.sin(x * rb.freq1 + t * rb.speed1 + rb.phase) * rb.amp1
            + Math.cos(x * rb.freq2 + t * rb.speed2 + rb.phase * 1.4) * rb.amp2;
          if (x === -step) ctx.moveTo(x, y);
          else ctx.lineTo(x, y);
        }

        // Crisp luminous crest hairline
        ctx.strokeStyle = st.stroke;
        ctx.lineWidth = 1.4;
        ctx.stroke();

        // Soft silk ribbon body fading downward
        ctx.lineTo(w + step, baseY + rb.thickness);
        ctx.lineTo(-step, baseY + rb.thickness);
        ctx.closePath();

        var rg = ctx.createLinearGradient(0, baseY - rb.amp1, 0, baseY + rb.thickness);
        rg.addColorStop(0, st.fill0);
        rg.addColorStop(1, st.fill1);
        ctx.fillStyle = rg;
        ctx.fill();
      }

      // 4. Ultra-Fine Precision Architectural Grid (Linear / Vercel aesthetic)
      var gridSize = 48;
      var gxOff = ((t * 0.008) % gridSize) + px * 0.15;
      var gyOff = ((t * 0.005) % gridSize) + py * 0.15;
      ctx.strokeStyle = dark ? 'rgba(148, 163, 184, 0.045)' : 'rgba(15, 23, 42, 0.038)';
      ctx.lineWidth = 1;
      ctx.beginPath();
      for (var gx = -gridSize + (gxOff % gridSize); gx < w + gridSize; gx += gridSize) {
        ctx.moveTo(gx, 0);
        ctx.lineTo(gx, h);
      }
      for (var gy = -gridSize + (gyOff % gridSize); gy < h + gridSize; gy += gridSize) {
        ctx.moveTo(0, gy);
        ctx.lineTo(w, gy);
      }
      ctx.stroke();

      if (!reduced) {
        requestAnimationFrame(drawFrame);
      }
    }

    requestAnimationFrame(drawFrame);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();