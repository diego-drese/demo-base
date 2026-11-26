{{-- Moldura dos e-mails: o nome, a logo e as cores do tema claro da instalação (ADR-028; $brand vem do SystemModule). --}}
@php($c = $brand['colors'])
<!doctype html>
<html lang="pt-BR">
<body style="margin:0;background:{{ $c['background_page'] }};font:16px/1.5 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:{{ $c['text_primary'] }}">
<div style="max-width:32rem;margin:0 auto;padding:24px">
    <p style="font-weight:800;font-size:18px;margin:0 0 16px;color:{{ $c['brand_primary'] }}">@if ($brand['logo_path'])<img src="{{ rtrim((string) config('app.url'), '/') }}/api/v1/brand/logo?v={{ $brand['version'] }}" alt="{{ $brand['product_name'] }}" style="max-height:40px;max-width:200px;display:block">@else{{ $brand['product_name'] }}@endif</p>
    <div style="background:{{ $c['background_surface'] }};border:1px solid {{ $c['border_default'] }};border-radius:12px;padding:24px">
        @yield('content')
    </div>
    <p style="color:{{ $c['text_muted'] }};font-size:12px;margin-top:16px">Mensagem automática. Não responda a este e-mail.</p>
</div>
</body>
</html>
