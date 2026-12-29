/**
 * Rev. 110: Web Audio soundscape for the CINEHAUS bus & shuttle simulation.
 *
 * Engine idle hum (48 / 96 / 143 Hz), door hiss (band-pass noise 1.4 kHz)
 * and 720 Hz UI clicks. Optional: silently no-ops when Web Audio is missing
 * or the context is still locked — never blocks the map.
 *
 * Exposes window.CinehausIMapAudio = { ensure, supported, setMuted, setVolume,
 *   isMuted, getVolume, engineStart, engineStop, hiss, click }.
 */
(function () {
    'use strict';

    var ctx = null;
    var master = null;
    var hum = [];
    var muted = false;
    var volume = 0.6;

    function supported() {
        return !!(window.AudioContext || window.webkitAudioContext);
    }

    function ensure() {
        if (ctx || !supported()) { return ctx; }
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            ctx = new AC();
            master = ctx.createGain();
            master.gain.value = muted ? 0 : volume * 0.5;
            master.connect(ctx.destination);
        } catch (e) {
            ctx = null;
            master = null;
        }
        return ctx;
    }

    function resume() {
        if (ctx && ctx.state === 'suspended' && ctx.resume) {
            try { ctx.resume(); } catch (e) { /* ignore */ }
        }
    }

    function apply() {
        if (!master || !ctx) { return; }
        try {
            master.gain.setTargetAtTime(muted ? 0 : volume * 0.5, ctx.currentTime, 0.05);
        } catch (e) { /* ignore */ }
    }

    function setMuted(on) {
        muted = !!on;
        if (!muted) { ensure(); resume(); }
        apply();
        return muted;
    }

    function setVolume(v) {
        volume = Math.max(0, Math.min(1, Number(v) || 0));
        apply();
        return volume;
    }

    /** Start the three-oscillator engine idle hum. */
    function engineStart() {
        if (!ensure()) { return; }
        resume();
        engineStop();
        [48, 96, 143].forEach(function (f, i) {
            try {
                var o = ctx.createOscillator();
                var g = ctx.createGain();
                o.type = i === 2 ? 'triangle' : 'sine';
                o.frequency.value = f;
                g.gain.value = i === 0 ? 0.05 : (i === 1 ? 0.03 : 0.012);
                o.connect(g);
                g.connect(master);
                o.start();
                hum.push(o);
            } catch (e) { /* ignore */ }
        });
    }

    function engineStop() {
        hum.forEach(function (o) {
            try { o.stop(); o.disconnect(); } catch (e) { /* ignore */ }
        });
        hum = [];
    }

    function noiseBuffer() {
        var len = Math.floor(ctx.sampleRate * 0.6);
        var buf = ctx.createBuffer(1, len, ctx.sampleRate);
        var data = buf.getChannelData(0);
        for (var i = 0; i < len; i++) {
            data[i] = (Math.random() * 2 - 1) * (1 - i / len);
        }
        return buf;
    }

    /** Pneumatic door hiss — band-passed noise decaying over 0.6 s. */
    function hiss() {
        if (!ensure() || muted) { return; }
        resume();
        try {
            var src = ctx.createBufferSource();
            src.buffer = noiseBuffer();
            var bp = ctx.createBiquadFilter();
            bp.type = 'bandpass';
            bp.frequency.value = 1400;
            bp.Q.value = 1.1;
            var g = ctx.createGain();
            g.gain.value = 0.35;
            src.connect(bp);
            bp.connect(g);
            g.connect(master);
            src.start();
        } catch (e) { /* ignore */ }
    }

    /** Short 720 Hz UI click (boarding step / button feedback). */
    function click() {
        if (!ensure() || muted) { return; }
        resume();
        try {
            var o = ctx.createOscillator();
            var g = ctx.createGain();
            o.type = 'square';
            o.frequency.value = 720;
            g.gain.value = 0.06;
            g.gain.setTargetAtTime(0, ctx.currentTime + 0.01, 0.02);
            o.connect(g);
            g.connect(master);
            o.start();
            o.stop(ctx.currentTime + 0.06);
        } catch (e) { /* ignore */ }
    }

    window.CinehausIMapAudio = {
        ensure: ensure,
        supported: supported,
        setMuted: setMuted,
        setVolume: setVolume,
        isMuted: function () { return muted; },
        getVolume: function () { return volume; },
        engineStart: engineStart,
        engineStop: engineStop,
        hiss: hiss,
        click: click
    };
})();
