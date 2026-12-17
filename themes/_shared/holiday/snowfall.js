/*
 * Falling snow for the CMS holiday style (themes/{theme}/holiday/).
 *
 * Draws on one fixed, click-through canvas above the page, so it works on
 * every theme without touching its markup. Plain ES5 for old browsers; does
 * nothing without canvas support or when the visitor asks for reduced
 * motion. The flake count scales with the window and can be set with
 * data-flakes on the script tag.
 */
(function () {
    if (window.cmsHolidaySnow) { return; }
    window.cmsHolidaySnow = true;

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var probe = document.createElement('canvas');
    if (reduce || !probe.getContext) { return; }

    var script = document.currentScript;
    var wanted = script ? parseInt(script.getAttribute('data-flakes'), 10) : NaN;

    var raf = window.requestAnimationFrame || function (fn) { return window.setTimeout(fn, 33); };
    var canvas, ctx, flakes = [], w = 0, h = 0, last = 0, running = false;

    function flakeCount() {
        if (wanted > 0) { return Math.min(wanted, 400); }
        return Math.max(40, Math.min(160, Math.round(w * h / 12000)));
    }

    function makeFlake(top) {
        var r = 1 + Math.random() * 2.6;
        return {
            x: Math.random() * w,
            y: top ? -r - Math.random() * 40 : Math.random() * h,
            r: r,
            vy: 18 + r * 14 + Math.random() * 10,   // px per second
            drift: 8 + Math.random() * 18,
            phase: Math.random() * Math.PI * 2,
            spin: 0.6 + Math.random() * 1.2,
            a: 0.55 + Math.random() * 0.4
        };
    }

    function resize() {
        w = window.innerWidth || document.documentElement.clientWidth;
        h = window.innerHeight || document.documentElement.clientHeight;
        canvas.width = w;
        canvas.height = h;
        var n = flakeCount();
        while (flakes.length < n) { flakes.push(makeFlake(false)); }
        flakes.length = n;
    }

    function frame(now) {
        if (!running) { return; }
        now = now || new Date().getTime();
        var dt = last ? Math.min((now - last) / 1000, 0.1) : 0;
        last = now;
        ctx.clearRect(0, 0, w, h);
        ctx.fillStyle = '#ffffff';   // resizing the canvas resets it
        for (var i = 0; i < flakes.length; i++) {
            var f = flakes[i];
            f.phase += f.spin * dt;
            f.y += f.vy * dt;
            f.x += Math.sin(f.phase) * f.drift * dt;
            if (f.y - f.r > h) { flakes[i] = f = makeFlake(true); }
            if (f.x < -f.r) { f.x = w + f.r; } else if (f.x > w + f.r) { f.x = -f.r; }
            ctx.globalAlpha = f.a;
            ctx.beginPath();
            ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
            ctx.fill();
        }
        raf(frame);
    }

    function start() {
        if (running) { return; }
        running = true;
        last = 0;
        raf(frame);
    }

    function stop() {
        running = false;
    }

    function init() {
        canvas = document.createElement('canvas');
        canvas.id = 'cms-holiday-snow';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.cssText = 'position:fixed;left:0;top:0;width:100%;height:100%;'
            + 'pointer-events:none;z-index:2147482000;';
        document.body.appendChild(canvas);
        ctx = canvas.getContext('2d');
        resize();
        window.addEventListener('resize', resize);
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) { stop(); } else { start(); }
        });
        start();
    }

    if (document.body) { init(); }
    else { window.addEventListener('DOMContentLoaded', init); }
})();
