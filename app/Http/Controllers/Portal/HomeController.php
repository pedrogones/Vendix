<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PlatformPlan;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        $plans = Schema::hasTable('platform_plans')
            ? PlatformPlan::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get()
            : collect();

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $pilotHost = 'piloto-roxo.'.config('tenancy.store_domain');
        $contact = (string) config('mail.from.address', 'contato@vendix.app');

        return view('portal.product', [
            'plans' => $plans,
            'pilotUrl' => $scheme.'://'.$pilotHost.'/',
            'centralLogin' => url('/central/login'),
            'contact' => $contact,
            'contactMailto' => $this->commercialMailto($contact),
            'planMailto' => fn (PlatformPlan $plan) => $this->commercialMailto($contact, $plan->name),
        ]);
    }

    private function commercialMailto(string $to, ?string $planName = null): string
    {
        $subject = $planName
            ? "Pacote {$planName} — quero abrir uma loja no Vendix"
            : 'Quero abrir uma loja no Vendix';

        $planLine = $planName
            ? "Tenho interesse no pacote {$planName}."
            : 'Vi os pacotes no site e quero combinar o que faz sentido para a operação.';

        $body = <<<TXT
Olá, equipe Vendix

Quero contratar o Motor Central e abrir uma loja na plataforma.
{$planLine}

Nome da loja:
Cidade / bairro:
O que vendemos:
Já temos ponto físico? (sim/não):
Quantas pessoas na operação:
Telefone / WhatsApp:

Vi a loja piloto, o PDV e a vitrine. Podem me retornar com o próximo passo e o valor?

Obrigado.
TXT;

        return 'mailto:'.$to
            .'?subject='.rawurlencode($subject)
            .'&body='.rawurlencode($body);
    }
}
