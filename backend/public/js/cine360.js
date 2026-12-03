// Cine360: comportamiento de la web y del panel. Sin dependencias, salvo hls.js cuando el video lo necesita.
(() => {
    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => document.querySelectorAll(selector);

    // Lleva el foco al resumen de errores después de enviar un formulario.
    $('[data-focus]')?.focus();

    // Pide confirmación antes de una acción que no se deshace fácilmente.
    $$('form[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }));

    // Carrusel de portada: solo se mueve cuando la persona lo pide.
    const track = $('[data-carousel]');
    $$('[data-carousel-step]').forEach((button) => button.addEventListener('click', () => {
        const last = track.children.length - 1;
        const current = Math.round(track.scrollLeft / track.clientWidth);
        const next = current + Number(button.dataset.carouselStep);
        const target = next < 0 ? last : next > last ? 0 : next;
        const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
        track.scrollTo({ left: target * track.clientWidth, behavior: calm ? 'auto' : 'smooth' });
    }));

    const video = $('[data-player]');

    // "Si empiezas ahora, termina a las 23:10". En el reproductor usa el tiempo que falta.
    const updateEnding = () => $$('[data-ends-in]').forEach((element) => {
        const remaining = video && Number.isFinite(video.duration)
            ? (video.duration - video.currentTime) / (video.playbackRate || 1)
            : Number(element.dataset.endsIn) * 60;
        const time = new Date(Date.now() + remaining * 1000).toLocaleTimeString('es', { hour: '2-digit', minute: '2-digit' });
        element.textContent = video ? `Termina a las ${time}` : `Si empiezas ahora, termina a las ${time}`;
        element.hidden = false;
    });
    updateEnding();
    setInterval(updateEnding, 30000);

    if (!video) return;

    const sources = JSON.parse($('#player-sources').textContent);
    const progressKey = `cine360:${video.dataset.progress}`;
    const errorMessage = $('[data-player-error]');
    let hls = null;

    const showError = () => { errorMessage.hidden = false; video.hidden = true; };
    const loadHls = () => window.Hls ? Promise.resolve() : new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = video.dataset.hls;
        script.onload = resolve;
        script.onerror = reject;
        document.head.append(script);
    });

    const play = async (source, startAt) => {
        hls?.destroy();
        hls = null;
        errorMessage.hidden = true;
        video.hidden = false;
        video.replaceChildren();
        if (source.subtitle_url) {
            const captions = document.createElement('track');
            const language = source.subtitle_languages?.[0] ?? 'es';
            Object.assign(captions, { kind: 'subtitles', src: source.subtitle_url, srclang: language, label: 'Subtítulos' });
            video.append(captions);
        }
        video.addEventListener('loadedmetadata', () => {
            if (startAt > 0 && startAt < video.duration - 30) video.currentTime = startAt;
            updateEnding();
        }, { once: true });

        const isHls = /\.m3u8(\?|$)/i.test(source.source_url) || source.format === 'hls';
        if (isHls && !video.canPlayType('application/vnd.apple.mpegurl')) {
            try {
                await loadHls();
            } catch {
                return showError();
            }
            if (!window.Hls.isSupported()) return showError();
            hls = new window.Hls();
            hls.on(window.Hls.Events.ERROR, (_, data) => { if (data.fatal) showError(); });
            hls.loadSource(source.source_url);
            hls.attachMedia(video);
        } else {
            video.src = source.source_url;
        }
    };

    const saved = () => { try { return Number(localStorage.getItem(progressKey)) || 0; } catch { return 0; } };
    const save = (seconds) => { try { localStorage.setItem(progressKey, String(Math.floor(seconds))); } catch { /* sin almacenamiento */ } };
    let lastSave = 0;

    video.addEventListener('error', () => { if (!hls && video.error) showError(); });
    video.addEventListener('ended', () => save(0));
    video.addEventListener('timeupdate', () => {
        if (Math.abs(video.currentTime - lastSave) < 5 || video.ended) return;
        lastSave = video.currentTime;
        save(lastSave);
    });
    $('[data-player-source]')?.addEventListener('change', (event) => {
        const position = video.currentTime;
        play(sources[event.target.value], position);
    });
    play(sources[0], saved());
})();
