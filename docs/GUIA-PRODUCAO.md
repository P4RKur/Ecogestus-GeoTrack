# Guia de produção — EcoGestus GeoTrack (M8)

Do zero até ao piloto de campo: contas, servidor, publicação, app de produção e testes.

**Resultado final**

| O quê | Endereço |
|---|---|
| Painel de administração | `https://geotrack.ecogestus.com/admin` |
| API da app | `https://geotrack.ecogestus.com/api/v1` |
| Coolify (gestão do servidor) | `https://coolify.ecogestus.com` |
| Site da empresa | `ecogestus.com` — continua no cPanel, **sem alterações** |

**Custo mensal aproximado: 5–6 €** (preços a confirmar nos sites no momento da compra)

| Serviço | Para quê | Custo |
|---|---|---|
| Hetzner Cloud — servidor x86 com 4 GB RAM | Painel, API, base de dados, fotografias | ~4–5 € (inclui IPv4) |
| Hetzner — Backups | Cópia diária do servidor inteiro (7 dias) | ~1 € |
| Coolify | Painel de gestão das aplicações (instalado no servidor) | 0 € |
| Backblaze B2 (até 10 GB) | Cópia diária da base de dados **fora** do servidor | 0 € |
| GitHub (repositório privado) | Código do GeoTrack; o Coolify publica a partir daqui | 0 € |
| Let's Encrypt | Certificados HTTPS (automático no Coolify) | 0 € |
| Conta de email do cPanel | Recuperação de palavras-passe do painel | 0 € (já pago) |
| OpenStreetMap | Mapas (pouco tráfego) — ver §11 | 0 € |

**Tempo:** cerca de 3–4 horas na primeira vez, mais o piloto.

**Quem faz o quê.** Os passos marcados **[Você]** envolvem criar contas, pagamentos ou palavras-passe e têm de ser
feitos por si. Os marcados **[Claude]** posso fazê-los eu, no PC de desenvolvimento, quando me pedir.

> Os nomes dos menus da Hetzner, do Backblaze e do Coolify podem variar ligeiramente consoante a versão do site.

---

## 0. Antes de começar: onde guardar os segredos

Durante o guia vão ser criadas várias palavras-passe e chaves. Guarde-as **todas** num gestor de palavras-passe
(ex.: Bitwarden, 1Password, ou o da empresa) — **nunca** em ficheiros no Git, emails ou mensagens.

| Segredo | Criado no passo |
|---|---|
| Conta Hetzner (+ 2FA) | 2 |
| Chave SSH do servidor (ficheiro no PC) | 1 |
| Conta GitHub (+ 2FA) | 3 |
| Conta de administrador do Coolify | 6 |
| Conta Backblaze + chave de aplicação B2 | 7 |
| Palavra-passe do email `geotrack@ecogestus.com` | 8 |
| `APP_KEY` e `DB_PASSWORD` do GeoTrack | 9 |
| A sua conta de administrador do GeoTrack | 10 |
| Chave de assinatura da app Android (ficheiro `.jks` + palavras-passe) | 12 |

> ⚠️ A **chave de assinatura da app** (passo 12) é a mais crítica: se se perder, não é possível publicar
> atualizações da app sem os técnicos a desinstalarem. Guarde o ficheiro em dois sítios seguros.

---

## 1. Chave SSH no PC [Você]

A chave SSH permite entrar no servidor sem palavra-passe (mais seguro). No PC, abra o **PowerShell**:

```powershell
ssh-keygen -t ed25519 -C "geotrack-servidor"
```

- Carregue Enter para aceitar o local (`C:\Users\<você>\.ssh\id_ed25519`).
- Escreva uma frase-passe (guarde-a no gestor).
- Mostre a chave **pública**, para colar na Hetzner no passo 2:

```powershell
Get-Content $env:USERPROFILE\.ssh\id_ed25519.pub
```

A linha começa por `ssh-ed25519`. O ficheiro **sem** `.pub` é privado: nunca o partilhe.

---

## 2. Servidor na Hetzner [Você]

1. Crie a conta em **hetzner.com/cloud** (pede identificação e um método de pagamento). Ative a
   autenticação de dois fatores (2FA) na conta.
2. Na **Cloud Console**: *New project* → `EcoGestus`.
3. *Add Server* com estas opções:

| Opção | Escolha | Porquê |
|---|---|---|
| Location | **Nuremberg** ou **Falkenstein** (Alemanha) | UE (RGPD), perto de Portugal |
| Image | **Ubuntu 24.04** | Suportado pelo Coolify |
| Type | **Shared vCPU · x86 (Intel/AMD)**, o mais pequeno com **4 GB RAM** | ⚠️ **Não escolher Arm**: a imagem PostGIS não tem versão Arm |
| Networking | IPv4 **e** IPv6 | O IPv4 é necessário para o cPanel apontar o domínio |
| SSH keys | *Add SSH key* → cole a linha `ssh-ed25519 …` do passo 1 | |
| Backups | **Ativar** | Cópia diária do servidor inteiro (+~20 % do preço) |
| Name | `ecogestus-01` | |

As restantes opções do mesmo ecrã:

| Opção | O que é | O que fazer |
|---|---|---|
| Volumes | Discos extra, pagos à parte (~0,05 €/GB/mês) | **Deixar vazio.** Os 40 GB do servidor chegam. Os volumes não entram nos Backups da Hetzner; se faltar espaço para fotografias, usar o Object Storage (§14) |
| Firewalls | Regras de quem pode ligar ao servidor | **Criar aqui** em *Create Firewall*, com as regras da tabela *Firewall* abaixo. Fica ativa desde o primeiro minuto |
| Placement groups | Espalhar vários servidores por máquinas físicas diferentes | **Deixar vazio.** Só serve com 2 ou mais servidores |
| Labels | Etiquetas para organizar (chave = valor) | Opcional: `app=geotrack`, `ambiente=producao` |
| Cloud config | Script que corre no primeiro arranque (cloud-init) | **Deixar vazio.** A preparação é feita nos passos 5 e 6, por SSH |

4. *Create & Buy now*. Anote o **endereço IPv4** do servidor (ex.: `203.0.113.10`).

### Firewall

*Firewalls* → *Create Firewall* → `web`, com estas regras de entrada (*Inbound*):

| Porta | Para quê | Quando fechar |
|---|---|---|
| 22 (TCP) | SSH | Nunca (ou limitar ao IP da empresa) |
| 80 (TCP) | HTTP (certificados e redireção para HTTPS) | Nunca |
| 443 (TCP) | HTTPS | Nunca |
| 8000 (TCP) | Coolify, só durante a instalação | **Passo 6, depois de configurar o domínio do Coolify** |

Aplique o firewall ao servidor `ecogestus-01` (*Apply to resources*).

> ℹ️ A Hetzner bloqueia o envio de email pelas portas 25 e 465 em contas novas. Por isso o GeoTrack usa a
> porta **587** (passo 8), que funciona sem pedir nada.

---

## 3. Código no GitHub [Você + Claude]

O Coolify publica o GeoTrack a partir de um repositório Git.

1. **[Você]** Crie uma conta em **github.com** (de preferência com o email da empresa) e ative o 2FA.
   Se a EcoGestus quiser várias pessoas com acesso, crie uma *Organization* gratuita `ecogestus`.
2. **[Você]** *New repository* → nome `geotrack`, **Private**, sem README nem .gitignore.
3. **[Claude]** Envio o código para o repositório (precisa da sua autorização e de iniciar sessão no GitHub no PC):

```bash
git remote add origin https://github.com/<conta-ou-organizacao>/geotrack.git
```
```bash
git push -u origin main
```

O que **não** vai para o GitHub (ficheiros ignorados): `.env`, palavras-passe, a chave de assinatura da app
(`*.jks`, `key.properties`) e as dependências.

---

## 4. Domínios no cPanel [Você]

No cPanel do `ecogestus.com` → **Zone Editor** → *Manage* em `ecogestus.com` → *Add Record*:

| Tipo | Nome | Valor | TTL |
|---|---|---|---|
| A | `geotrack` | IPv4 do servidor (passo 2) | 300 |
| A | `coolify` | IPv4 do servidor | 300 |

Não altere os outros registos (site, email): continuam como estão.

Confirme no PowerShell (pode demorar alguns minutos a propagar):

```powershell
nslookup geotrack.ecogestus.com
```

Tem de devolver o IPv4 do servidor.

> **Para ferramentas futuras:** cada nova ferramenta precisa só de mais um registo A (ex.: `inventario` → mesmo
> IP). Em alternativa, um registo `*` (wildcard) cobre todas de uma vez.

---

## 5. Primeiro acesso ao servidor [Você]

No PowerShell:

```powershell
ssh root@<IPv4-do-servidor>
```

Responda `yes` à primeira pergunta e escreva a frase-passe da chave. Depois, já no servidor:

```bash
apt update && apt upgrade -y
```
```bash
apt install -y unattended-upgrades && dpkg-reconfigure -plow unattended-upgrades
```

(Responda **Yes**: o servidor passa a instalar sozinho as atualizações de segurança.)

```bash
timedatectl set-timezone Europe/Lisbon
```

---

## 6. Instalar o Coolify [Você]

Ainda no servidor (SSH):

```bash
curl -fsSL https://cdn.coollabs.io/coolify/install.sh | bash
```

Demora 2–5 minutos. No fim mostra um endereço `http://<IPv4>:8000`.

1. Abra esse endereço no browser e crie a **conta de administrador do Coolify** (email + palavra-passe forte;
   guarde no gestor). Esta conta controla o servidor inteiro.
2. No assistente inicial escolha **Localhost** (o próprio servidor) como servidor de aplicações.
3. *Settings* → *Instance Domain* (ou *Configuration* → *URL*): `https://coolify.ecogestus.com` → *Save*.
   Em poucos minutos o Coolify fica em `https://coolify.ecogestus.com` com certificado HTTPS.
4. Confirme que entra por `https://coolify.ecogestus.com`. Depois, na **firewall da Hetzner**, apague a
   regra da porta **8000**.
5. *Settings* → ative **2FA** na sua conta do Coolify.

---

## 7. Armazenamento externo das cópias de segurança (Backblaze B2) [Você]

As cópias de segurança da Hetzner estão no mesmo fornecedor do servidor. Uma cópia diária da base de dados
num fornecedor diferente protege contra o pior caso (conta bloqueada, erro grave).

1. Crie a conta em **backblaze.com** → *B2 Cloud Storage*. **No registo, escolha a região "EU Central"**
   (a região não se muda depois). O plano gratuito (10 GB) não pede cartão.
2. *Buckets* → *Create a Bucket*:
   - Nome: `ecogestus-geotrack-backups` (tem de ser único no Backblaze; acrescente algo se já existir)
   - Files: **Private**
   - Encryption: **Enable** (SSE-B2)
3. No bucket → *Lifecycle Settings* → **Keep only the last version of the file**.
4. *Application Keys* → *Add a New Application Key*:
   - Nome: `geotrack-backups`
   - Allow access to bucket: **só** `ecogestus-geotrack-backups`
   - Type of access: **Read and Write**
5. Anote (só aparece uma vez): **keyID**, **applicationKey** e o **Endpoint** do bucket
   (ex.: `s3.eu-central-003.backblazeb2.com`). A região é a parte do meio do endpoint (`eu-central-003`).

---

## 8. Email para recuperar palavras-passe [Você] (pode ficar para depois)

No cPanel → **Email Accounts** → *Create*: `geotrack@ecogestus.com`, palavra-passe forte (gestor).
Em *Connect Devices* veja o **servidor de saída (SMTP)**, normalmente `mail.ecogestus.com`.

O GeoTrack usa a porta **587** (STARTTLS). Sem este passo o painel funciona na mesma; só o
"Esqueceu-se da palavra-passe?" não envia emails.

---

## 9. Publicar o GeoTrack no Coolify [Você, com a minha ajuda]

### 9.1 Ligar o GitHub

No Coolify → *Sources* (ou *Git Sources*) → *+ Add* → **GitHub App** → siga o assistente e instale a app
**apenas no repositório `geotrack`**.

### 9.2 Criar a aplicação

*Projects* → *+ Add* → `EcoGestus` → ambiente `production` → *+ New Resource* →
**Private Repository (with GitHub App)** → escolha `geotrack`, ramo `main`, e:

| Campo | Valor |
|---|---|
| Build Pack | **Docker Compose** |
| Base Directory | `/backend` |
| Docker Compose Location | `/docker-compose.prod.yml` |

*Continue*. O Coolify lê o ficheiro e mostra os serviços **app**, **worker**, **scheduler** e **db**.

### 9.3 Domínio

No serviço **app** → *Domains*: `https://geotrack.ecogestus.com:8080`
(o `:8080` é a porta **interna** da aplicação; o endereço público fica sem porta, em HTTPS).

Deixe os outros serviços **sem** domínio (não devem ser acessíveis da internet).

### 9.4 Variáveis de ambiente

Separador **Environment Variables**. Gere os dois segredos do GeoTrack **[Claude]** — no PC de desenvolvimento:

```bash
php artisan key:generate --show
```
```bash
php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
```

O primeiro é o `APP_KEY`, o segundo o `DB_PASSWORD`. Preencha (marque como *Secret* os sensíveis):

| Variável | Valor |
|---|---|
| `APP_KEY` | `base64:…` (comando acima) |
| `APP_URL` | `https://geotrack.ecogestus.com` |
| `DB_PASSWORD` | o segundo valor gerado |
| `BACKUP_S3_BUCKET` | `ecogestus-geotrack-backups` |
| `BACKUP_S3_KEY` | keyID do passo 7 |
| `BACKUP_S3_SECRET` | applicationKey do passo 7 |
| `BACKUP_S3_REGION` | ex.: `eu-central-003` |
| `BACKUP_S3_ENDPOINT` | `https://` + endpoint do passo 7 |
| `MAIL_MAILER` | `smtp` (ou `log` se ainda não fez o passo 8) |
| `MAIL_HOST` | ex.: `mail.ecogestus.com` |
| `MAIL_USERNAME` | `geotrack@ecogestus.com` |
| `MAIL_PASSWORD` | palavra-passe do email |

> ⚠️ **Nunca mude o `APP_KEY` nem o `DB_PASSWORD` depois do primeiro arranque.** O `APP_KEY` cifra sessões e
> tokens da app; o `DB_PASSWORD` fica gravado na base de dados quando ela é criada.

### 9.5 Primeiro arranque

*Deploy*. Acompanhe em *Logs*/*Deployments*: a primeira construção demora 5–10 minutos. No fim, os 4 serviços
ficam *Running (healthy)*. O serviço **app** aplica sozinho as migrações (cria as tabelas, vazias).

Abra `https://geotrack.ecogestus.com/admin` — deve aparecer o ecrã de login do GeoTrack (ainda sem contas).

### 9.6 Publicação automática

*Configuration* → *General*/*Advanced* → ative **Auto Deploy**: cada `git push` para `main` publica a nova versão.

---

## 10. A sua conta de administrador [Você]

Base de dados vazia: sem projetos, registos, percursos nem técnicos. Crie só a sua conta.

No Coolify → aplicação GeoTrack → serviço **app** → **Terminal** → *Connect*:

```bash
php artisan geotrack:create-admin carlos.neto@ecogestus.com "Carlos Neto"
```

Pede a palavra-passe duas vezes (mínimo 12 caracteres; não aparece enquanto escreve, nem fica gravada em lado
nenhum). Entre em `https://geotrack.ecogestus.com/admin`.

A partir do painel cria tudo o resto: **Equipa** (técnicos e outros administradores) e **Projetos** (formulário,
equipa, ativação).

---

## 11. Verificar as cópias de segurança [Você]

No mesmo terminal do serviço **app**:

```bash
php artisan geotrack:backup-db
```

Deve responder `Cópia guardada: db/geotrack-AAAA-MM-DD-HHMMSS.dump`. Confirme no Backblaze (*Browse Files*) que o
ficheiro está lá. A partir daqui corre sozinha **todos os dias às 03:15 UTC** (04:15 em Lisboa no verão) e mantém as últimas 30.

Resumo da proteção:

| Cópia | Onde | Frequência | Guarda |
|---|---|---|---|
| Servidor inteiro (base de dados + fotografias + configuração) | Hetzner Backups | Diária | 7 dias |
| Base de dados | Backblaze B2 (outro fornecedor) | Diária às 03:15 UTC | 30 cópias |

**Mapas:** os mapas usam o OpenStreetMap, que tolera pouco tráfego (uma equipa pequena). Se a equipa crescer,
crie uma conta gratuita na **MapTiler** (100 000 mosaicos/mês) e defina no Coolify
`MAP_TILES_URL=https://api.maptiler.com/maps/streets-v2/256/{z}/{x}/{y}.png?key=<chave>` e
`MAP_TILES_ATTRIBUTION=© MapTiler © OpenStreetMap` (e a mesma URL na app, passo 12).

---

## 12. App Android de produção [Você + Claude]

### 12.1 Chave de assinatura (uma única vez) [Você]

No PowerShell (o `keytool` vem com o Android Studio):

```powershell
New-Item -ItemType Directory -Force C:\mobile\keys
```
```powershell
& "C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe" -genkey -v -keystore C:\mobile\keys\geotrack-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias geotrack
```

Responda às perguntas (nome: EcoGestus; organização: EcoGestus; país: PT) e escolha a palavra-passe.
**Guarde a palavra-passe no gestor e uma cópia do ficheiro `.jks` fora do PC** (ex.: no gestor de palavras-passe,
como anexo).

Crie o ficheiro `mobile/android/key.properties` (já está no `.gitignore`, nunca vai para o GitHub):

```properties
storeFile=C:/mobile/keys/geotrack-release.jks
storePassword=<palavra-passe>
keyAlias=geotrack
keyPassword=<palavra-passe>
```

### 12.2 Compilar [Claude]

```bash
flutter build apk --release --dart-define=API_URL=https://geotrack.ecogestus.com
```

O ficheiro fica em `mobile/build/app/outputs/flutter-apk/app-release.apk` (~70 MB: serve para qualquer telemóvel Android).

### 12.3 Instalar nos telemóveis [Você]

- **Telemóvel de desenvolvimento (Galaxy A16):** desinstale primeiro a app de desenvolvimento (tem outra
  assinatura; os dados de teste perdem-se). Depois instale a de produção.
- **Telemóveis dos técnicos:** envie o `.apk` por um link do Google Drive/OneDrive da empresa. No telemóvel:
  abrir o link → *Transferir* → *Instalar* → autorizar "Instalar apps desconhecidas" para o browser/Drive.
- Em cada telemóvel, depois de instalar:
  - Definições → Aplicações → GeoTrack → **Bateria → Sem restrições** (os percursos continuam com o ecrã bloqueado);
  - Localização → **Permitir sempre** e precisão exata.

### 12.4 Atualizações da app

1. **[Claude]** Subo a versão em `mobile/pubspec.yaml` (ex.: `version: 1.0.1+2`) e compilo com a **mesma chave**.
2. **[Você]** Envia o novo `.apk` pelo mesmo canal; os técnicos instalam por cima (os dados ficam).

---

## 13. Fase de testes (piloto) [Você + técnicos]

### 13.1 Ensaio no escritório (antes do terreno)

| # | Teste | Resultado esperado |
|---|---|---|
| 1 | Login no painel; "Esqueceu-se da palavra-passe?" | Entra; o email de recuperação chega (passo 8) |
| 2 | Criar 1–2 técnicos em **Equipa** | Contas ativas |
| 3 | Criar o projeto (ex.: São Vicente — Ecopontos), formulário, equipa, **Ativar** | Formulário bloqueado, versão 1 |
| 4 | Login na app de produção com um técnico | Vê só os projetos da sua equipa |
| 5 | Registo completo com Wi-Fi | Aparece no painel com fotografia, mapa e código `SV-2026-000001` |
| 6 | **Modo de avião**: 3 registos e 1 percurso curto; depois desligar o modo de avião | Tudo sincroniza sozinho, sem duplicados |
| 7 | Percurso de 10 min com uma paragem de 2 min, ecrã bloqueado | Rota, setas e paragem certas no painel |
| 8 | Exportações: Excel, CSV, GeoJSON; Mapa → KMZ | Ficheiros abrem no Excel e no Google Earth |
| 9 | Editar uma resposta no painel | A alteração chega à app na sincronização seguinte |
| 10 | `php artisan geotrack:backup-db` e ver no Backblaze | Cópia nova no bucket |

### 13.2 Piloto de campo

- **Quem:** 2–3 técnicos, um projeto real, 3–5 dias.
- **Antes:** contas criadas, app instalada, bateria sem restrições, 15 min de orientação.
- **No painel, medir:** registos/dia, precisão GPS média, registos com ajuste manual da localização, fotos por
  registo, registos recusados ou em conflito.
- **Perguntar aos técnicos:** o que foi lento, confuso ou faltou; uso ao sol; bateria ao fim do dia.
- **Depois:** lista de correções → nova versão (passos 9.6 e 12.4).

---

## 14. Manutenção

| Tarefa | Como | Frequência |
|---|---|---|
| Nova versão do GeoTrack (servidor) | `git push` → o Coolify publica sozinho (9.6) | Quando houver |
| Atualizações de segurança do Ubuntu | Automáticas (passo 5) | — |
| Atualizar o Coolify | Coolify → aviso *Upgrade* → um clique | Mensal |
| Ver espaço em disco | Coolify → *Servers* → *localhost* → métricas | Mensal |
| Confirmar cópias no Backblaze | Ver o ficheiro do dia em *Browse Files* | Mensal |
| Ensaio de restauro | `geotrack:restore-db` num servidor de teste ou no PC (§15) | Semestral |

**Quando crescer:**

| Sinal | Ação | Custo extra |
|---|---|---|
| Disco > 70 % (fotografias) | Passar as fotografias para o Hetzner Object Storage (`PHOTOS_DISK=s3`; o código já suporta) | ~+5 €/mês |
| Painel lento ou mais ferramentas | Hetzner → *Rescale* para 8 GB RAM (poucos minutos) | ~+5–8 €/mês |
| Muitos técnicos | Google Play (teste interno), atualizações automáticas | 25 $ uma vez |

**Novas ferramentas no mesmo servidor:** no Coolify, *+ New Resource* no projeto `EcoGestus`, um registo A no
cPanel (`nome` → IP) e o domínio `https://nome.ecogestus.com`. Cada ferramenta tem a sua base de dados.

---

## 15. Restaurar uma cópia da base de dados (em caso de necessidade)

No Coolify → serviço **app** → *Terminal*:

```bash
php artisan geotrack:restore-db
```

Mostra as cópias disponíveis no Backblaze. Para restaurar uma:

```bash
php artisan geotrack:restore-db db/geotrack-AAAA-MM-DD-HHMMSS.dump
```

Pede para escrever `restaurar` (substitui **todos** os dados atuais pelos da cópia). No fim, reinicie os serviços
**worker** e **scheduler** no Coolify.

Para recuperar também as **fotografias**, use o restauro de um *Backup* da Hetzner (servidor inteiro), em
*Servers* → `ecogestus-01` → *Backups*.

---

## 16. Problemas comuns

| Sintoma | Causa provável | Solução |
|---|---|---|
| `geotrack.ecogestus.com` não abre | DNS ainda não propagou, ou registo A errado | `nslookup` (passo 4); esperar até 1 h |
| Aviso de certificado no browser | O Let's Encrypt ainda não emitiu | Esperar 2–5 min depois do primeiro deploy; portas 80/443 abertas |
| Erro 500 no painel | Variável em falta ou `APP_KEY` errado | Coolify → *Logs* do serviço **app** |
| App: "sem ligação ao servidor" | APK compilado sem `API_URL` de produção | Recompilar (12.2) |
| App não instala por cima | Assinatura diferente (debug vs produção) | Desinstalar e instalar (12.3) |
| Percurso para com o ecrã bloqueado | Otimização de bateria | Bateria → Sem restrições (12.3) |
| Email de recuperação não chega | `MAIL_*` errados ou porta 465 | Usar a porta 587; ver *Logs* do serviço **app** |
| Cópia de segurança falha | Chave B2 sem acesso ao bucket | Rever passo 7.4 e as variáveis `BACKUP_S3_*` |

---

*Ficheiros do projeto usados neste guia:* `backend/Dockerfile`, `backend/docker-compose.prod.yml`,
comandos `geotrack:create-admin`, `geotrack:backup-db` e `geotrack:restore-db` (`backend/routes/console.php`),
`mobile/android/app/build.gradle.kts` (assinatura) e `mobile/lib/core/config.dart` (`API_URL`, `TILES_URL`).
