# M8 — Produção e piloto de campo

> Objetivo: técnicos a usar o GeoTrack no terreno, com rede móvel, sem o PC de desenvolvimento.
> Endereço pretendido para o painel: **`https://ecogestus.com/geotrack/admin`**.
> Estado em 2026-10-01: **decidido** — Hetzner Cloud (4 GB, x86) + Coolify em `geotrack.ecogestus.com`, ~5–6 €/mês.
> O cPanel não serve (sem PostgreSQL de saída nem SSH). **Passos completos: [GUIA-PRODUCAO.md](GUIA-PRODUCAO.md).**

## 0. O que é preciso pôr "na internet"

| Peça | Hoje (desenvolvimento) | Em produção |
|---|---|---|
| Backend Laravel + painel | `php artisan serve` no PC | Servidor com HTTPS |
| Base de dados | PostgreSQL + PostGIS no Docker | PostgreSQL (PostGIS recomendado) |
| Fotografias | disco do PC | armazenamento S3 (quota própria, cópias de segurança) |
| App | APK de debug, túnel USB | APK assinado, aponta para o endereço de produção |
| Mapas | servidores da OpenStreetMap | fornecedor de mosaicos (a OSM não permite uso intensivo) |

## 1. Onde alojar o backend

O `ecogestus.com` está num **alojamento partilhado cPanel** (DNS `dnscpanel.com`, servidor `cpanel94.dnscpanel.com`).

### Opção A — no alojamento atual, em `ecogestus.com/geotrack` (o que foi pedido)

Laravel funciona numa subpasta: a aplicação fica **fora** de `public_html` e `public_html/geotrack` aponta para
`backend/public`. Painel em `/geotrack/admin`, API da app em `/geotrack/api/v1`.

**Só é viável se o plano de alojamento tiver** (verificar no cPanel):

| Requisito | Onde ver no cPanel | Porquê |
|---|---|---|
| PHP **8.2+** com `pdo_pgsql`, `intl`, `gd`, `zip`, `fileinfo` | *Select PHP Version* / *MultiPHP* | Laravel 12 + Filament 4 |
| **PostgreSQL** | *PostgreSQL Databases* | a base de dados usa `jsonb` e funções do Postgres |
| **PostGIS** (extensão) | pedir ao suporte do alojamento | coluna geográfica; **se não houver, adapto o código para funcionar sem** |
| **Terminal / SSH** + Composer | *Terminal* ou *SSH Access* | instalar e atualizar a aplicação |
| **Cron jobs** | *Cron Jobs* | tarefas agendadas e fila (exportações grandes) |
| Tempo de execução ≥ 120 s e upload ≥ 20 MB | *MultiPHP INI Editor* | exportações e fotografias |

| Vantagens | Riscos |
|---|---|
| Sem servidor novo; mesmo domínio; custo quase nulo | Recursos partilhados com o site da empresa (e com outros clientes do alojamento) |
| O endereço fica exatamente `ecogestus.com/geotrack` | Muitos planos partilhados não têm PostgreSQL/PostGIS nem SSH |
| | Um problema no GeoTrack pode afetar o site (e vice-versa); limites de CPU/memória em exportações grandes |

### Opção B — servidor próprio (VPS) em `geotrack.ecogestus.com` (recomendada para o futuro)

Um servidor virtual pequeno, só para o GeoTrack. No cPanel cria-se apenas um registo DNS
(`geotrack` → IP do servidor) e um redirecionamento `ecogestus.com/geotrack` → `geotrack.ecogestus.com/admin`,
para quem escreve o endereço antigo.

| Vantagens | Riscos |
|---|---|
| Controlo total: PostgreSQL + PostGIS, filas, tempos de execução | Custo mensal (≈ 5–15 €/mês, a confirmar com o fornecedor) |
| Não interfere com o site da empresa | Alguém tem de manter o servidor (atualizações de segurança) |
| Cresce com o número de técnicos e registos (ponto 38) | |

**Recomendação:** para o **piloto**, a Opção A serve **se** o cPanel cumprir os requisitos; a app e o painel
ficam iguais nas duas opções, por isso é possível começar em A e mudar para B mais tarde (só muda o endereço
configurado na app). Se o alojamento não tiver PostgreSQL ou SSH, avançar diretamente para B.

## 2. Fotografias (S3)

Mesmo na Opção A, as fotografias não devem ficar no alojamento partilhado (quota de disco).
Estimativa: ~400 KB por foto → 10 000 fotos ≈ 4 GB; 1 milhão ≈ 400 GB.

Fornecedores S3 com região na UE (preços indicativos, a confirmar): Hetzner Object Storage, Backblaze B2,
Scaleway, Wasabi, AWS S3 (Frankfurt). Para o piloto, qualquer um fica em poucos euros por mês.
No código basta mudar `PHOTOS_DISK=s3` e as credenciais — já está preparado.

## 3. Mapas

Trocar os mosaicos da OpenStreetMap por um fornecedor com plano gratuito/pago (ex.: MapTiler, Stadia Maps,
Mapbox). É só o URL dos mosaicos na app e no painel + uma chave de API.

## 4. App Android de produção

1. Criar a **chave de assinatura** da app (guardar em local seguro — sem ela não se consegue publicar atualizações).
2. Compilar em modo *release* com `API_URL=https://ecogestus.com/geotrack` (ou o endereço da Opção B).
3. Retirar o tráfego sem HTTPS (só existe na versão de debug).
4. Distribuição para o piloto:
   - **APK direto** (instalar a partir de um link) — mais simples, atualizações manuais; ou
   - **Google Play, teste interno** — conta de programador (taxa única), atualizações automáticas.

## 5. Alterações no código antes de publicar

| Alteração | Porquê |
|---|---|
| Suporte a subpasta (`/geotrack`) testado (URLs do painel, Livewire, fotos) | Opção A |
| PostGIS opcional (migração sem a coluna geográfica se a extensão não existir) | alojamentos sem PostGIS |
| Confiar no proxy (`nginx` à frente) para detetar HTTPS | links e cookies seguros |
| Exportações grandes em segundo plano (fila + aviso) | limites de tempo em alojamento partilhado |
| Cópias de segurança diárias da base de dados | não perder dados de campo |
| Recuperação de palavra-passe por email (SMTP do domínio) | técnicos esquecem a palavra-passe |
| Aviso de privacidade (dados pessoais HORECA, fotografias) | RGPD |

## 6. Piloto de campo

- **Quem:** 2–3 técnicos, um projeto real (ex.: São Vicente), 3–5 dias.
- **Antes:** contas criadas, app instalada, 15 min de orientação (ponto 39), telemóveis com a otimização
  de bateria desligada para o GeoTrack.
- **O que medir (no painel):** registos/dia, precisão GPS média, % com ajuste manual, fotos por registo,
  tempo até sincronizar, registos recusados/conflitos.
- **O que perguntar aos técnicos:** o que foi lento, confuso ou faltou; uso com sol/luvas; bateria ao fim do dia.
- **Depois:** lista de correções → nova versão → segundo piloto se necessário.

## 7. Decisões pendentes

1. Opção A (subpasta no cPanel) ou B (VPS + subdomínio)?
2. Fornecedor S3 e fornecedor de mapas.
3. Distribuição da app: APK direto ou Google Play?
4. Quem mantém o servidor e recebe alertas.
