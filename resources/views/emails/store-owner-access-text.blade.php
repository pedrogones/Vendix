Vendix

Olá, {{ $ownerName }}.

@if ($resetPassword)
Foi solicitada uma nova senha para seu acesso ao painel da {{ $storeName }}.
@else
A {{ $storeName }} foi criada no Vendix. Seu perfil de administrador já está disponível.
Painel da loja: {{ $loginUrl }}
@endif

Use o link para {{ $resetPassword ? 'redefinir' : 'definir' }} a senha. Ele expira em {{ $expiresIn }} minutos.

{!! $passwordUrl !!}
