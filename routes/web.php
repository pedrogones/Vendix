<?php

use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ClientAuthController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\Portal\HomeController;
use App\Http\Controllers\PublicStoreFileController;
use App\Http\Controllers\StorefrontCartController;
use App\Http\Controllers\StoreInvitationController;
use App\Http\Controllers\VitrineController;
use App\Http\Middleware\RequireStore;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return tenancy()->initialized ? app(VitrineController::class)->index() : app(HomeController::class)->index();
})->name('initial-page');

Route::get('/storage/{path}', function (string $path) {
    abort_if(config('tenancy.enabled'), 404);

    return app(PublicStoreFileController::class)($path);
})->where('path', '.+');

Route::middleware(RequireStore::class)->group(function (): void {
    Route::get('/vendix-preview', [VitrineController::class, 'index'])->name('vitrine.preview');
    Route::get('/vitrine/previa/{token}', [VitrineController::class, 'preview'])
        ->where('token', '[A-Za-z0-9]{48}')
        ->name('storefront.theme.preview');
    Route::post('/chatbot/message', [ChatbotController::class, 'message'])
        ->middleware('throttle:chatbot')
        ->name('chatbot.message');
    Route::post('/vitrine/produtos/{productId}/visualizacoes', [VitrineController::class, 'recordProductView'])
        ->whereNumber('productId')
        ->middleware('throttle:storefront-views')
        ->name('storefront.products.views');
    Route::get('/vitrine/carrinho', [StorefrontCartController::class, 'show'])->name('storefront.cart.show');
    Route::post('/vitrine/carrinho/itens', [StorefrontCartController::class, 'add'])
        ->middleware('throttle:chatbot')
        ->name('storefront.cart.add');
    Route::delete('/vitrine/carrinho/itens/{productId}', [StorefrontCartController::class, 'remove'])
        ->whereNumber('productId')
        ->middleware('throttle:chatbot')
        ->name('storefront.cart.remove');
    Route::post('/vitrine/carrinho/cupom', [StorefrontCartController::class, 'applyCoupon'])
        ->middleware('throttle:chatbot')
        ->name('storefront.cart.coupon');
    Route::delete('/vitrine/carrinho/cupom', [StorefrontCartController::class, 'removeCoupon'])
        ->middleware('throttle:chatbot')
        ->name('storefront.cart.coupon.remove');
    Route::get('/cupons', [VitrineController::class, 'coupons'])->name('vitrine.coupons');

    Route::get('/pedido/consultar', [OrderStatusController::class, 'show'])->name('order-status.show');
    Route::post('/pedido/consultar', [OrderStatusController::class, 'lookup'])
        ->middleware('throttle:order-status')
        ->name('order-status.lookup');
    Route::get('/pedido/t/{token}', [OrderStatusController::class, 'byToken'])
        ->middleware('throttle:order-status')
        ->name('order-status.token');

    Route::get('conta', [CustomerAccountController::class, 'show'])
        ->middleware('auth')
        ->name('portal.account');
    Route::get('login', fn () => view('portal.login'))->name('portal.login');
    Route::post('login', [ClientAuthController::class, 'login']);
    Route::get('register', fn () => view('portal.register'))->name('portal.register');
    Route::post('register', [ClientAuthController::class, 'store'])->name('register.store');
    Route::match(['get', 'post'], 'admin/logout', [ClientAuthController::class, 'logout'])->name('portal.logout');

    Route::get('media/{path}', [PublicStoreFileController::class, 'tenant'])->where('path', '.+');

    Route::middleware(['panel:admin', 'signed:relative'])->group(function (): void {
        Route::get('admin/redefinir-senha', [StoreInvitationController::class, 'show'])->name('store.invitation');
        Route::post('admin/redefinir-senha', [StoreInvitationController::class, 'accept'])->middleware('throttle:10,1');

        // A assinatura dos links já enviados inclui o caminho original.
        Route::get('convite', [StoreInvitationController::class, 'show'])->name('store.invitation.legacy');
        Route::post('convite', [StoreInvitationController::class, 'accept'])->middleware('throttle:10,1');
    });
});
