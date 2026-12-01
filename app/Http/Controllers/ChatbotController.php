<?php

namespace App\Http\Controllers;

use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ChatbotController extends Controller
{
    public function __construct(private readonly ChatbotService $chatbotService) {}

    public function message(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $sessionId = $request->session()->getId();
        try {
            $response = $this->chatbotService->handle($sessionId, $data['message']);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return response()->json(['ok' => false, 'reply' => 'Uma operação ainda está em andamento. Aguarde e tente novamente.'], 409);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'ok' => true,
                'reply' => 'Posso te ajudar com produtos, promoções, pedidos, entrega e pagamento.',
                'intent' => 'fallback',
                'meta' => [],
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'reply' => $response['message'],
            'intent' => $response['intent'],
            'meta' => $response['meta'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}

