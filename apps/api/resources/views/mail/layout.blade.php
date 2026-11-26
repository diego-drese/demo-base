<!doctype html>
<html lang="pt-BR">
<body style="margin:0;background:#f4f6f9;font:16px/1.5 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#111827">
<div style="max-width:32rem;margin:0 auto;padding:24px">
    <p style="font-weight:800;font-size:18px;margin:0 0 16px">{{ $productName }}</p>
    <div style="background:#fff;border:1px solid #dde3ea;border-radius:12px;padding:24px">
        @yield('content')
    </div>
    <p style="color:#64748b;font-size:12px;margin-top:16px">Mensagem automática. Não responda a este e-mail.</p>
</div>
</body>
</html>
