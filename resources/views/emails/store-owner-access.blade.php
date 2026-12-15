<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $resetPassword ? 'Redefina sua senha no Vendix' : 'Bem-vindo ao Vendix' }}</title>
</head>
<body style="margin:0;background:#f3f1ec;color:#1a1f16;font-family:Arial,sans-serif;font-size:16px;line-height:1.5">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f3f1ec">
        <tr>
            <td align="center" style="padding:24px 12px">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fff;border-radius:16px;overflow:hidden">
                    <tr>
                        <td style="padding:20px 28px;background:#2f5d50;border-bottom:4px solid #d4a017;color:#fff;font-weight:bold;font-size:24px">Vendix</td>
                    </tr>
                    <tr>
                        <td style="padding:24px 28px">
                            <h1 style="margin:0 0 16px;font-size:25px;line-height:1.25">{{ $resetPassword ? 'Redefina sua senha' : 'Sua loja está pronta' }}</h1>
                            <p>Olá, {{ $ownerName }}.</p>
                            @if ($resetPassword)
                                <p>Foi solicitada uma nova senha para seu acesso ao painel da <strong>{{ $storeName }}</strong>.</p>
                            @else
                                <p>A <strong>{{ $storeName }}</strong> foi criada no Vendix. Seu perfil de administrador já está disponível para você configurar a loja e gerenciar as vendas.</p>
                            @endif
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center" style="padding:8px 0 10px;text-align:center">
                                        <a href="{{ $passwordUrl }}" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#2f5d50;color:#fff;font-weight:bold;text-decoration:none">{{ $resetPassword ? 'Redefinir senha' : 'Definir senha' }}</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="font-size:14px;color:#555e59">O link expira em {{ $expiresIn }} minutos.</p>
                            @unless ($resetPassword)
                                <p style="font-size:14px">Já tem a senha desta loja? <a href="{{ $loginUrl }}" style="color:#2f5d50">Acesse o painel</a>.</p>
                            @endunless
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
