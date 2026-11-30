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
        $phone = is_array(config('app.company')) ? (config('app.company.phone') ?: null) : null;
        $email = (string) config('mail.from.address', 'contato@vendix.app');

        return view('portal.product', [
            'plans' => $plans,
            'pilotUrl' => $scheme.'://'.$pilotHost.'/',
            'centralLogin' => url('/central/login'),
            'contactChat' => $this->commercialChat($phone, $email),
            'planChat' => fn (PlatformPlan $plan) => $this->commercialChat($phone, $email, $plan->name),
        ]);
    }

    private function commercialChat(?string $phone, string $email, ?string $planName = null): string
    {
        $message = $this->commercialMessage($planName);
        $digits = $this->whatsappDigits($phone);

        if ($digits) {
            return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
        }

        $subject = $planName
            ? "Pacote {$planName} — quero abrir uma loja no Vendix"
            : 'Quero abrir uma loja no Vendix';

        return 'mailto:'.$email
            .'?subject='.rawurlencode($subject)
            .'&body='.rawurlencode($message);
    }

    private function commercialMessage(?string $planName = null): string
    {
        $planLine = $planName
            ? "Tenho interesse no pacote {$planName}."
            : 'Vi os pacotes no site e quero combinar o que faz sentido para a operação.';

        return <<<TXT
Olá, Vendix! Quero contratar o Motor Central e abrir uma loja.
{$planLine}

Nome da loja:
Cidade:
O que vendemos:
Já temos ponto físico?
Telefone:

Vi a loja piloto, o PDV e a vitrine. Podem me passar o próximo passo e o valor?
TXT;
    }

    private function whatsappDigits(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            return $digits;
        }
        if (strlen($digits) >= 10) {
            return '55'.$digits;
        }

        return null;
    }
}
