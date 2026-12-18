const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

// Client side interface translations
const translations = {
  en: {language:'Language',gateTitle:'The Wedding Invitation',weddingOf:'The wedding of',tapOpen:'✦  Tap anywhere to open  ✦',bismillahMeaning:'In the name of Allah, the Most Gracious, the Most Merciful',invitation:'Wedding Invitation',scroll:'Scroll down',verse:'“And We created you in pairs.”',verseRef:'Surah An-Naba 78:8',sonOf:'Son of',groom:'The Groom',daughterOf:'Daughter of',bride:'The Bride',howBegan:'How it began',loveStory:'Our Love Story',markCalendar:'Mark your calendar',saveDate:'Save the Date',addCalendar:'Add to my calendar',days:'Days',hours:'Hours',mins:'Mins',secs:'Secs',orderDay:'The order of the day',schedule:'Event Timeline',moments:'Captured moments',pictures:'Our Pictures',findWay:'Find your way',venue:'The Venue',directions:'Get directions',openMaps:'Open Google Maps',blessCouple:'Bless the couple',wishingBox:'Wishing Box',yourName:'Your name',yourWish:'Your wish',sendWishes:'Send Wishes',viewWishes:'View all wishes',thankYou:'Thank You',celebrate:"We can't wait to celebrate with you.",blessings:'Blessings from your loved ones',allWishes:'All Wishes',closeWishes:'Close wishes',noWishes:'No wishes yet. Be the first to send your blessings.',sending:'Sending…',sendError:'Could not send. Please check your connection.',wishSent:'Your wish has been sent. Thank you for your blessings!',pleaseName:'Please enter your name.',pleaseWish:'Please write your wish.',pleaseWait:'Please wait a few seconds and try again.',serverError:'Something went wrong. Please try again.'},
  ml: {language:'ഭാഷ',gateTitle:'വിവാഹ ക്ഷണക്കത്ത്',weddingOf:'വിവാഹം',tapOpen:'✉ തുറക്കാൻ തൊടുക',bismillahMeaning:'പരമകാരുണികനും കരുണാനിധിയുമായ അല്ലാഹുവിന്റെ നാമത്തിൽ',invitation:'വിവാഹ ക്ഷണക്കത്ത്',scroll:'താഴേക്ക് നീങ്ങുക',verse:'“നിങ്ങളെ നാം ഇണകളായി സൃഷ്ടിച്ചു.”',verseRef:'സൂറത്തു ന്നബഅ് 78:8',sonOf:'മകൻ:',groom:'വരൻ',daughterOf:'മകൾ:',bride:'വധു',howBegan:'തുടക്കം',loveStory:'ഞങ്ങളുടെ പ്രണയകഥ',markCalendar:'കലണ്ടറിൽ കുറിക്കുക',saveDate:'തീയതി കുറിച്ചിടൂ',addCalendar:'എന്റെ കലണ്ടറിലേക്ക് ചേർക്കുക',days:'ദിവസം',hours:'മണിക്കൂർ',mins:'മിനിറ്റ്',secs:'സെക്കൻഡ്',orderDay:'പരിപാടികളുടെ ക്രമം',schedule:'പരിപാടികൾ',moments:'ഓർമ്മച്ചിത്രങ്ങൾ',pictures:'ഞങ്ങളുടെ ചിത്രങ്ങൾ',findWay:'വഴി കണ്ടെത്തൂ',venue:'വേദി',directions:'വഴികാട്ടി കാണുക',openMaps:'ഗൂഗിൾ മാപ്പിൽ തുറക്കുക',blessCouple:'ദമ്പതികൾക്ക് ആശംസകൾ',wishingBox:'ആശംസാപെട്ടി',yourName:'നിങ്ങളുടെ പേര്',yourWish:'നിങ്ങളുടെ ആശംസ',sendWishes:'ആശംസ അയക്കുക',viewWishes:'എല്ലാ ആശംസകളും കാണുക',thankYou:'നന്ദി',celebrate:'നിങ്ങളോടൊപ്പം ആഘോഷിക്കാൻ ഞങ്ങൾ കാത്തിരിക്കുന്നു.',blessings:'പ്രിയപ്പെട്ടവരുടെ ആശംസകൾ',allWishes:'എല്ലാ ആശംസകളും',closeWishes:'ആശംസകൾ അടയ്ക്കുക',noWishes:'ആശംസകളൊന്നുമില്ല. ആദ്യ ആശംസ നിങ്ങൾ അയക്കൂ.',sending:'അയക്കുന്നു…',sendError:'അയക്കാനായില്ല. ഇന്റർനെറ്റ് കണക്ഷൻ പരിശോധിക്കുക.',wishSent:'നിങ്ങളുടെ ആശംസ അയച്ചു. അനുഗ്രഹങ്ങൾക്ക് നന്ദി!',pleaseName:'ദയവായി നിങ്ങളുടെ പേര് നൽകുക.',pleaseWish:'ദയവായി ആശംസ എഴുതുക.',pleaseWait:'കുറച്ച് നിമിഷം കാത്തിരുന്ന് വീണ്ടും ശ്രമിക്കുക.',serverError:'ഒരു പ്രശ്നമുണ്ടായി. വീണ്ടും ശ്രമിക്കുക.'},
  kn: {language:'ಭಾಷೆ',gateTitle:'ವಿವಾಹ ಆಮಂತ್ರಣ',weddingOf:'ವಿವಾಹ',tapOpen:'✉ ತೆರೆಯಲು ಸ್ಪರ್ಶಿಸಿ',bismillahMeaning:'ಅತ್ಯಂತ ಕರುಣಾಮಯಿ, ಅಪಾರ ದಯಾಳುವಾದ ಅಲ್ಲಾಹನ ನಾಮದಲ್ಲಿ',invitation:'ವಿವಾಹ ಆಮಂತ್ರಣ',scroll:'ಕೆಳಗೆ ಸರಿಸಿ',verse:'“ನಿಮ್ಮನ್ನು ಜೋಡಿಗಳಾಗಿ ಸೃಷ್ಟಿಸಿದೆವು.”',verseRef:'ಸೂರಾ ಅನ್-ನಬಾ 78:8',sonOf:'ಮಗ:',groom:'ವರ',daughterOf:'ಮಗಳು:',bride:'ವಧು',howBegan:'ಆರಂಭವಾದ ಕಥೆ',loveStory:'ನಮ್ಮ ಪ್ರೇಮಕಥೆ',markCalendar:'ಕ್ಯಾಲೆಂಡರ್‌ನಲ್ಲಿ ಗುರುತಿಸಿ',saveDate:'ದಿನಾಂಕ ಉಳಿಸಿ',addCalendar:'ನನ್ನ ಕ್ಯಾಲೆಂಡರ್‌ಗೆ ಸೇರಿಸಿ',days:'ದಿನಗಳು',hours:'ಗಂಟೆಗಳು',mins:'ನಿಮಿಷ',secs:'ಸೆಕೆಂಡ್',orderDay:'ದಿನದ ಕಾರ್ಯಕ್ರಮಗಳು',schedule:'ಕಾರ್ಯಕ್ರಮದ ವೇಳಾಪಟ್ಟಿ',moments:'ಸವಿನೆನಪಿನ ಕ್ಷಣಗಳು',pictures:'ನಮ್ಮ ಚಿತ್ರಗಳು',findWay:'ದಾರಿ ಕಂಡುಕೊಳ್ಳಿ',venue:'ಸ್ಥಳ',directions:'ದಾರಿ ಪಡೆಯಿರಿ',openMaps:'ಗೂಗಲ್ ಮ್ಯಾಪ್‌ನಲ್ಲಿ ತೆರೆಯಿರಿ',blessCouple:'ದಂಪತಿಗಳಿಗೆ ಶುಭಾಶಯಗಳು',wishingBox:'ಶುಭಾಶಯಗಳ ಪೆಟ್ಟಿಗೆ',yourName:'ನಿಮ್ಮ ಹೆಸರು',yourWish:'ನಿಮ್ಮ ಶುಭಾಶಯ',sendWishes:'ಶುಭಾಶಯ ಕಳುಹಿಸಿ',viewWishes:'ಎಲ್ಲ ಶುಭಾಶಯಗಳನ್ನು ನೋಡಿ',thankYou:'ಧನ್ಯವಾದಗಳು',celebrate:'ನಿಮ್ಮೊಂದಿಗೆ ಸಂಭ್ರಮಿಸಲು ನಾವು ಕಾಯುತ್ತಿದ್ದೇವೆ.',blessings:'ನಿಮ್ಮ ಆತ್ಮೀಯರ ಶುಭಾಶಯಗಳು',allWishes:'ಎಲ್ಲ ಶುಭಾಶಯಗಳು',closeWishes:'ಶುಭಾಶಯಗಳನ್ನು ಮುಚ್ಚಿ',noWishes:'ಇನ್ನೂ ಶುಭಾಶಯಗಳಿಲ್ಲ. ನಿಮ್ಮ ಶುಭಾಶಯದೊಂದಿಗೆ ಪ್ರಾರಂಭಿಸಿ.',sending:'ಕಳುಹಿಸಲಾಗುತ್ತಿದೆ…',sendError:'ಕಳುಹಿಸಲು ಸಾಧ್ಯವಾಗಲಿಲ್ಲ. ನಿಮ್ಮ ಸಂಪರ್ಕವನ್ನು ಪರಿಶೀಲಿಸಿ.',wishSent:'ನಿಮ್ಮ ಶುಭಾಶಯ ಕಳುಹಿಸಲಾಗಿದೆ. ಆಶೀರ್ವಾದಗಳಿಗೆ ಧನ್ಯವಾದಗಳು!',pleaseName:'ದಯವಿಟ್ಟು ನಿಮ್ಮ ಹೆಸರನ್ನು ನಮೂದಿಸಿ.',pleaseWish:'ದಯವಿಟ್ಟು ನಿಮ್ಮ ಶುಭಾಶಯ ಬರೆಯಿರಿ.',pleaseWait:'ಕೆಲವು ಕ್ಷಣ ಕಾಯ್ದು ಮತ್ತೆ ಪ್ರಯತ್ನಿಸಿ.',serverError:'ಏನೋ ತಪ್ಪಾಗಿದೆ. ದಯವಿಟ್ಟು ಮತ್ತೆ ಪ್ರಯತ್ನಿಸಿ.'}
};
// Headings and buttons stay in English; only these words and the details marked
// data-detail (names, parents, addresses, venue) and the love story follow the chosen language.
const translatedKeys = ['sonOf', 'daughterOf', 'groom', 'bride', 'howBegan', 'loveStory'];
const languageSelect = $('#languageSelect');
function setLanguage(lang) {
  const dict = { ...translations.en };
  translatedKeys.forEach((key) => { dict[key] = translations[lang]?.[key] || dict[key]; });
  $$('[data-detail]').forEach((el) => { el.textContent = el.dataset[lang] || el.dataset.en; el.lang = lang; });
  translatedKeys.forEach((key) => $$(`[data-i18n=${key}]`).forEach((el) => { el.lang = lang; }));
  $$('[data-story]').forEach((el) => { el.hidden = el.dataset.story !== lang; });
  $$('[data-i18n]').forEach((el) => { const value = dict[el.dataset.i18n]; if (value) el.textContent = value; });
  $$('[data-i18n-aria]').forEach((el) => { const value = dict[el.dataset.i18nAria]; if (value) el.setAttribute('aria-label', value); });
}
if (languageSelect) {
  // Every visit starts in English
  languageSelect.value = 'en';
  setLanguage('en');
  languageSelect.addEventListener('change', () => setLanguage(languageSelect.value));
}

// Entrance
const gate = $('#gate'), musicBtn = $('#musicBtn');
const music = $('#music') || ($('#ytPlayer') ? youtubeMusic($('#ytPlayer')) : createMelody(musicBtn.dataset.song));

// YouTube player behaving like an <audio> element: paused, play(), pause(), play/pause events.
// The guest never sees it, so if YouTube does not play, the built-in tune takes over.
function youtubeMusic(el) {
  const events = new EventTarget(), start = Number(el.dataset.start) || 0;
  const tune = createMelody('nikah');
  let player, ready = false, wanted = false, primed = false, useTune = false, giveUp;
  const report = (paused) => { self.paused = paused; events.dispatchEvent(new Event(paused ? 'pause' : 'play')); };
  const fallBack = () => {
    if (useTune) return;
    useTune = true;
    clearTimeout(giveUp);
    try { player?.destroy(); } catch {}
    if (wanted) tune.play();
  };
  const expect = (ms) => { clearTimeout(giveUp); giveUp = setTimeout(() => { if (wanted && self.paused) fallBack(); }, ms); };
  const self = {
    paused: true,
    async play() {
      wanted = true;
      if (useTune) return tune.play();
      if (ready) { player.unMute(); player.setVolume(100); player.playVideo(); }
      expect(9000);
      // Phones allow sound only from a tap, so unlock the spare tune during this one
      if (!primed) { primed = true; await tune.play(); if (!useTune) tune.pause(); }
    },
    pause() {
      wanted = false;
      clearTimeout(giveUp);
      if (useTune) tune.pause(); else if (ready) player.pauseVideo();
    },
    addEventListener: (...args) => events.addEventListener(...args),
  };
  tune.addEventListener('play', () => { if (useTune) report(false); });
  tune.addEventListener('pause', () => { if (useTune) report(true); });
  window.onYouTubeIframeAPIReady = () => {
    player = new YT.Player(el, {
      videoId: el.dataset.video,
      playerVars: { playsinline: 1, rel: 0, controls: 0, start },
      events: {
        onReady() { ready = true; player.unMute(); player.setVolume(100); if (wanted) player.playVideo(); },
        onError: fallBack,
        onStateChange({ data }) {
          if (useTune || data === YT.PlayerState.BUFFERING) return;
          if (data === YT.PlayerState.ENDED) { player.seekTo(start); player.playVideo(); return; }
          report(data !== YT.PlayerState.PLAYING);
          // YouTube may start a song silently when it begins without a tap: never leave it muted
          if (data === YT.PlayerState.PLAYING) { clearTimeout(giveUp); if (player.isMuted()) player.unMute(); }
          else if (wanted) expect(9000);
        },
      },
    });
  };
  document.head.append(Object.assign(document.createElement('script'), { src: 'https://www.youtube.com/iframe_api', onerror: fallBack }));
  return self;
}
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
// The invitation always begins at the top, even after a reload halfway down
history.scrollRestoration = 'manual';
const toTop = () => scrollTo({ top: 0, behavior: 'instant' });
function openInvitation(auto) {
  if (gate.classList.contains('join')) return;
  clearTimeout(autoOpen);
  gate.classList.add('join');
  if (auto === true) {
    // Opened by itself: phones only allow sound after a tap, so the song starts at the guest's first touch
    // (a first tap on the music button starts it through that button instead)
    // Any touch counts: a tap, the end of a swipe, a click or a key
    const kinds = ['pointerdown', 'pointerup', 'touchend', 'click', 'keydown'];
    const startSong = (e) => {
      if (e.target.closest?.('#musicBtn')) return kinds.forEach((t) => removeEventListener(t, startSong, true));
      if (!music.paused) return kinds.forEach((t) => removeEventListener(t, startSong, true));
      music.play().then(() => { if (!music.paused) kinds.forEach((t) => removeEventListener(t, startSong, true)); }).catch(() => {});
    };
    kinds.forEach((t) => addEventListener(t, startSong, true));
    // Already touched the page (say, the language box) before it opened: the browser lets the song start now
    if (navigator.userActivation?.hasBeenActive) music.play().catch(() => {});
  }
  // The two half hearts meet first, then the envelope opens
  const meet = $('.half') ? 2700 : 0;
  $('#openBtn').textContent = 'Opening invitation…';
  if (auto !== true) music.play().catch(() => {});
  const later = (ms, fn) => setTimeout(fn, calm ? 0 : ms + meet);
  later(0, () => gate.classList.add('open'));
  later(1100, () => {
    gate.classList.add('raised');
    const box = $('.envelope').getBoundingClientRect();
    startPetals(box.left + box.width / 2, box.top + box.height * 0.3);
  });
  later(5200, () => {
    gate.classList.add('leave');
    document.body.classList.add('opened');
    document.body.classList.remove('locked');
    if (new URLSearchParams(location.search).has('map_theme') && $('#venue')) $('#venue').scrollIntoView({ block: 'start' });
    else { toTop(); peekLater(); }
  });
  later(6300, () => gate.remove());
}
// A tap anywhere on the gate opens the invitation
gate.addEventListener('click', openInvitation);
// Show that the page goes on below the cover
$('.scroll-cue')?.addEventListener('click', (e) => {
  e.preventDefault();
  $('#invite').scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
});
// Once, if the guest is still on the cover after 4 seconds (changing the language does not count): the page dips a little and comes back
function peekLater() {
  if (calm) return;
  let moved = false;
  const lang = languageSelect?.closest('.language-control') || languageSelect;
  const stop = (e) => { if (!(lang && lang.contains(e.target))) moved = true; };
  ['wheel', 'touchstart', 'keydown'].forEach((t) => addEventListener(t, stop, { passive: true }));
  setTimeout(() => {
    ['wheel', 'touchstart', 'keydown'].forEach((t) => removeEventListener(t, stop));
    if (moved || scrollY > 10) return;
    scrollTo({ top: Math.round(innerHeight * 0.5), behavior: 'smooth' });
    setTimeout(() => scrollTo({ top: 0, behavior: 'smooth' }), 1400);
  }, 4000);
}
// Nobody tapped for 5 seconds: open by itself
const autoOpen = setTimeout(() => openInvitation(true), 5000);

musicBtn.addEventListener('click', () => music.paused ? music.play() : music.pause());
const showSound = (on) => {
  musicBtn.classList.toggle('playing', on);
  musicBtn.setAttribute('aria-pressed', on);
  musicBtn.setAttribute('aria-label', on ? 'Mute the music' : 'Turn the music on');
};
music.addEventListener('play', () => showSound(true));
music.addEventListener('pause', () => showSound(false));
// Stop the music when the page is in the background
let resumeMusic = false;
document.addEventListener('visibilitychange', () => {
  if (document.hidden) { resumeMusic = !music.paused; music.pause(); }
  else if (resumeMusic) music.play();
});

// Sparkles and hearts from the envelope, then drifting embers and rose petals
function startPetals(cx, cy) {
  const c = $('#petals'), ctx = c.getContext('2d');
  const resize = () => { c.width = innerWidth; c.height = innerHeight; };
  resize();
  addEventListener('resize', resize);
  const rnd = (a, b) => a + Math.random() * (b - a);
  const pick = (list) => list[Math.floor(Math.random() * list.length)];
  const spark = () => ({ kind: 'spark', x: cx + rnd(-60, 60), y: cy + rnd(-20, 40), vx: rnd(-3.5, 3.5), vy: rnd(-6, 1), r: rnd(0.8, 2.6), life: rnd(70, 140), color: pick(['#fff1c4', '#f3dca6', '#cfa45c']) });
  const heart = () => ({ kind: 'heart', x: cx + rnd(-70, 70), y: cy, vx: rnd(-1.2, 1.2), vy: rnd(-3.6, -1.6), r: rnd(5, 10), life: rnd(110, 170), color: pick(['#e0233f', '#fff4ea', '#cfa45c']) });
  const ember = (anywhere) => ({ kind: 'ember', x: rnd(0, innerWidth), y: anywhere ? rnd(0, innerHeight) : -10, vx: rnd(-0.2, 0.2), vy: rnd(0.15, 0.6), r: rnd(0.7, 1.8), a: rnd(0, 6), color: '#f3dca6' });
  const falling = (kind) => ({ kind, falls: true, x: rnd(0, innerWidth), y: rnd(-innerHeight, -10), vx: rnd(-0.3, 0.3), vy: rnd(0.5, 1.2), r: rnd(4, 8), a: rnd(0, 6), color: pick(kind === 'star' ? ['#fff1c4', '#f3dca6', '#cfa45c'] : ['#e0233f', '#a3152a', '#f08a98']) });
  let items = [
    ...Array.from({ length: 130 }, spark), ...Array.from({ length: 14 }, heart),
    ...Array.from({ length: 45 }, () => ember(true)), ...Array.from({ length: 12 }, () => falling('star')), ...Array.from({ length: 10 }, () => falling('heart')),
  ];
  (function frame() {
    ctx.clearRect(0, 0, c.width, c.height);
    items = items.filter((p) => p.life === undefined || p.life > 0);
    for (const p of items) {
      p.x += p.vx;
      p.y += p.vy;
      let alpha = 0.7;
      if (p.kind === 'spark') { p.vy += 0.07; p.vx *= 0.98; p.life--; alpha = Math.min(1, p.life / 50); }
      else if (p.kind === 'heart' && !p.falls) { p.vy *= 0.99; p.life--; alpha = Math.min(1, p.life / 40); }
      else {
        p.a += p.falls ? 0.015 : 0.02;
        p.x += Math.sin(p.a) * 0.3;
        if (p.y > c.height + 10) { p.y = -10; p.x = rnd(0, c.width); }
        if (p.kind === 'ember') alpha = 0.25 + Math.abs(Math.sin(p.a)) * 0.6;
      }
      ctx.globalAlpha = alpha;
      ctx.fillStyle = p.color;
      ctx.beginPath();
      if (p.kind === 'heart') {
        const { x, y, r } = p;
        ctx.moveTo(x, y + r);
        ctx.bezierCurveTo(x - r * 1.8, y - r * 0.2, x - r * 0.8, y - r * 1.4, x, y - r * 0.4);
        ctx.bezierCurveTo(x + r * 0.8, y - r * 1.4, x + r * 1.8, y - r * 0.2, x, y + r);
      } else if (p.kind === 'star') {
        for (let i = 0; i < 10; i++) {
          const angle = p.a + i * Math.PI / 5, len = i % 2 ? p.r * 0.45 : p.r;
          ctx.lineTo(p.x + Math.cos(angle) * len, p.y + Math.sin(angle) * len);
        }
      } else {
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      }
      ctx.fill();
    }
    requestAnimationFrame(frame);
  })();
}

// Scroll reveal
const io = new IntersectionObserver((entries) => entries.forEach((en) => {
  if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
}), { threshold: 0.05 });
$$('.reveal').forEach((el) => io.observe(el));

// Timeline: the dove flies from event to event in the middle of the screen while the card
// glides up with it; it pauses briefly at each event, and the event it has reached is highlighted
const line = $('.timeline');
if (line) {
  const stops = $$('li', line), flight = line.parentElement, dove = $('.dove', flight);
  const stage = $('.stage'), card = $('.parchment', stage);
  let at = null, moving = false, last = 0, current = -1, centres = [], pinned = 0, room = 1;
  // Measured once per layout, so scrolling itself never has to measure
  const layout = () => {
    centres = stops.map((li) => li.offsetTop + li.offsetHeight / 2);
    const first = centres[0], height = card.offsetHeight;
    pinned = innerHeight / 2 - (flight.offsetTop + line.offsetTop + first);
    room = innerHeight * 0.3 * stops.length;
    card.style.top = pinned + 'px';
    stage.style.height = height + room + 'px';
    stage.style.marginBottom = first - centres[centres.length - 1] + 'px';
    flight.style.setProperty('--first', first + 'px');
  };
  const target = () => {
    const done = Math.min(1, Math.max(0, (pinned - stage.getBoundingClientRect().top) / room));
    const end = stops.length - 1, place = Math.min(end, done * (end + 0.25)), from = Math.floor(place);
    const step = Math.max(0, (place - from - 0.25) / 0.75), next = Math.min(end, from + 1);
    return centres[from] + (centres[next] - centres[from]) * step * step * (3 - 2 * step);
  };
  const fly = (time) => {
    const goal = target(), gap = goal - (at ?? goal), settled = Math.abs(gap) < 0.4;
    // Closes most of the gap within a fifth of a second on any screen refresh rate
    at = at === null || calm || settled ? goal : at + gap * (1 - Math.exp(-Math.min(50, time - last || 16) / 85));
    last = time;
    flight.style.setProperty('--at', at + 'px');
    card.style.transform = `translate3d(0,${centres[0] - at}px,0)`;
    dove.classList.toggle('flying', !settled);
    dove.classList.toggle('up', gap < -0.4);
    const reached = Math.max(0, centres.filter((y) => y <= at + 8).length - 1);
    if (reached !== current) {
      current = reached;
      stops.forEach((li, n) => { li.classList.toggle('passed', n <= reached); li.classList.toggle('current', n === reached); });
    }
    moving = !settled;
    if (moving) requestAnimationFrame(fly);
  };
  const wake = () => { if (!moving) { moving = true; last = 0; requestAnimationFrame(fly); } };
  addEventListener('scroll', wake, { passive: true });
  new ResizeObserver(() => { layout(); wake(); }).observe(card);
  addEventListener('resize', () => { layout(); wake(); });
  layout();
  wake();
}

// Bride side reception lights up while it is in the middle of the screen
const reception = $('.card.reception');
if (reception) {
  new IntersectionObserver(([en]) => reception.classList.toggle('lit', en.isIntersecting), { rootMargin: '-38% 0px -38% 0px' }).observe(reception);
}

// Countdown
const cd = $('#countdown');
if (cd) {
  const end = new Date(cd.dataset.target).getTime();
  const tick = () => {
    const t = Math.max(0, Math.floor((end - Date.now()) / 1000));
    const v = { d: Math.floor(t / 86400), h: Math.floor(t / 3600) % 24, m: Math.floor(t / 60) % 60, s: t % 60 };
    for (const k in v) $(`[data-u=${k}]`, cd).textContent = String(v[k]).padStart(2, '0');
  };
  tick();
  setInterval(tick, 1000);
}

// Venue map drawn in the page itself, so it always fills its frame
const venueMap = $('#venueMap');
if (venueMap && window.L) {
  const point = venueMap.dataset.point.split(',').map(Number);
  const theme = venueMap.closest('.card').dataset.theme;
  const osm = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
  const tiles = {
    satellite: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', 'Imagery &copy; Esri, Maxar, Earthstar Geographics'],
  }[theme] || ['https://tile.openstreetmap.org/{z}/{x}/{y}.png', osm];
  const small = theme === 'postcard';
  const map = L.map(venueMap, { scrollWheelZoom: false, attributionControl: true, dragging: !L.Browser.mobile && !small, zoomControl: false }).setView(point, { postcard: 15, satellite: 17 }[theme] || 16);
  map.attributionControl.setPrefix(false);
  if (!small) L.control.zoom({ position: 'bottomleft' }).addTo(map);
  L.tileLayer(tiles[0], { maxZoom: 19, attribution: tiles[1] }).addTo(map);
  const pin = '<svg viewBox="0 0 40 52"><path d="M20 51C8 34 2 27 2 19a18 18 0 0 1 36 0c0 8-6 15-18 32Z"/><path class="heart-mark" d="M20 29C13 23 10 20 10 16c0-3 2-5 5-5 2 0 4 1 5 3 1-2 3-3 5-3 3 0 5 2 5 5 0 4-3 7-10 13Z"/></svg>';
  L.marker(point, { icon: L.divIcon({ className: 'venue-pin', html: pin, iconSize: [40, 52], iconAnchor: [20, 51] }), interactive: false }).addTo(map);
  new ResizeObserver(() => { map.invalidateSize(); map.setView(point, map.getZoom(), { animate: false }); }).observe(venueMap);
}

// Gallery: each photo eases in once, when it comes into view
const arriving = new IntersectionObserver((entries) => entries.forEach((en) => {
  if (en.isIntersecting) { en.target.classList.add('shown'); arriving.unobserve(en.target); }
}), { threshold: 0.2 });
$$('.gallery figure').forEach((photo) => arriving.observe(photo));

// Gallery lightbox
const box = $('#lightbox'), big = $('img', box), shots = $$('.gallery img');
let current = 0;
const show = (i) => {
  current = (i + shots.length) % shots.length;
  big.src = shots[current].src;
  big.alt = shots[current].alt;
  box.hidden = false;
};
shots.forEach((img, i) => {
  const fig = img.closest('figure');
  fig.addEventListener('click', () => show(i));
  fig.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') show(i); });
});
box.addEventListener('click', (ev) => {
  const act = ev.target.dataset.act;
  if (act === 'prev') show(current - 1);
  else if (act === 'next') show(current + 1);
  else if (ev.target !== big) box.hidden = true;
});
addEventListener('keydown', (ev) => {
  if (box.hidden) return;
  if (ev.key === 'Escape') box.hidden = true;
  if (ev.key === 'ArrowLeft') show(current - 1);
  if (ev.key === 'ArrowRight') show(current + 1);
});

// RSVP and wishes
$$('form.ajax').forEach((form) => form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const btn = $('button', form), status = $('.status', form);
  btn.disabled = true;
  status.textContent = translations.en.sending;
  try {
    const res = await fetch('api.php', { method: 'POST', body: new FormData(form) });
    const data = await res.json();
    const feedback = { 'Your wish has been sent. Thank you for your blessings!':'wishSent', 'Please enter your name.':'pleaseName', 'Please write your wish.':'pleaseWish', 'Please wait a few seconds and try again.':'pleaseWait', 'Something went wrong. Please try again.':'serverError' };
    const key = feedback[data.message];
    status.textContent = key ? translations.en[key] : data.message;
    if (data.ok) form.reset();
  } catch {
    status.textContent = translations.en.sendError;
  }
  btn.disabled = false;
}));

// Wishes pop-up, read from the database each time it opens
async function loadWishes() {
  const list = $('.wishes-list');
  const note = (text) => { const p = document.createElement('p'); p.className = 'wishes-empty'; p.textContent = text; list.replaceChildren(p); };
  note('…');
  try {
    const { wishes } = await (await fetch('api.php?type=wishes')).json();
    $('[data-wishes-count]').textContent = wishes.length;
    if (!wishes.length) return note(translations.en.noWishes);
    list.replaceChildren(...wishes.map((wish) => {
      const quote = document.createElement('blockquote'), text = document.createElement('p'), by = document.createElement('cite');
      text.textContent = wish.message;
      by.textContent = wish.name;
      quote.append(text, by);
      return quote;
    }));
  } catch {
    note('Could not load the wishes. Please try again.');
  }
}
const wishesPanel = $('#wishesPanel'), wishesOverlay = $('.wishes-overlay');
const wishesOpen = $('[data-wishes-open]');
let wishesReturnFocus = null, wishesHistoryState = false;
function openWishes() {
  if (!wishesPanel || wishesPanel.classList.contains('open')) return;
  wishesReturnFocus = document.activeElement;
  wishesPanel.classList.add('open');
  loadWishes();
  wishesPanel.setAttribute('aria-hidden', 'false');
  wishesOverlay.hidden = false;
  requestAnimationFrame(() => wishesOverlay.classList.add('open'));
  document.body.classList.add('dialog-open');
  wishesPanel.focus();
  history.pushState({ ...(history.state || {}), wishesDrawer: true }, '');
  wishesHistoryState = true;
}
function closeWishes(fromHistory = false) {
  if (!wishesPanel || !wishesPanel.classList.contains('open')) return;
  wishesPanel.classList.remove('open');
  wishesPanel.setAttribute('aria-hidden', 'true');
  wishesOverlay.classList.remove('open');
  document.body.classList.remove('dialog-open');
  setTimeout(() => { if (!wishesPanel.classList.contains('open')) wishesOverlay.hidden = true; }, 320);
  if (wishesHistoryState && !fromHistory) history.back();
  wishesHistoryState = false;
  if (wishesReturnFocus?.isConnected) wishesReturnFocus.focus();
}
wishesOpen?.addEventListener('click', openWishes);
$$('[data-wishes-close]').forEach((el) => el.addEventListener('click', () => closeWishes()));
addEventListener('popstate', () => {
  if (wishesPanel?.classList.contains('open')) closeWishes(true);
});
addEventListener('keydown', (ev) => {
  if (!wishesPanel?.classList.contains('open')) return;
  if (ev.key === 'Escape') closeWishes();
  if (ev.key === 'Tab') {
    const focusables = $$('button:not([disabled]),a[href],input:not([disabled]),textarea:not([disabled]),select:not([disabled])', wishesPanel);
    if (!focusables.length) { ev.preventDefault(); wishesPanel.focus(); return; }
    const first = focusables[0], last = focusables[focusables.length - 1];
    if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
    else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
  }
});
