<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // O tema do painel é compilado pelo Vite (public/build); os testes não dependem dessa compilação.
        $this->withoutVite();
    }
}
