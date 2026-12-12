<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_browser_errors_use_vendix_pages_and_keep_http_status_and_headers(): void
    {
        config(['app.debug' => false]);

        Route::get('/erro-de-teste/{status}', fn (string $status) => abort((int) $status, 'detalhe interno'));
        Route::post('/somente-envio', fn () => response()->noContent());
        Route::get('/erro-de-servico', fn () => abort(503, 'detalhe interno', ['Retry-After' => '60']));
        Route::get('/erro-inesperado', fn () => throw new RuntimeException('detalhe interno'));

        $this->get('/admin/arquivo-inexistente')
            ->assertNotFound()
            ->assertSee('Página não encontrada')
            ->assertSee('href="/admin"', false);

        foreach ([
            401 => 'Entre para continuar',
            403 => 'Acesso restrito',
            419 => 'Sua sessão expirou',
            429 => 'Muitas tentativas',
            502 => 'O serviço está indisponível',
        ] as $status => $title) {
            $this->get('/erro-de-teste/'.$status)
                ->assertStatus($status)
                ->assertSee($title)
                ->assertSee('Vendix')
                ->assertDontSee('detalhe interno');
        }

        $this->get('/somente-envio')
            ->assertStatus(405)
            ->assertHeader('Allow', 'POST')
            ->assertSee('Ação indisponível nesta página');

        $this->get('/erro-de-servico')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '60')
            ->assertSee('Indisponível no momento');

        $this->get('/erro-inesperado')
            ->assertStatus(500)
            ->assertSee('Não foi possível concluir a operação')
            ->assertDontSee('detalhe interno');
    }

    public function test_json_errors_keep_their_response_format(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/erro-de-teste', fn () => abort(403, 'Acesso negado pela API.'));

        $this->getJson('/api/erro-de-teste')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Acesso negado pela API.']);
    }
}
