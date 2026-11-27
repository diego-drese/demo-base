@extends('mail.layout')

@section('content')
    <p style="margin:0 0 8px;font-weight:700;font-size:17px">{{ $heading }}</p>
    @if ($text)
        <p style="margin:0;white-space:pre-line">{{ $text }}</p>
    @endif
    @if ($url)
        <p style="margin:24px 0 0"><a href="{{ $url }}" style="background:{{ $brand['colors']['action_primary'] }};color:{{ $brand['colors']['action_primary_text'] }};padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:600">{{ $actionLabel }}</a></p>
    @endif
    <p style="color:{{ $brand['colors']['text_muted'] }};font-size:13px;margin-top:24px">Você recebe este aviso pelas suas preferências em "Meu perfil → Notificações".</p>
@endsection
