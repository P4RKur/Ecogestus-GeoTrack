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

## Como está montado [Claude]

- `backend/resources/gesamb-mapas/estilo-geotrack.mjs` — lê o HTML do autor e muda **só o aspeto**: letra
  (DM Sans e Manrope, embutidas), cores, painéis, legenda, filtros, botões, janelas, controlos do mapa e cor dos
  marcadores. Dados, pontos, filtros e exportações ficam exatamente como no original.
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

Publicada à parte da renovação: ramo `gesamb-mapas`, criado a partir do `main` só com a página → juntar ao
`main` → o Coolify publica sozinho. Quando a renovação for para o `main`, a página já lá está.

Depois confirmar em `https://geotrack.ecogestus.com/gesamb-mapas` numa janela anónima e no telemóvel com dados
móveis.

## Entregar à GESAMB [Você]

Enviar o link por email ao contacto da GESAMB, com duas linhas: o que o mapa mostra, a data dos dados e a quem
pedir ajuda.

## Atualizar o mapa [Autor + Claude]

1. O autor envia o HTML novo.
2. Na pasta `backend` (com `npm run build` já feito, para existirem as fontes):
   `node resources/gesamb-mapas/estilo-geotrack.mjs <ficheiro-recebido.html>`
3. Ver em `http://localhost:8001/gesamb-mapas`, correr os testes, commit → `main` → o Coolify publica. O link não
   muda.

Para retirar a página: remover a rota e a pasta `backend/resources/gesamb-mapas/`.
