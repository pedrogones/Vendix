<?php

namespace App\Tenancy;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class CpanelDatabaseProvisioner
{
    public function provision(string $database, string $username): void
    {
        if ($username === '') {
            throw new RuntimeException('Configure o usuário MySQL que receberá acesso ao banco no cPanel.');
        }

        if (! in_array($database, $this->databaseNames(), true)) {
            $this->call('create_database', ['name' => $database]);
        }

        $this->call('set_privileges_on_database', [
            'user' => $username,
            'database' => $database,
            'privileges' => 'ALL PRIVILEGES',
        ]);
    }

    /** @return list<string> */
    public function databaseNames(): array
    {
        $databases = $this->call('list_databases') ?? [];
        if (! is_array($databases)) {
            throw new RuntimeException('O cPanel retornou uma lista de bancos inválida.');
        }

        return array_column($databases, 'database');
    }

    private function call(string $action, array $parameters = []): mixed
    {
        $url = rtrim(trim((string) config('tenancy.database.cpanel.url')), '/');
        $parts = parse_url($url);
        if (($parts['scheme'] ?? null) !== 'https' || empty($parts['host']) || ! empty($parts['path'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new RuntimeException('Configure VENDIX_CPANEL_URL com o endereço HTTPS do painel, sem caminho ou sessão.');
        }

        $account = trim((string) config('tenancy.database.cpanel.user'));
        $token = trim((string) config('tenancy.database.cpanel.token'));
        if (! preg_match('/\A[A-Za-z0-9_-]+\z/', $account) || $token === '' || preg_match('/\s/', $token)) {
            throw new RuntimeException('Configure VENDIX_CPANEL_USER e VENDIX_CPANEL_API_TOKEN para acessar a UAPI.');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => 'cpanel '.$account.':'.$token])
                ->withoutRedirecting()
                ->connectTimeout(5)
                ->timeout(25)
                ->get($url.'/execute/Mysql/'.$action, $parameters);
        } catch (ConnectionException) {
            throw new RuntimeException('Falha na conexão HTTPS com o cPanel. Confira o endereço do painel, o certificado TLS e o acesso pela hospedagem.');
        }

        $body = $response->json();
        $result = $body['result'] ?? $body;
        $status = $response->status();

        if ($response->successful() && (! is_array($result) || ! array_key_exists('status', $result))) {
            $contentType = strtolower((string) $response->header('Content-Type'));
            $detail = str_contains($contentType, 'text/html') || str_starts_with(ltrim($response->body()), '<')
                ? 'O endpoint devolveu uma página HTML. Confira o endereço HTTPS do cPanel e a autenticação da conta.'
                : 'A resposta não contém o status da UAPI. Confira o endereço HTTPS do cPanel.';

            throw new RuntimeException("UAPI Mysql::$action falhou (HTTP $status). $detail");
        }

        if (! $response->successful() || ! in_array($result['status'] ?? null, [1, '1'], true)) {
            $errors = array_filter((array) ($result['errors'] ?? []), 'is_string');
            $detail = str_replace($token, '[token removido]', implode(' ', $errors));

            throw new RuntimeException("UAPI Mysql::$action falhou (HTTP $status). ".Str::limit($detail ?: 'Confira o endereço, o usuário e o token do cPanel.', 400));
        }

        return $result['data'] ?? null;
    }
}
