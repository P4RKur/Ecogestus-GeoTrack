# Página dos mapas da GESAMB — `geotrack.ecogestus.com/gesamb-mapas`

Página pública com o mapa de caracterização dos contentores (Évora, Montemor-o-Novo e Vendas Novas), feito por
fora em HTML e adaptado à identidade visual do GeoTrack. Não acrescenta funcionalidades ao GeoTrack: só mostra o
ficheiro. **[Você]** = ação sua; **[Claude]** = trabalho no código; **[Autor]** = quem faz o mapa.

## Decisões tomadas

| Pergunta | Decisão |
|----------|---------|
| Quem pode ver? | Qualquer pessoa com o link, **sem palavra-passe** |
| Aparece no Google? | Não: `noindex` na página e no cabeçalho `X-Robots-Tag` |
| Que dados tem? | Inventário de contentores da GESAMB (morada, código, tipos). Sem dados pessoais |
| Quantos mapas? | Uma página com 5 zonas em separadores (como o ficheiro do autor) |
| Cores dos ecopontos | Completo = verde GeoTrack `#0D806B`; incompleto = vermelho `#C44F48`. As fatias P/E/V mantêm azul/amarelo/verde |
| Zona industrial (16 dez) | **Sem filtros da zona industrial**: a secção sai da legenda e já não se pede ao OpenStreetMap |
| Estabelecimentos (16 dez) | Só com o botão **"Carregar estabelecimentos"** no painel; ao abrir a página não há pedidos ao OpenStreetMap |
| Filtros entre zonas (16 dez) | **Partilhados**: o que se escolhe numa zona (tipos de contentor, raio dos ecopontos, categorias e mapa de calor dos estabelecimentos, estabelecimentos carregados) aplica-se às outras ao mudar de separador. Só nesta visita: ao recarregar volta ao início. A divisão Malagueira / Horta das Figueiras fica só nessa zona |

## Como está montado [Claude]

- `backend/resources/gesamb-mapas/estilo-geotrack.mjs` — lê o HTML do autor e muda **só o aspeto**: letra
  (DM Sans e Manrope, embutidas), cores, painéis, legenda, filtros, botões, janelas, controlos do mapa e cor dos
  marcadores. Dados, pontos e exportações ficam como no original; nos filtros, os três pedidos da tabela acima
  (zona industrial, botão dos estabelecimentos, filtros partilhados).
  Arrumação "mapa amplo" (pedida pela chefia): cabeçalho numa só linha; "Legenda e filtros" e "Estabelecimentos"
  abrem e fecham por botões em cima do mapa (fechados ao abrir); o resumo da zona fica no topo da legenda;
  "Exportar" e "Ecrã inteiro" (esconde também o cabeçalho; Esc volta) à direita; zoom em baixo, à direita. Se o autor mudar a estrutura
  do ficheiro, o script para com um erro em vez de gerar um mapa partido.
- `backend/resources/gesamb-mapas/index.html` — o resultado, servido pela rota (fora da pasta pública).
- Rota `GET /gesamb-mapas` em `backend/routes/web.php`: sem login, `noindex`, `no-cache` (a GESAMB vê sempre a
  versão mais recente; sem alterações o servidor responde 304 e não volta a enviar os ~2,2 MB).
- Teste: `backend/tests/Feature/GesambMapasTest.php`.

O mapa usa serviços externos, como no original: mapas de fundo da Esri e a lista de estabelecimentos do
OpenStreetMap (servidores Overpass públicos, que às vezes demoram ou falham; o próprio mapa tenta outros e mostra
o estado no painel "Estabelecimentos").

## Testar neste PC [Você]

Com o servidor local a correr, abrir `http://localhost:8001/gesamb-mapas` e confirmar que as 5 zonas, a legenda,
os filtros, o painel dos estabelecimentos e "Exportar imagem" funcionam como no ficheiro original, também no
telemóvel (ou no emulador: `http://10.0.2.2:8001/gesamb-mapas`).

## Publicar [Você + Claude]

A renovação já está no `main`: commit → `main` → o Coolify publica sozinho.

Depois confirmar em `https://geotrack.ecogestus.com/gesamb-mapas` numa janela anónima e no telemóvel com dados
móveis.

## Entregar à GESAMB [Você]

Enviar o link por email ao contacto da GESAMB, com duas linhas: o que o mapa mostra, a data dos dados e a quem
pedir ajuda.

## Atualizar o mapa [Autor + Claude]

1. O autor envia o HTML novo. O atual está em `Documents\documentos_temp\Ecogestus\GESAMB\mapas\mapa_ecopontos_Evora_5_zonas.html`.
2. Na pasta `backend` (com `npm run build` já feito, para existirem as fontes):
   `node resources/gesamb-mapas/estilo-geotrack.mjs <ficheiro-recebido.html>`
3. Ver em `http://localhost:8001/gesamb-mapas`, correr os testes, commit → `main` → o Coolify publica. O link não
   muda.

Para retirar a página: remover a rota e a pasta `backend/resources/gesamb-mapas/`.
