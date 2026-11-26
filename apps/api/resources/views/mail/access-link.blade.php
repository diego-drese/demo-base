@extends('mail.layout')
@section('content')
    <p>Olá, {{ $name }}.</p>
    <p>{{ $firstAccess ? 'Para o seu primeiro acesso, clique no botão e escolha a sua senha.' : 'Clique no botão para entrar e, se quiser, definir uma nova senha.' }}</p>
    <p style="margin:24px 0"><a href="{{ $url }}" style="background:#1f5fae;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:600">{{ $firstAccess ? 'Fazer o primeiro acesso' : 'Entrar' }}</a></p>
    <p style="color:#64748b;font-size:14px">O link vale por {{ $minutes >= 120 ? intdiv($minutes, 60).' horas' : $minutes.' minutos' }} e só pode ser usado uma vez. Se não foi você quem pediu, ignore este e-mail.</p>
@endsection
