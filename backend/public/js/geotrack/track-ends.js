/*
 * Marcas de início e fim de um percurso (Leaflet): círculo verde com ▶ no primeiro ponto e círculo
 * vermelho com ■ no último, por cima da linha e das setas. Usado na página do percurso e no Mapa.
 *
 *   GeoTrackEnds.add(map, line, { start: '09:14', end: '12:00', permanent: true, layer })
 *
 * line: [[lat, lng], ...] pela ordem em que foi percorrido.
 */
(function () {
    const STYLES = {
        // ︎: desenhar como texto (sem isto, alguns sistemas mostram o ▶ como emoji azul)
        // início maior e fim mais pequeno por cima: quando o percurso acaba onde começou, vê-se um
        // anel verde à volta do vermelho em vez de uma marca tapar a outra
        start: { color: '#1E8E3E', symbol: '▶︎', label: 'Início', size: 26, font: 10, nudge: '1px', side: 'left' },
        end: { color: '#C62828', symbol: '■︎', label: 'Fim', size: 18, font: 8, nudge: '0', side: 'right' },
    };

    function icon(kind) {
        const s = STYLES[kind];
        const el = document.createElement('div');
        el.style.cssText = [
            `width:${s.size}px`, `height:${s.size}px`, 'border-radius:50%', 'box-sizing:border-box',
            `background:${s.color}`, 'border:2px solid #fff', 'box-shadow:0 1px 4px rgba(0,0,0,.45)',
            'color:#fff', `font-size:${s.font}px`, `line-height:${s.size - 4}px`, 'text-align:center', `text-indent:${s.nudge}`,
        ].join(';');
        el.textContent = s.symbol;
        const half = s.size / 2;

        return L.divIcon({ html: el, className: '', iconSize: [s.size, s.size], iconAnchor: [half, half], tooltipAnchor: [0, 0], popupAnchor: [0, -half] });
    }

    function marker(kind, latlng, time, permanent) {
        const text = STYLES[kind].label + (time ? ' · ' + time : '');
        const m = L.marker(latlng, { icon: icon(kind), keyboard: false, title: text, zIndexOffset: kind === 'end' ? 1100 : 1000 });
        // início à esquerda e fim à direita: não se tapam quando o percurso acaba perto de onde começou
        const { side, size } = STYLES[kind];
        const gap = Math.round(size / 2) + 2;
        m.bindTooltip(text, { permanent: !!permanent, direction: side, offset: [side === 'left' ? -gap : gap, 0] });

        return m;
    }

    // Pausas (azul, "II") e trajetos de descarga (roxo tracejado): docs/PERCURSOS.md §Pausas e descargas.
    const PAUSE = { color: '#2563EB', symbol: 'II', size: 20, font: 9, nudge: '0' };
    const UNLOAD = { color: '#7C3AED' };

    function pauseIcon() {
        const el = document.createElement('div');
        el.style.cssText = [
            `width:${PAUSE.size}px`, `height:${PAUSE.size}px`, 'border-radius:4px', 'box-sizing:border-box',
            `background:${PAUSE.color}`, 'border:2px solid #fff', 'box-shadow:0 1px 4px rgba(0,0,0,.45)',
            'color:#fff', `font-size:${PAUSE.font}px`, 'font-weight:800', `line-height:${PAUSE.size - 4}px`, 'text-align:center',
        ].join(';');
        el.textContent = PAUSE.symbol;

        return L.divIcon({ html: el, className: '', iconSize: [PAUSE.size, PAUSE.size], iconAnchor: [PAUSE.size / 2, PAUSE.size / 2] });
    }

    /**
     * Desenha as descargas (linhas) e as pausas (marcas) de um percurso em opts.layer (ou no mapa).
     * events: { unloads: [{ line: [[lat, lng], ...], label }], pauses: [{ lat, lng, label }] }
     */
    function addEvents(map, events, opts = {}) {
        const target = opts.layer || map;
        const out = [];
        (events.unloads || []).forEach(u => {
            const el = document.createElement('span'); el.textContent = u.label;
            out.push(L.polyline(u.line, { color: UNLOAD.color, weight: 4, opacity: .9, dashArray: '8 6' })
                .bindTooltip(el, { sticky: true }).addTo(target));
        });
        (events.pauses || []).forEach(p => {
            out.push(L.marker([p.lat, p.lng], { icon: pauseIcon(), keyboard: false, title: p.label, zIndexOffset: 900 })
                .bindTooltip(p.label, { direction: 'top', offset: [0, -10] }).addTo(target));
        });

        return out;
    }

    /** Pequena marca para legendas (HTML): igual à do mapa, mais pequena. */
    function legend(kind) {
        if (kind === 'pause') {
            return `<span style="display:inline-block;width:14px;height:14px;border-radius:3px;background:${PAUSE.color};`
                + 'border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.25);color:#fff;font-size:6px;font-weight:800;'
                + 'line-height:10px;text-align:center;vertical-align:-2px;box-sizing:border-box">II</span>';
        }
        if (kind === 'unload') {
            return `<span style="display:inline-block;width:22px;height:0;border-top:3px dashed ${UNLOAD.color};vertical-align:3px"></span>`;
        }
        const s = STYLES[kind];

        return `<span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:${s.color};`
            + `border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.25);color:#fff;font-size:7px;line-height:10px;`
            + `text-align:center;vertical-align:-2px;box-sizing:border-box">${s.symbol}</span>`;
    }

    window.GeoTrackEnds = {
        legend,
        addEvents,
        // As marcas entram diretamente em opts.layer (ou no mapa): um featureGroup continua a saber
        // calcular os limites para o enquadramento. Devolve [início, fim].
        add(map, line, opts = {}) {
            if (!line || line.length === 0) return [];
            const target = opts.layer || map;
            const start = marker('start', line[0], opts.start, opts.permanent).addTo(target);
            const end = marker('end', line[line.length - 1], opts.end, opts.permanent).addTo(target); // por cima, se acabou onde começou

            return [start, end];
        },
    };
})();
