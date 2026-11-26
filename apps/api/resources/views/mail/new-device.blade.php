@extends('mail.layout')
@section('content')
    <p>Olá, {{ $name }}.</p>
    <p>Sua conta acabou de ser acessada por um dispositivo novo:</p>
    <p style="background:#eef2f6;border-radius:8px;padding:12px"><strong>{{ $device }}</strong><br>{{ $when }}@if ($ip)<br>IP {{ $ip }}@endif</p>
    <p>Se foi você, não precisa fazer nada. Se <strong>não</strong> foi, encerre esse acesso agora:</p>
    <p style="margin:24px 0"><a href="{{ $notMeUrl }}" style="background:#dc2626;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:600">Não fui eu</a></p>
    <p style="color:#64748b;font-size:14px">O botão vale por 7 dias. Depois de encerrar, troque a sua senha.</p>
@endsection
