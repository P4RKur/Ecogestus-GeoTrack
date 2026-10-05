/**
 * Setas de direção ao longo de uma rota (Leaflet).
 *
 * Espelho de mobile/lib/core/tracking/route_arrows.dart:
 * - recebe só os troços EM MOVIMENTO do percurso (segmentos do TrackAnalyzer): nas paragens não há setas;
 * - uma seta a cada SPACING_M metros percorridos (mais espaçadas em rotas muito longas: no máximo MAX_ARROWS);
 * - a direção vem de pedaços com pelo menos MIN_SEGMENT_M, para o tremor do GPS não a baralhar;
 * - no ecrã, só se mostram setas a pelo menos MIN_PX píxeis umas das outras (ao afastar o mapa, rareiam).
 */
(function () {
    const SPACING_M = 50;
    const MIN_SEGMENT_M = 12;
    const MAX_ARROWS = 400;
    const END_MARGIN_M = 15;
    const MIN_PX = 45;

    function bearing(a, b) {
        const rad = Math.PI / 180;
        const y = Math.sin((b.lng - a.lng) * rad) * Math.cos(b.lat * rad);
        const x = Math.cos(a.lat * rad) * Math.sin(b.lat * rad)
            - Math.sin(a.lat * rad) * Math.cos(b.lat * rad) * Math.cos((b.lng - a.lng) * rad);
        return (Math.atan2(y, x) / rad + 360) % 360;
    }

    /** Pontos a pelo menos MIN_SEGMENT_M uns dos outros (o último fica sempre). */
    function simplify(latlngs) {
        const pts = [];
        latlngs.forEach(p => {
            const ll = L.latLng(p);
            if (!pts.length || pts[pts.length - 1].distanceTo(ll) >= MIN_SEGMENT_M) pts.push(ll);
        });

        return pts;
    }

    /** @param runs troços em movimento ([[lat, lng], ...] cada) @return {{at: L.LatLng, deg: number}[]} */
    function arrowsAlong(runs) {
        const lines = runs.map(simplify).filter(pts => pts.length > 1);
        const lengths = lines.map(pts => pts.reduce((sum, p, i) => i ? sum + pts[i - 1].distanceTo(p) : 0, 0));
        const total = lengths.reduce((a, b) => a + b, 0);
        const spacing = Math.max(SPACING_M, total / MAX_ARROWS);

        const out = [];
        let next = spacing; // distância (em movimento, desde o início) da próxima seta
        let before = 0;     // distância dos troços anteriores
        lines.forEach((pts, k) => {
            let done = before;
            for (let i = 1; i < pts.length; i++) {
                const a = pts[i - 1], b = pts[i], d = a.distanceTo(b);
                while (done + d >= next) {
                    if (next <= before + lengths[k] - END_MARGIN_M) { // não encostar ao fim do troço
                        const f = (next - done) / d;
                        out.push({ at: L.latLng(a.lat + (b.lat - a.lat) * f, a.lng + (b.lng - a.lng) * f), deg: bearing(a, b) });
                    }
                    next += spacing;
                }
                done += d;
            }
            before += lengths[k];
        });

        return out;
    }

    function icon(deg) {
        return L.divIcon({
            className: '',
            iconSize: [22, 22],
            iconAnchor: [11, 11],
            html: `<div style="width:22px;height:22px;transform:rotate(${deg.toFixed(1)}deg)">`
                + '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">'
                + '<path d="M12 3 L20 20 L12 15.5 L4 20 Z" fill="#FFFFFF" stroke="#14231C" stroke-width="2" stroke-linejoin="round"/>'
                + '</svg></div>',
        });
    }

    /**
     * Desenha as setas dos troços `runs` em `map`. Devolve { remove() } para limpar (inclui o listener de zoom).
     */
    function add(map, runs) {
        const arrows = arrowsAlong(runs);
        const group = L.layerGroup().addTo(map);

        function refresh() {
            group.clearLayers();
            let last = null;
            arrows.forEach(a => {
                const px = map.latLngToLayerPoint(a.at);
                if (last && px.distanceTo(last) < MIN_PX) return;
                last = px;
                L.marker(a.at, { icon: icon(a.deg), interactive: false, keyboard: false }).addTo(group);
            });
        }

        map.on('zoomend', refresh);
        map.whenReady(refresh); // o mapa pode ainda não ter vista (fitBounds vem depois)

        return {
            count: arrows.length,
            remove() {
                map.off('zoomend', refresh);
                group.remove();
            },
        };
    }

    window.GeoTrackArrows = { add, arrowsAlong, SPACING_M };
})();
