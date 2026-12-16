// Built-in instrumental tunes, synthesised in the browser.
// Behaves like an <audio> element: paused, play(), pause() and play/pause events.
function createMelody(style) {
  const songs = {
    // Calm Arabic-flavoured tune (D Hijaz) with a soft frame drum
    nikah: {
      beat: 0.36, wave: 'triangle', drum: [1, 0, 0, 0.4, 0.7, 0, 0.4, 0],
      bass: [146.83, 146.83, 196.00, 146.83],
      notes: [
        293.66, 0, 311.13, 369.99, 392.00, 369.99, 311.13, 293.66,
        369.99, 392.00, 440.00, 0, 466.16, 440.00, 392.00, 369.99,
        392.00, 0, 466.16, 440.00, 392.00, 369.99, 392.00, 440.00,
        369.99, 311.13, 369.99, 311.13, 293.66, 0, 0, 0,
      ],
    },
    // Lively hand-drum celebration
    celebration: {
      beat: 0.24, wave: 'triangle', drum: [1, 0, 0.5, 0.8, 1, 0.5, 0.8, 0.5],
      bass: [146.83, 196.00, 220.00, 146.83],
      notes: [
        587.33, 440.00, 587.33, 659.25, 739.99, 0, 659.25, 587.33,
        493.88, 587.33, 783.99, 0, 739.99, 659.25, 587.33, 0,
        659.25, 554.37, 659.25, 739.99, 880.00, 0, 739.99, 659.25,
        587.33, 739.99, 659.25, 554.37, 587.33, 0, 0, 0,
      ],
    },
    // Gentle arpeggio
    romantic: {
      beat: 0.42, wave: 'sine', drum: null,
      bass: [146.83, 123.47, 98.00, 110.00],
      notes: [
        293.66, 369.99, 440.00, 587.33, 440.00, 369.99, 440.00, 369.99,
        246.94, 293.66, 369.99, 493.88, 369.99, 293.66, 369.99, 293.66,
        246.94, 293.66, 392.00, 493.88, 392.00, 293.66, 392.00, 293.66,
        277.18, 329.63, 440.00, 554.37, 440.00, 329.63, 440.00, 329.63,
      ],
    },
  };
  const song = songs[style] || songs.nikah;
  const api = new EventTarget();
  let ctx, bus, noise, timer, nextAt = 0, step = 0, paused = true;

  function tone(freq, at, length, volume, type) {
    const osc = ctx.createOscillator(), gain = ctx.createGain();
    osc.type = type;
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(0.0001, at);
    gain.gain.exponentialRampToValueAtTime(volume, at + (length > 2 ? 0.8 : 0.015));
    gain.gain.exponentialRampToValueAtTime(0.0001, at + length);
    osc.connect(gain).connect(bus);
    osc.start(at);
    osc.stop(at + length + 0.05);
  }

  function hit(at, power) {
    const src = ctx.createBufferSource(), filter = ctx.createBiquadFilter(), gain = ctx.createGain();
    src.buffer = noise;
    filter.type = 'bandpass';
    filter.frequency.value = power > 0.9 ? 180 : 1400;
    gain.gain.setValueAtTime(power * 0.16, at);
    gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.14);
    src.connect(filter).connect(gain).connect(bus);
    src.start(at);
  }

  function schedule() {
    while (nextAt < ctx.currentTime + 1.5) {
      const i = step % song.notes.length;
      const bar = Math.floor(i / 8);
      if (i % 8 === 0) {
        tone(song.bass[bar], nextAt, song.beat * 8.5, 0.09, 'sine');
        tone(song.bass[bar] * 1.5, nextAt, song.beat * 8.5, 0.03, 'sine');
      }
      const note = song.notes[i];
      if (note) {
        tone(note, nextAt, 1.4, 0.11, song.wave);
        tone(note * 2, nextAt, 0.6, 0.02, 'sine');
      }
      if (song.drum && song.drum[i % 8]) hit(nextAt, song.drum[i % 8]);
      nextAt += song.beat;
      step++;
    }
  }

  function setup() {
    ctx = new (window.AudioContext || window.webkitAudioContext)();
    bus = ctx.createGain();
    bus.gain.value = 0.7;
    noise = ctx.createBuffer(1, ctx.sampleRate * 0.2, ctx.sampleRate);
    const data = noise.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = Math.random() * 2 - 1;
    const echo = ctx.createDelay(), feedback = ctx.createGain();
    echo.delayTime.value = song.beat * 1.5;
    feedback.gain.value = 0.25;
    bus.connect(ctx.destination);
    bus.connect(echo).connect(feedback).connect(echo);
    feedback.connect(ctx.destination);
  }

  Object.defineProperty(api, 'paused', { get: () => paused });
  api.play = async () => {
    if (!ctx) setup();
    await ctx.resume();
    if (!paused) return;
    paused = false;
    nextAt = Math.max(nextAt, ctx.currentTime + 0.1);
    schedule();
    timer = setInterval(schedule, 400);
    api.dispatchEvent(new Event('play'));
  };
  api.pause = () => {
    if (paused) return;
    paused = true;
    clearInterval(timer);
    ctx.suspend();
    api.dispatchEvent(new Event('pause'));
  };
  return api;
}
