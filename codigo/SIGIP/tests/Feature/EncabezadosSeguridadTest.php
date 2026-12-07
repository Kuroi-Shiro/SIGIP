<?php

namespace Tests\Feature;

use Tests\TestCase;

class EncabezadosSeguridadTest extends TestCase
{
    public function test_las_paginas_web_incluyen_encabezados_de_seguridad(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader(
                'Referrer-Policy',
                'strict-origin-when-cross-origin'
            )
            ->assertHeader(
                'Permissions-Policy',
                'camera=(), microphone=(), geolocation=()'
            )
            ->assertHeader(
                'Content-Security-Policy',
                "frame-ancestors 'self'; base-uri 'self'; object-src 'none'"
            );
    }

    public function test_las_respuestas_de_error_api_incluyen_encabezados(): void
    {
        $this->getJson('/api/ruta-inexistente')
            ->assertNotFound()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader(
                'Referrer-Policy',
                'strict-origin-when-cross-origin'
            )
            ->assertHeader(
                'Content-Security-Policy',
                "frame-ancestors 'self'; base-uri 'self'; object-src 'none'"
            );
    }

    public function test_no_envia_hsts_en_conexiones_http(): void
    {
        $this->get('http://localhost/login')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_envia_hsts_en_conexiones_https(): void
    {
        $this->get('https://localhost/login')
            ->assertOk()
            ->assertHeader(
                'Strict-Transport-Security',
                'max-age=31536000'
            );
    }
}