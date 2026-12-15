{{-- Cartões de projeto (Galeria e Mapa): capa 16:10 + estado, nome e resumo. --}}
<style>
        .gt-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1.25rem; }
        .gt-card { display: flex; flex-direction: column; text-align: left; padding: 0; border: 1px solid var(--geo-line, #DFE7E3); border-radius: .9rem; overflow: hidden; background: var(--geo-surface, #fff); color: inherit; font: inherit; cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
        .dark .gt-card { background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .1); }
        .gt-card:hover, .gt-card:focus-visible { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(16, 43, 38, .12); outline: none; }
        .gt-card:focus-visible { box-shadow: 0 0 0 2px #0D806B; }
        .gt-cover { aspect-ratio: 16 / 10; width: 100%; object-fit: cover; background: #E6F3EF; display: block; }
        .gt-cover-logo { aspect-ratio: 16 / 10; width: 100%; display: flex; overflow: hidden; align-items: center; justify-content: center; background: #E6F3EF; }
        .dark .gt-cover-logo { background: rgba(13, 128, 107, .15); }
        /* tamanho pela largura (sempre conhecida): em altura (%) a marca ficava no tamanho natural e esticava a linha */
        .gt-cover-logo img { width: 22%; height: auto; max-height: 70%; opacity: .9; }
        .gt-card-body { padding: .85rem 1rem 1rem; display: flex; flex-direction: column; gap: .35rem; }
        .gt-card-title { font-weight: 700; font-size: .975rem; line-height: 1.3; }
        .gt-card-meta { font-size: .8125rem; opacity: .7; }
        .gt-head { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
        .gt-head h2 { font-weight: 700; font-size: 1.125rem; }
        .gt-cover-map { aspect-ratio: 16 / 10; width: 100%; background: #E6F3EF; pointer-events: none; z-index: 0; }
</style>
