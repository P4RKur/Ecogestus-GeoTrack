# Percursos (tracking de rotas)

Funcionalidade da app: o técnico toca em **Iniciar percurso**; a app regista a posição de forma contínua,
em paralelo com o resto do trabalho (registos, fotografias), até tocar em **Finalizar**. O percurso é
enviado ao servidor e fica também guardado no telemóvel.

## Regras

- Um percurso pertence a um **projeto** e a um **técnico**.
- **Um só percurso ativo de cada vez** por técnico (no dispositivo). Pode fazer vários percursos, um após outro.
- Funciona **sem Internet** (o GPS não precisa de rede). O envio acontece na sincronização, depois de finalizado.
- Continua com o ecrã desligado ou outra app aberta: no Android corre como *serviço em primeiro plano*, com
  uma notificação fixa "Percurso em curso". Se o sistema fechar a app, o percurso retoma ao reabri-la
  (o intervalo sem pontos fica no percurso como está).

## Dados registados

| Dado | Como é obtido |
|---|---|
| Rota | pontos GPS (lat, lng, precisão, altitude, velocidade, hora), um a cada ~5 s |
| Tempo de percurso | fim − início |
| Distância | soma das deslocações entre pontos "âncora" (ver algoritmo) |
| Velocidade média do percurso em movimento | distância ÷ tempo **em movimento** (km/h): as paragens não baixam a média. É o valor mostrado na app, no painel e nas exportações. A API também devolve `avg_speed_kmh` (distância ÷ tempo total) |
| Em movimento / parado | segmentos com hora de início e fim, duração e distância; as paragens têm a posição média |

## Algoritmo (igual na app e no servidor)

Implementações: `mobile/lib/core/tracking/track_analyzer.dart` e `backend/app/Services/Tracks/TrackAnalyzer.php`,
testadas com os mesmos casos em `docs/fixtures/tracks.json` (gerados por `docs/fixtures/generate_tracks.py`).

1. **Filtro:** ignoram-se pontos com precisão pior que **50 m**.
1a. **Suavização:** cada ponto passa a ser a média ponderada (peso 1/precisão²) dos pontos a menos de **10 s**
   antes e depois; a sua precisão passa a `max(3 m, metade da original, 1/√Σpeso)`. Tira o tremor do GPS: andar
   a passo lento com ±10–25 m (junto a edifícios) passa a contar como movimento, e parado continua parado.
   Os passos seguintes usam os pontos suavizados. Depois de alterar o algoritmo: `php artisan tracks:recompute`.
2. **Âncora contra o "tremor" do GPS:** mantém-se um ponto âncora; um ponto novo só avança a âncora quando está a
   mais de `max(5 m, precisão da âncora)` dela — essa distância fica associada ao ponto.
3. **Movimento:** para cada ponto *i*, a referência é o último ponto com pelo menos **30 s** de antecedência
   (se ainda não houver 30 s de histórico, o primeiro ponto; com menos de 20 s, o estado fica por decidir e herda o
   do ponto seguinte). Está **em movimento** se a deslocação desde a referência for ≥ `max(15 m, 2 × a pior
   precisão dos dois pontos)` **e** a velocidade ≥ **0,5 m/s** (1,8 km/h); senão, **parado**.
   O intervalo entre o ponto anterior e *i* recebe o estado de *i*.
4. **Limpeza:** paragens com menos de **60 s** juntam-se ao movimento (semáforo, hesitação) — **exceto se o
   percurso não tiver nenhum movimento**: iniciar e finalizar sem sair do sítio é uma paragem, mesmo curta;
   movimentos com menos de **30 s** entre paragens juntam-se à paragem (reposicionar-se junto a um contentor).
5. **Segmentos e distância:** cada troca de estado fecha um segmento `{estado, início, fim, duração, distância}`,
   sem buracos entre eles. **A distância só soma nos segmentos em movimento** — parado, a oscilação do GPS
   (±5 m) nunca soma metros falsos. As paragens guardam a posição média.

Depois de afinar o algoritmo, `php artisan tracks:recompute` recalcula os percursos já guardados a partir dos
pontos (os que não mudam ficam iguais).

## Pausas e descargas

Durante um percurso, a app tem dois botões, cada um com o seu "Terminar":

| | GPS | Conta para o circuito? | No mapa |
|---|---|---|---|
| **Pausa** | desligado até "Terminar pausa" (poupa bateria) | não: nem tempo, nem distância, nem velocidade | marca azul "II" onde começou |
| **Descarga** (ida e volta ao local de descarga) | continua a gravar | não; a distância e o tempo da descarga contam à parte | trajeto a roxo tracejado |

- Só uma de cada vez; finalizar o percurso fecha a que estiver a decorrer.
- São guardadas como eventos (`track_events`: tipo, início, fim, onde começou e onde acabou) e entram na linha
  temporal como segmentos `pause` / `unload`, ao lado de `moving` / `stopped`.
- Cálculo (`TrackAnalyzer::analyzeWithEvents`, igual na app): o circuito são os pontos **fora** dos eventos,
  analisados troço a troço (entre eventos) com o algoritmo acima; os pontos de cada descarga dão a distância da
  descarga. `distance_m`, `duration_s`, `moving_s`, `stopped_s` e as velocidades são só do circuito;
  `pauses`, `pause_s`, `unloads`, `unload_s` e `unload_distance_m` ficam à parte.
- O servidor limpa os eventos recebidos (dentro do percurso, por ordem, sem sobreposições) e `tracks:recompute`
  recalcula-os a partir dos eventos guardados.

## Formulário do percurso

Opcional, por projeto ([FORMULARIOS.md §5](FORMULARIOS.md)). Se existir, a app mostra-o ao carregar em
"Finalizar" e só termina o percurso depois de respondidas as obrigatórias; ao voltar atrás, continua a gravar
(valores por omissão como nos
registos). As respostas vão com o percurso (`form_version`, `form_data`) e aparecem na página do percurso no painel.
Um percurso nunca é recusado por causa do formulário: se as respostas não validarem, são guardadas tal como vieram.

## Setas de direção no mapa

Nos mapas do percurso (app e painel) e na página *Mapa* do painel, a rota leva **uma seta a cada 50 m
percorridos**, a apontar no sentido da marcha naquele ponto:

- só nos troços **em movimento** — nas paragens o GPS oscila e as setas apontariam ao acaso;
- a direção é medida em pedaços de pelo menos 12 m, para o tremor do GPS não a baralhar;
- rotas muito longas: no máximo 400 setas (o espaçamento cresce acima de 20 km);
- ao afastar o mapa, só se mostram setas a pelo menos 45 píxeis umas das outras; ao aproximar, aparecem todas.

Código: `backend/public/js/geotrack/route-arrows.js` (painel) e `mobile/lib/core/tracking/route_arrows.dart` (app) —
mantê-los iguais.

## API

`POST /api/v1/tracks` — um percurso finalizado, idempotente por `uuid` (reenviar não duplica).

```json
{ "uuid": "…", "project_uuid": "…", "device_id": "…",
  "started_at": "2026-10-02T08:00:00Z", "ended_at": "2026-10-02T12:10:00Z",
  "points": [ { "t": "2026-10-02T08:00:04Z", "lat": 16.886, "lng": -24.988, "acc": 6, "alt": 32, "speed": 1.3 } ],
  "form_version": 1,
  "form_data": { "viatura": "12-AB-34" },
  "events": [
    { "type": "pause",  "started_at": "2026-10-02T10:00:00Z", "ended_at": "2026-10-02T10:15:00Z", "lat": 32.80, "lng": -17.04,
      "end_lat": 32.80, "end_lng": -17.04 },
    { "type": "unload", "started_at": "2026-10-02T11:00:00Z", "ended_at": "2026-10-02T11:40:00Z", "lat": 32.81, "lng": -17.03,
      "end_lat": 32.81, "end_lng": -17.03 } ] }
```

`form_version`/`form_data`: respostas ao formulário do percurso (só se o projeto o tiver). `events`: pausas e
descargas marcadas na app; `ended_at` em falta = fecha no fim do percurso.

Resposta: `{ "uuid", "status": "created|unchanged|rejected", "stats": { distance_m, duration_s, moving_s,
stopped_s, stops, avg_speed_kmh, avg_moving_speed_kmh, pauses, pause_s, unloads, unload_s, unload_distance_m } }`. O servidor **recalcula** as estatísticas a partir dos
pontos (fonte de verdade); a app mostra as suas durante o percurso.

## Exportação de mapas

Na página **Mapa** do painel, *Exportar mapa* descarrega o que o mapa mostra (projeto e técnico selecionados);
na página de um percurso, *Exportar* descarrega só esse percurso. Serviço: `App\Services\Export\MapExporter`.

| Formato | Registos | Percursos | Paragens | Uso |
|---|---|---|---|---|
| GPX 1.1 | `<wpt>` com resumo e respostas em `<desc>` | `<trk>` com todos os pontos (hora, altitude) | `<wpt>` | GPS, OsmAnd, Garmin, QGIS |
| KML 2.2 | pasta *Registos*, respostas em `ExtendedData` e tabela no balão | pasta *Percursos*, linha verde | pontos laranja dentro do percurso | Google Earth, My Maps, QGIS |
| KMZ | KML comprimido (`doc.kml` num zip) | | | o mais leve para enviar |
| GeoJSON | `Point` (`tipo: registo`) com as respostas | `LineString` | `Point` com `tipo: paragem` | QGIS, ArcGIS, web |

Os pontos com precisão pior que 50 m ficam de fora das linhas, como no cálculo. O ecrã do painel simplifica cada
linha (≤ 400 pontos); os ficheiros exportados levam todos. Cada exportação fica no registo de auditoria
(`project.map_exported`, `track.exported`).
