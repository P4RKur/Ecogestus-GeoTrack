<?php

return [
    // Disco das fotografias: 's3' (MinIO/AWS) ou 'local' para desenvolvimento sem S3.
    'photos_disk' => env('PHOTOS_DISK', 's3'),

    // Fuso horário em que o painel mostra as datas (a base de dados guarda sempre UTC).
    'display_timezone' => env('DISPLAY_TIMEZONE', 'Europe/Lisbon'),

    // Endereços onde o painel responde (vazio = todos). Ex.: "localhost,127.0.0.1" com um túnel só para a API.
    'panel_hosts' => env('PANEL_HOSTS', ''),

    // Mosaicos dos mapas do painel. OpenStreetMap serve para pouco tráfego; com mais uso,
    // um fornecedor com chave (ex.: MapTiler) — ver docs/GUIA-PRODUCAO.md.
    'map_tiles_url' => env('MAP_TILES_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'map_tiles_attribution' => env('MAP_TILES_ATTRIBUTION', '© OpenStreetMap'),

    // Sessão da app expira ao fim de N dias SEM uso (cada sincronização renova). Ao expirar, a app pede
    // novo login e mantém os dados por enviar.
    'token_idle_days' => (int) env('TOKEN_IDLE_DAYS', 90),
    'sync' => [
        'push_batch_limit' => 50,
        'pull_page_size' => 500,
    ],

    'photos' => [
        'max_upload_kb' => 15 * 1024,
    ],
];
