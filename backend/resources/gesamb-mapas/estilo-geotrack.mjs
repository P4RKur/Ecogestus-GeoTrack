// Aplica a identidade visual do GeoTrack ao mapa da GESAMB feito por fora (HTML único com 5 zonas).
// Só muda o aspeto (cores, letra, painéis, botões, marcadores) e a arrumação para o mapa ficar amplo
// (cabeçalho numa linha, painéis que abrem por botões, ecrã inteiro). Pedidos da GESAMB: sem filtros da zona
// industrial, estabelecimentos só com o botão "Carregar estabelecimentos" e filtros partilhados pelas 5 zonas.
//
// Uso (na pasta backend, depois de `npm run build` para existirem as fontes em public/build):
//   node resources/gesamb-mapas/estilo-geotrack.mjs <ficheiro-recebido.html>
// Escreve resources/gesamb-mapas/index.html, que a rota /gesamb-mapas serve.
// Se o autor mudar a estrutura do ficheiro, o script para com um erro em vez de gerar um mapa partido.

import { readFileSync, writeFileSync, readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const backend = join(here, '..', '..');
const input = process.argv[2];
if (!input) throw new Error('Indique o ficheiro HTML recebido.');

// ---------------------------------------------------------------- utilitários

function replaceOnce(text, from, to, what) {
    const n = text.split(from).length - 1;
    if (n !== 1) throw new Error(`Esperava 1 ocorrência de ${what}, encontrei ${n}.`);
    return text.replace(from, () => to);
}

function replaceAll(text, from, to) {
    return text.split(from).join(to);
}

function font(prefix) {
    const dir = join(backend, 'public', 'build', 'assets');
    const file = readdirSync(dir).find((f) => f.startsWith(prefix) && f.endsWith('.woff2'));
    if (!file) throw new Error(`Fonte ${prefix} não encontrada em public/build/assets (correr npm run build).`);
    return readFileSync(join(dir, file)).toString('base64');
}

// Fontes do painel, embutidas uma só vez na página; cada zona recebe-as ao abrir (ver load() abaixo).
const FONTS = `@font-face{font-family:'DM Sans';font-style:normal;font-weight:100 1000;font-display:swap;src:url(data:font/woff2;base64,${font('dm-sans-latin-wght-normal-')}) format('woff2')}
@font-face{font-family:'Manrope';font-style:normal;font-weight:200 800;font-display:swap;src:url(data:font/woff2;base64,${font('manrope-latin-wght-normal-')}) format('woff2')}`;

const SANS = `'DM Sans',system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif`;
const DISPLAY = `'Manrope','DM Sans',system-ui,sans-serif`;

// Paleta do GeoTrack (figma/src/index.css e AdminPanelProvider).
const GT = {
    ink: '#172521', muted: '#6d7b77', faint: '#8a9793', line: '#dfe7e3', soft: '#f4f7f5', canvas: '#f7f9f8',
    green: '#0d806b', greenDark: '#075f51', pale: '#e6f3ef', red: '#c44f48', dark: '#102b26',
};

const LOGO = `<svg class="gt-logo" xmlns="http://www.w3.org/2000/svg" viewBox="260 176 504 690" aria-hidden="true"><path d="M512 842C512 842 276 594 276 428a236 236 0 1 1 472 0c0 166-236 414-236 414Z" fill="#1B6B4A"/><g transform="translate(-13 13)"><path d="M418 512c0-118 78-196 214-204 0 136-82 214-200 214l-14-10Z" fill="#fff"/><path d="M426 516c52-58 104-104 170-156" stroke="#1B6B4A" stroke-width="18" stroke-linecap="round" fill="none"/></g></svg>`;

// ---------------------------------------------------------------- cada zona (mapa Leaflet)

const ZONE_CSS = `
/*__GT_FONTS__*/
html,body{font-family:${SANS};color:${GT.ink};-webkit-font-smoothing:antialiased}
.leaflet-container{font-family:${SANS};background:#e9efec}
.panel{background:rgba(255,255,255,.97);border:1px solid ${GT.line};border-radius:14px;box-shadow:0 10px 28px rgba(23,37,33,.12),0 1px 2px rgba(23,37,33,.06)}
#title{padding:10px 16px}
#title h1{font-family:${DISPLAY};font-size:16px;font-weight:800;letter-spacing:-.01em;color:${GT.ink}}
#title p{color:${GT.muted};font-size:12px;line-height:1.45}
#legend{max-height:calc(100vh - 160px)}
#legend,#poi{padding:14px 14px 12px;scrollbar-width:thin;scrollbar-color:${GT.line} transparent}
#legend h2,#poi h2{font-family:${DISPLAY};font-size:11px;font-weight:800;letter-spacing:.08em;color:${GT.greenDark};margin:14px 0 6px}
#legend h2:first-of-type,#poi h2:first-child{margin-top:0}
.row{padding:4px 6px;margin:0 -6px;border-radius:9px;gap:9px}
label.row:hover{background:${GT.soft}}
.row .txt{color:${GT.ink}}
.row .txt small{color:${GT.muted};font-size:11px;margin-top:1px}
.row .cnt{background:${GT.soft};border:1px solid ${GT.line};border-radius:999px;padding:0 8px;font-size:11px;font-weight:600;line-height:18px;color:${GT.muted}}
.row .cnt:empty{display:none}
.row.sub{color:${GT.ink}}
.row.sub .txt{color:#3a4744}
input[type=checkbox],input[type=radio],input[type=range]{accent-color:${GT.green}}
input[type=checkbox],input[type=radio]{width:15px;height:15px;cursor:pointer}
.sep{background:${GT.line};margin:12px 0}
.zst,.xrow,.nt,#poiStatus{color:${GT.muted}}
.xrow{color:#3a4744}
.swatch{border-radius:5px;border-color:rgba(23,37,33,.18)}
select,input[type=number],input[type=file]{font:inherit;font-size:12px;color:${GT.ink}}
select,input[type=number]{border:1px solid ${GT.line};border-radius:8px;padding:4px 6px;background:#fff}
select:focus,input:focus-visible,button:focus-visible{outline:2px solid ${GT.green};outline-offset:1px}
#legend button,#poi button,.zst button,.xbtn,#expModal .ft button{font:inherit;font-size:12px;font-weight:600;color:${GT.ink};background:#fff;border:1px solid ${GT.line};border-radius:9px;padding:6px 10px;cursor:pointer;transition:border-color .15s,background .15s}
#legend button:hover,#poi button:hover,.zst button:hover,.xbtn:hover{border-color:${GT.green};background:${GT.pale};color:${GT.greenDark}}
#expBtn,#toggle{font:inherit;font-size:12.5px;font-weight:600;color:${GT.ink};padding:8px 14px;transition:border-color .15s}
#expBtn:hover,#toggle:hover{background:#fff;border-color:${GT.green};color:${GT.greenDark}}
#poi table,.indtab table{font-variant-numeric:tabular-nums}
#poi td,#poi th,.indtab th,.indtab td{border-bottom-color:${GT.line}}
#poi th,.indtab th{color:${GT.muted};font-weight:600}
#poi .note{color:${GT.muted}}
.pin svg{filter:drop-shadow(0 2px 3px rgba(23,37,33,.35))}
.ind b{font-family:${SANS};font-weight:700;color:${GT.ink};border-color:${GT.ink};border-radius:999px}
.leaflet-popup-content-wrapper{border-radius:14px;box-shadow:0 12px 32px rgba(23,37,33,.2)}
.leaflet-popup-content{margin:12px 14px}
.leaflet-popup-tip{box-shadow:0 6px 16px rgba(23,37,33,.15)}
.leaflet-container a.leaflet-popup-close-button{color:${GT.muted};top:4px;right:4px}
.pop{font-size:12.5px;color:${GT.ink}}
.pop h3{font-family:${DISPLAY};font-size:14px;font-weight:800;margin:2px 0 4px}
.pop .tag{border-radius:999px;padding:2px 9px;font-size:10.5px;letter-spacing:.02em}
.pop td{padding:2px 10px 2px 0}
.pop .miss{color:${GT.red}}
.pop .ref{color:${GT.faint}}
.leaflet-bar{border:1px solid ${GT.line}!important;border-radius:12px;box-shadow:0 6px 18px rgba(23,37,33,.12)!important;overflow:hidden}
.leaflet-bar a{width:34px;height:34px;line-height:34px;color:${GT.ink};border-bottom-color:${GT.line}}
.leaflet-bar a:hover{background:${GT.pale};color:${GT.greenDark}}
.leaflet-touch .leaflet-bar a:first-child,.leaflet-touch .leaflet-bar a:last-child{border-radius:0}
.leaflet-control-layers{border:1px solid ${GT.line}!important;border-radius:12px;box-shadow:0 6px 18px rgba(23,37,33,.12)!important;font-family:${SANS};color:${GT.ink}}
.leaflet-control-layers-toggle,.leaflet-retina .leaflet-control-layers-toggle{width:36px;height:36px;background-size:20px 20px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23172521' stroke-width='1.8' stroke-linejoin='round' stroke-linecap='round'%3E%3Cpath d='M12 3 2 8.5l10 5.5 10-5.5L12 3Z'/%3E%3Cpath d='m2 13.5 10 5.5 10-5.5'/%3E%3C/svg%3E")}
.leaflet-control-layers-expanded{padding:10px 14px 10px 10px}
.leaflet-control-layers label{padding:2px 0}
.leaflet-control-scale-line{border-color:${GT.ink};color:${GT.ink};background:rgba(255,255,255,.85);font-family:${SANS}}
.leaflet-control-attribution{font-family:${SANS};color:${GT.muted};background:rgba(255,255,255,.85)!important;border-top-left-radius:8px}
.leaflet-control-attribution a{color:${GT.greenDark}}
#expModal{background:rgba(16,43,38,.5)}
#expModal .box{border-radius:16px;border:1px solid ${GT.line};box-shadow:0 24px 60px rgba(16,43,38,.35);padding:18px 20px;color:${GT.ink}}
#expModal .hd b{font-family:${DISPLAY};font-size:17px;font-weight:800}
#expModal .hd button{color:${GT.muted};border-radius:8px;width:32px;height:32px}
#expModal .hd button:hover{background:${GT.soft}}
#expModal .hint,#expMsg{color:${GT.muted}}
#expPrev{border-color:${GT.line};border-radius:10px;background:${GT.soft}}
#expModal .ft button#expGo{background:${GT.green};border-color:${GT.green};color:#fff;padding:9px 18px;font-size:13px;border-radius:10px}
#expModal .ft button#expGo:hover{background:${GT.greenDark};border-color:${GT.greenDark}}
#expModal .ft button#expGo:disabled{opacity:.5;cursor:default}
/* estabelecimentos só quando pedidos */
#poi .gt-load{display:block;width:100%;margin-top:10px;background:${GT.green};border-color:${GT.green};color:#fff;padding:9px 12px;font-size:13px;border-radius:10px}
#poi .gt-load:hover{background:${GT.greenDark};border-color:${GT.greenDark};color:#fff}
#hintM{background:rgba(16,43,38,.9);border-radius:999px;padding:7px 14px}

/* ---- mapa amplo: painéis fechados até serem pedidos, botões por cima do mapa ---- */
#title,#toggle,#expBtn{display:none!important}
.gt-bar{position:absolute;z-index:1001;top:10px;display:flex;gap:6px}
.gt-bar.l{left:10px}.gt-bar.r{right:56px}
.gt-btn{display:inline-flex;align-items:center;gap:7px;font:600 12.5px ${SANS};color:${GT.ink};background:rgba(255,255,255,.97);border:1px solid ${GT.line};border-radius:11px;padding:8px 12px;cursor:pointer;box-shadow:0 6px 18px rgba(23,37,33,.12);transition:background .15s,border-color .15s,color .15s}
.gt-btn:hover{border-color:${GT.green};color:${GT.greenDark}}
.gt-btn[aria-pressed=true]{background:${GT.green};border-color:${GT.green};color:#fff}
#legend,#poi{display:none!important;top:58px!important;bottom:30px!important;max-height:none!important;width:300px;box-sizing:border-box;padding-top:0!important}
#legend{left:10px!important}
#poi{right:10px!important;left:auto!important}
body.show-legend #legend,body.show-poi #poi{display:block!important;animation:gtIn .16s ease-out}
@keyframes gtIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}
.gt-head{position:sticky;top:0;z-index:2;display:flex;align-items:flex-start;justify-content:space-between;gap:8px;background:#fff;margin:0 -14px 10px;padding:12px 14px 10px;border-bottom:1px solid ${GT.line}}
.gt-head b{font:800 14px ${DISPLAY};color:${GT.ink};display:block}
.gt-head small{display:block;font-size:11.5px;color:${GT.muted};line-height:1.45;margin-top:3px}
#legend .gt-x,#poi .gt-x{flex:none;border:0;background:none;color:${GT.muted};border-radius:8px;width:28px;height:28px;display:grid;place-items:center;cursor:pointer;padding:0;margin:0}
#legend .gt-x:hover,#poi .gt-x:hover{background:${GT.soft};color:${GT.ink}}
.leaflet-bottom.leaflet-right .leaflet-control-zoom{margin-bottom:6px}
/* o menu das camadas, quando aberto, fica por cima dos botões "Exportar" e "Ecrã inteiro" */
.leaflet-top.leaflet-right{z-index:1002}
.maponly .gt-bar{display:none!important}
@media (max-width:700px){
  .gt-btn .t{display:none}
  .gt-btn{padding:9px 10px}
  #legend,#poi{top:auto!important;bottom:28px!important;left:8px!important;right:8px!important;width:auto!important;max-height:62vh!important}
}
`;

const ICON = {
    legend: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h10M4 18h7"/><circle cx="18" cy="12" r="2"/><circle cx="15" cy="18" r="2"/></svg>',
    poi: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M4 10h16l-1.5-5h-13z"/><path d="M5 10v9h14v-9M10 19v-5h4v5"/></svg>',
    exp: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>',
    full: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>',
    close: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>',
};

// Botões por cima do mapa; abrem/fecham os painéis do original (legenda, estabelecimentos) e chamam o "Exportar" dele.
const ZONE_JS = `<script>
(function(){
  const B=document.body, $=id=>document.getElementById(id), I=${JSON.stringify(ICON)};
  try{ map.zoomControl.setPosition('bottomright'); }catch(e){}
  const btn=(icon,txt)=>{const b=document.createElement('button');b.type='button';b.className='gt-btn';b.innerHTML=I[icon]+'<span class="t">'+txt+'</span>';return b;};
  const L1=document.createElement('div'); L1.className='gt-bar l';
  const R1=document.createElement('div'); R1.className='gt-bar r';
  const bLeg=btn('legend','Legenda e filtros'), bPoi=btn('poi','Estabelecimentos'), bExp=btn('exp','Exportar'), bFull=btn('full','Ecrã inteiro');
  L1.append(bLeg,bPoi); R1.append(bExp,bFull); B.append(L1,R1);
  function head(panel,title,sub,onClose){ const h=document.createElement('div'); h.className='gt-head';
    const t=document.createElement('div'); t.innerHTML='<b></b>'; t.firstChild.textContent=title; if(sub) t.appendChild(sub);
    const x=document.createElement('button'); x.type='button'; x.className='gt-x'; x.title='Fechar'; x.setAttribute('aria-label','Fechar'); x.innerHTML=I.close; x.onclick=onClose;
    h.append(t,x); panel.prepend(h); }
  // o resumo da zona (antes no cartão do título) passa para o topo da legenda
  const sum=document.createElement('small'), copy=()=>{sum.innerHTML=$('summary').innerHTML};
  copy(); new MutationObserver(copy).observe($('summary'),{childList:true,subtree:true,characterData:true});
  head($('legend'),$('title').querySelector('h1').textContent,sum,()=>set('legend',false));
  const poiH=$('poi').querySelector('h2'); if(poiH) poiH.style.display='none';
  head($('poi'),'Estabelecimentos (OpenStreetMap)',null,()=>set('poi',false));
  const narrow=()=>matchMedia('(max-width:700px)').matches;
  function set(k,on){ B.classList.toggle('show-'+k,on); (k==='legend'?bLeg:bPoi).setAttribute('aria-pressed',on);
    if(on&&narrow()) set(k==='legend'?'poi':'legend',false); }
  bLeg.onclick=()=>set('legend',!B.classList.contains('show-legend'));
  bPoi.onclick=()=>set('poi',!B.classList.contains('show-poi'));
  bExp.onclick=()=>$('expBtn').click();
  bFull.onclick=()=>parent.postMessage('gt-amplo',location.origin==='null'?'*':location.origin);
  addEventListener('message',e=>{ if(!e.data||e.data.gtAmplo===undefined) return; bFull.setAttribute('aria-pressed',e.data.gtAmplo);
    bFull.querySelector('.t').textContent=e.data.gtAmplo?'Sair do ecrã inteiro':'Ecrã inteiro'; setTimeout(()=>map.invalidateSize(),60); });
  set('legend',false); set('poi',false);

  // Estabelecimentos: só se consultam no OpenStreetMap quando se carrega no botão (antes era ao abrir o mapa).
  let poisOn=false;
  function loadPoisNow(){ if(poisOn) return; poisOn=true; loadPois(); share(); }
  $('gtPoiLoad').onclick=loadPoisNow;

  // Filtros partilhados pelas 5 zonas: cada mudança vai para a página, que a aplica às outras zonas ao abri-las.
  // Fica de fora o que só existe numa zona (divisão Malagueira / Horta das Figueiras).
  let applying=false, last={};
  const inputs=()=>[...document.querySelectorAll('#legend input[data-k],#poi input[data-p],#poi input[data-h],#poi select[data-h],#rS')]
    .filter(e=>!/^ZONE_/.test(e.dataset.k||''));
  const keyOf=e=>e.id==='rS'?'rS':e.dataset.k?'k:'+e.dataset.k:e.dataset.p?'p:'+e.dataset.p:'h:'+e.dataset.h;
  const isBox=e=>e.type==='checkbox'||e.type==='radio';
  function share(){ if(applying) return; const s={pois:poisOn}; inputs().forEach(e=>{ s[keyOf(e)]=isBox(e)?e.checked:e.value; });
    parent.postMessage({gtState:s},location.origin==='null'?'*':location.origin); }
  function apply(s){ last=s||{}; applying=true;
    try{
      inputs().forEach(e=>{ const v=last[keyOf(e)]; if(v===undefined) return;
        if(isBox(e)){ if(e.type==='radio'&&!v) return; if(e.checked===v) return; e.checked=v; }
        else { if(String(e.value)===String(v)) return; e.value=v; }
        e.dispatchEvent(new Event('change',{bubbles:true})); });
    } finally { applying=false; }
    if(last.pois) loadPoisNow(); }
  document.addEventListener('change',e=>{ if(!applying&&e.target.closest&&e.target.closest('#legend,#poi')) setTimeout(share,0); });
  // as caixas dos estabelecimentos só aparecem depois de carregados: aplica-lhes o que já foi escolhido noutra zona
  new MutationObserver(()=>{ if(!applying) apply(last); }).observe($('poiBody'),{childList:true});
  addEventListener('message',e=>{ if(e.data&&e.data.gtApply) apply(e.data.gtApply); });
  parent.postMessage('gt-ready',location.origin==='null'?'*':location.origin);
})();
</script>`;

// Cores fixas do original → paleta do GeoTrack. As cores com significado ficam como estão:
// P/E/V (azul, amarelo, verde dos ecopontos), categorias de estabelecimentos, manchas de calor e linhas de zonas.
const ZONE_COLOURS = [
    ["const C_OK  = '#6A1B9A'", `const C_OK  = '${GT.green}'`, 'cor do ecoponto completo'],
    ["const C_BAD = '#E53935'", `const C_BAD = '${GT.red}'`, 'cor do ecoponto incompleto'],
    ["const C_IND = '#424242'", "const C_IND = '#3a4744'", 'cor dos indiferenciados'],
    ["const C_INDR = '#616161', C_ISO = '#D32F2F'", `const C_INDR = '${GT.muted}', C_ISO = '${GT.red}'`, 'cor dos isolados'],
    [`const FONT='system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif'`, `const FONT="${SANS}"`, 'letra da exportação'],
];
const ZONE_HEX = [
    ['#c62828', GT.red], ['#C62828', GT.red], ['#1f2933', GT.ink], ['#52606d', GT.muted], ['#7b8794', GT.faint],
    ['#e4e7eb', GT.line], ['#3e4c59', '#3a4744'], ['#d0d5db', GT.line], ['#f3f4f6', GT.soft],
];

// Pedidos da GESAMB (16 dez 2026): sem filtros da zona industrial e estabelecimentos só quando pedidos.
// A secção da zona industrial sai da legenda e deixa de se pedir ao OpenStreetMap (o filtro fica sempre desligado).
const ZI_LEGEND = /L_html \+= `<h2>\$\{HAS_SPLIT\?'Zona industrial':'Zonas industriais \(OSM\)'\}<\/h2>[\s\S]*?<div class="zst" id="ziStatus"><\/div>`;/;
const ZONE_CHANGES = [
    ['\nloadZI();\n', '\n// loadZI(): zonas industriais não usadas na página pública\n', 'pedido das zonas industriais'],
    ['\nloadPois();\n', '\n// loadPois(): só com o botão "Carregar estabelecimentos"\n', 'carregamento automático dos estabelecimentos'],
    ['<div id="poiStatus">A carregar estabelecimentos…</div>',
        '<div id="poiStatus">Restauração, comércio, alojamento e serviços do OpenStreetMap, com a distância ao ecoponto mais próximo. '
        + 'A consulta pode demorar até 1 minuto.<button type="button" id="gtPoiLoad" class="gt-load">Carregar estabelecimentos</button></div>',
        'texto inicial dos estabelecimentos'],
    ['consultado ao abrir o mapa.', 'consultado ao carregar os estabelecimentos.', 'nota da fonte dos estabelecimentos'],
];

function restyleZone(html, key) {
    html = replaceOnce(html, '</head>', `<style id="gt">${ZONE_CSS}</style>\n</head>`, `</head> na zona ${key}`);
    html = replaceOnce(html, '</body>', `${ZONE_JS}\n</body>`, `</body> na zona ${key}`);
    for (const [from, to, what] of ZONE_COLOURS) html = replaceOnce(html, from, to, `${what} na zona ${key}`);
    for (const [from, to, what] of ZONE_CHANGES) html = replaceOnce(html, from, to, `${what} na zona ${key}`);
    const zi = html.match(ZI_LEGEND);
    if (!zi || html.match(new RegExp(ZI_LEGEND.source, 'g')).length !== 1) throw new Error(`Filtros da zona industrial não encontrados na zona ${key}.`);
    html = html.replace(ZI_LEGEND, () => '// (filtros da zona industrial retirados na página pública)');
    html = replaceAll(html, 'font-family="Arial,sans-serif"', 'font-family="DM Sans,Arial,sans-serif"');
    // Só no código do mapa (depois do Leaflet), para não mexer nas bibliotecas embutidas.
    const cut = html.indexOf('const DATA =');
    if (cut < 0) throw new Error(`const DATA não encontrado na zona ${key}.`);
    let head = html.slice(0, cut), tail = html.slice(cut);
    const css = head.lastIndexOf('<style>');
    let before = head.slice(0, css), styles = head.slice(css);
    for (const [from, to] of ZONE_HEX) { styles = replaceAll(styles, from, to); tail = replaceAll(tail, from, to); }
    return before + styles + tail;
}

// ---------------------------------------------------------------- página de entrada (separadores das zonas)

const PAGE_CSS = `
:root{--bg:${GT.canvas};--card:#fff;--ink:${GT.ink};--mut:${GT.muted};--line:${GT.line};--pri:${GT.green};--acc:${GT.green}}
body{font-family:${SANS};-webkit-font-smoothing:antialiased}
/* cabeçalho numa só linha, para o mapa ficar com quase todo o ecrã */
header{padding:6px 12px;gap:6px 14px;flex-wrap:nowrap;box-shadow:0 1px 0 rgba(23,37,33,.02);position:relative;z-index:1}
header .gt-brand{display:flex;align-items:center;gap:8px;min-width:0;flex:none}
.gt-logo{width:20px;height:auto;flex:none}
header h1{font-family:${DISPLAY};font-size:14px;font-weight:800;letter-spacing:-.01em;white-space:nowrap}
header h1 small{display:none}
nav{gap:5px;align-items:center;flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none}
nav::-webkit-scrollbar{display:none}
nav .g{display:none}
nav button{flex:none;font-family:${SANS};font-size:12.5px;font-weight:600;padding:5px 11px;border-color:var(--line);color:var(--ink);transition:background .15s,border-color .15s,color .15s}
body.amplo header{display:none}
nav button:hover{background:${GT.pale};border-color:${GT.pale};color:${GT.greenDark}}
nav button[aria-selected=true]{background:var(--pri);border-color:var(--pri);color:#fff;box-shadow:0 2px 6px rgba(13,128,107,.25)}
nav button:focus-visible{outline:2px solid var(--pri);outline-offset:2px}
iframe{background:#e9efec}
@media(max-width:700px){
  header{flex-wrap:wrap}
  header h1{font-size:13px}
  nav{width:100%}
}
`;

// "Ecrã inteiro" (pedido pelo mapa aberto): esconde o cabeçalho e tenta o ecrã inteiro do browser.
const PAGE_JS = `
function gtAmplo(on){ document.body.classList.toggle('amplo',on); Object.values(frames).forEach(f=>{try{f.contentWindow.postMessage({gtAmplo:on},'*')}catch(e){}}); }
addEventListener('message',e=>{ if(e.data!=='gt-amplo'||!Object.values(frames).some(f=>f.contentWindow===e.source)) return;
  const on=!document.body.classList.contains('amplo');
  if(on&&document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(()=>{}); else if(!on&&document.fullscreenElement) document.exitFullscreen().catch(()=>{});
  gtAmplo(on); });
document.addEventListener('fullscreenchange',()=>{ if(!document.fullscreenElement&&document.body.classList.contains('amplo')) gtAmplo(false); });
// Filtros partilhados: a última escolha de cada filtro (de qualquer zona) aplica-se à zona que se abre.
// Só nesta visita: ao recarregar a página volta tudo ao início.
var GT_STATE={};
function gtSend(f){ try{ f.contentWindow.postMessage({gtApply:GT_STATE||{}},'*'); }catch(e){} }
addEventListener('message',e=>{ const f=Object.values(frames).find(f=>f.contentWindow===e.source); if(!f) return;
  if(e.data==='gt-ready'){ gtSend(f); return; }
  if(e.data&&e.data.gtState) Object.assign(GT_STATE,e.data.gtState); });
`;

let page = readFileSync(input, 'utf8');

const zonesMatch = page.match(/ZONES=(\[.*?\]),\s*B64=(\{.*?\});\n/s);
if (!zonesMatch) throw new Error('Não encontrei ZONES e B64 no ficheiro recebido.');
const zones = JSON.parse(zonesMatch[1]);
const b64 = JSON.parse(zonesMatch[2]);
if (zones.length === 0 || zones.some((z) => !b64[z.k])) throw new Error('Zonas sem mapa no ficheiro recebido.');

const out = {};
for (const z of zones) {
    const html = Buffer.from(b64[z.k], 'base64').toString('utf8');
    out[z.k] = Buffer.from(restyleZone(html, z.k), 'utf8').toString('base64');
}
page = page.replace(zonesMatch[2], () => JSON.stringify(out));

page = replaceOnce(page, '<meta charset="utf-8">', '<meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><link rel="icon" href="/images/geotrack-icon.png">', 'meta charset');
page = replaceOnce(page, '</style></head>', `${PAGE_CSS}</style><style id="gt-fonts">${FONTS}</style></head>`, 'fim do estilo da página');
const title = /<header>\s*(<h1>[\s\S]*?<\/h1>)/.exec(page);
if (!title) throw new Error('Não encontrei o título da página.');
page = replaceOnce(page, title[1], `<div class="gt-brand">${LOGO}${title[1]}</div>`, 'título da página');
// Cada zona abre num iframe próprio: recebe as fontes da página ao ser criada.
page = replaceOnce(page,
    "const url=URL.createObjectURL(new Blob([u],{type:'text/html;charset=utf-8'}));",
    "const fonts=document.getElementById('gt-fonts').textContent, doc=new TextDecoder().decode(u).replace('/*__GT_FONTS__*/',()=>fonts);\n  const url=URL.createObjectURL(new Blob([doc],{type:'text/html;charset=utf-8'}));",
    'criação do iframe da zona');
page = replaceOnce(page, '</script></body></html>', `${PAGE_JS}</script></body></html>`, 'fim do código da página');
page = replaceOnce(page, "const f=load(k); f.classList.add('on');", "const f=load(k); f.classList.add('on'); gtSend(f);", 'troca de zona');

const target = join(here, 'index.html');
writeFileSync(target, page);
console.log(`${target}: ${(page.length / 1024 / 1024).toFixed(2)} MB, ${zones.length} zonas (${zones.map((z) => z.k).join(', ')}).`);
