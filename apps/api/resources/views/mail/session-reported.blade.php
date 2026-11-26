@extends('mail.layout')
@section('content')
    <p><strong>{{ $account }}</strong> informou que <strong>não reconhece</strong> um acesso recente à conta.</p>
    <p style="background:{{ $brand['colors']['background_elevated'] }};border-radius:8px;padding:12px">{{ $device }}@if ($ip)<br>IP {{ $ip }}@endif</p>
    <p>A sessão desse dispositivo já foi encerrada. Vale conferir com a pessoa e, se preciso, bloquear a conta até ela trocar a senha.</p>
@endsection
