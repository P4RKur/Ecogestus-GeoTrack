# API v1 — contrato mobile ↔ servidor

Base: `/api/v1`. Autenticação: `Authorization: Bearer <token>` (Sanctum, um token por dispositivo).
Todos os identificadores expostos são UUIDs gerados no cliente (registos, fotos) ou no servidor (projetos, formulários).

## Autenticação

| Método | Caminho | Corpo | Resposta |
|---|---|---|---|
| POST | `/auth/login` | `email, password, device_name, device_id` | `{ token, user }` — 422 se credenciais inválidas; 10 tentativas/min |
| GET | `/me` | — | `user` |
| POST | `/auth/logout` | — | revoga o token do dispositivo |
| GET | `/ping` | — | teste de conectividade real (sem autenticação) |

Um `401` durante a sincronização **não** deve apagar dados locais: pedir novo login e retomar.

## Ciclo de sincronização

Ordem obrigatória: **push registos → upload fotos → pull**.

Limites por utilizador: 120 pedidos/min em `/sync/pull`, `/sync/push` e `/tracks`; 300/min em `/photos/*`.
Acima disso a resposta é **429**: a app não perde nada e volta a tentar na sincronização seguinte.

### POST `/sync/push`

Até 50 registos por pedido. Cada item é independente (um erro não afeta os outros) e idempotente por `uuid`.

```json
{
  "device_id": "a1b2…",
  "records": [{
    "uuid": "0192f…",                 // gerado no dispositivo (UUID v7)
    "project_uuid": "…",
    "base_version": null,             // null = novo; senão a última `version` recebida do servidor
    "form_version": 1,                // versão do formulário usada no preenchimento
    "status": "complete",             // ou "draft" (não valida obrigatórios)
    "latitude": 16.8864123, "longitude": -24.9885456,
    "gps_accuracy": 4.2, "altitude": 32,
    "location_timestamp": "2026-10-02T10:41:00Z", "location_source": "gps",
    "form_data": { "tipo_local": "via_publica", "separa_vidro": false },
    "client_created_at": "2026-10-02T10:42:00Z",
    "client_updated_at": "2026-10-02T10:42:00Z",
    "deleted": false,
    "photos": [{ "uuid": "…", "position": 0, "is_primary": true, "sha256": "…", "captured_at": "…",
                 "latitude": 16.88, "longitude": -24.98, "width": 1920, "height": 1440 }],
    "deleted_photos": []
  }]
}
```

Resposta — um resultado por item, pela mesma ordem:

| `status` | Significado | Ação do cliente |
|---|---|---|
| `created` | Registo criado; `code` atribuído (ex: `SV-2026-000124`) | guardar `code`, `version`; enviar `photos_to_upload` |
| `updated` | Alteração aplicada | guardar nova `version` |
| `unchanged` | Já estava aplicado (reenvio) | idem |
| `conflict` | Alguém alterou antes; a proposta ficou guardada para o admin decidir | marcar "em revisão"; o próximo pull traz a versão do servidor |
| `rejected` | `reason`: `forbidden`, `project_closed`, `validation` (+`errors`), `unknown_form_version`, `project_mismatch` | manter localmente, mostrar erro, não reenviar em ciclo |

Os resultados aceites trazem também `photo_numbers` (`{uuid da foto: número}`): o número de cada foto no registo,
dado pelo servidor pela hora em que foi tirada e que nunca muda. O código da foto é `code` + `-` + número
(`SV-2026-000124-1`, `-2`…). O pull traz `number` e `code` em cada foto.

Regras: campos ocultos pela lógica condicional e chaves desconhecidas são descartados; o técnico só altera registos
próprios (gestores do projeto e admins alteram todos); projetos arquivados só aceitam registos com
`client_created_at` anterior ao arquivo.

### POST `/photos/{uuid}/file`

`multipart/form-data` com `file` (jpeg/png/webp/heic, ≤15 MB). Os metadados têm de ter chegado antes via push.

| Código | Significado |
|---|---|
| 200 `uploaded` / `unchanged` | guardado (ou já estava, mesmo sha256) — pode libertar-se espaço local |
| 409 `unknown_photo` | fazer push do registo primeiro |
| 422 `checksum_mismatch` | ficheiro diferente do anunciado — voltar a ler o ficheiro local |
| 403 | não é o autor |

### POST `/sync/pull`

```json
{ "cursors": { "<project_uuid>": 1234 }, "known_forms": ["<form_version_uuid>"] }
```

Resposta:

```json
{
  "server_time": "…",
  "projects": [ { "uuid": "…", "name": "…", "status": "active", "open_for_collection": true,
                  "settings": {…}, "form_version_uuid": "…", "my_role": "technician" } ],
  "forms":    [ { "uuid": "…", "project_uuid": "…", "version": 1, "schema": { "sections": [...] } } ],
  "records":  [ { "uuid": "…", "code": "SV-2026-000124", "version": 2, "form_data": {…}, "photos": [...] },
                { "uuid": "…", "deleted": true } ],
  "cursors":  { "<project_uuid>": 1301 },
  "has_more": false
}
```

- `projects` é a lista **completa** de projetos do utilizador: um projeto que deixe de aparecer (removido da equipa,
  arquivado, voltou a rascunho) deve ser retirado do dispositivo — só depois de todos os seus registos locais estarem sincronizados.
- `forms` só inclui versões que o dispositivo ainda não conhece.
- `records` é incremental por projeto; repetir o pull com os `cursors` devolvidos enquanto `has_more` for `true`.
- `projects[].sync_epoch` (inteiro, começa em 0) sobe quando o que o dispositivo deve ter do projeto muda sem que os
  registos mudem: visibilidade da equipa (`technicians_see_all_records`), papel do utilizador, registos movidos para
  outro projeto. Se for diferente do último guardado, o dispositivo **apaga os registos já sincronizados desse
  projeto** (nunca os que tem por enviar, em erro ou em conflito), põe o cursor a 0 e volta a descarregar.
  Clientes antigos ignoram o campo.

Alterações na equipa: quem é removido de um projeto ou passa a Consulta continua a poder enviar registos com
`client_created_at` (e percursos com `started_at`) **anteriores** à alteração; os posteriores são `forbidden`.

### GET `/photos/{uuid}/url?thumb=1`

URL temporário (30 min) para ver uma fotografia de outro técnico do mesmo projeto. Mesma regra do `/sync/pull`:
com "técnicos veem os registos de toda a equipa" desligado, técnicos e leitores só recebem as dos seus registos (403).

## Percursos

### POST `/tracks`

Um percurso **finalizado** (ver [PERCURSOS.md](PERCURSOS.md)), enviado na sincronização depois das fotografias.
Idempotente por `uuid`.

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

| Código | `status` | Significado |
|---|---|---|
| 200 | `created` / `unchanged` | guardado (ou já existia); `stats` = estatísticas calculadas pelo servidor, que substituem as da app |
| 422 | `rejected` (`reason`: `forbidden`, `project_closed`) | fica no telemóvel com o motivo, visível no detalhe do percurso |
| 422 | erros de validação | pontos com coordenadas ou horas inválidas |
