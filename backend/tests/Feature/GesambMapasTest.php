<?php

namespace Tests\Feature;

use Tests\TestCase;

class GesambMapasTest extends TestCase
{
    public function test_maps_page_is_public_and_hidden_from_search_engines(): void
    {
        $response = $this->get('/gesamb-mapas');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));

        // Sem alterações desde a última visita: 304, sem voltar a enviar o mapa.
        $this->get('/gesamb-mapas', ['If-Modified-Since' => $response->headers->get('Last-Modified')])
            ->assertStatus(304);

        $html = file_get_contents(resource_path('gesamb-mapas/index.html'));
        $this->assertStringContainsString('<meta name="robots" content="noindex,nofollow">', $html);
        $this->assertStringContainsString('id="gt-fonts"', $html);
        $this->assertStringContainsString('Zona de intervenção', $html);
        $this->assertStringContainsString("addEventListener('message'", $html); // ecrã inteiro (mapa amplo)
        $this->assertStringContainsString('gtApply', $html); // filtros partilhados entre as 5 zonas
    }
}
