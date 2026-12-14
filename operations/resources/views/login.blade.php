@extends('layout')
@section('content')
<div class="login-grid"><div><span class="eyebrow">CHAIN OF CUSTODY</span><h1>Every batch.<br>Every movement.<br><em>Accounted for.</em></h1><p class="lead">Inventory operations. Quality protection. Connected recovery.</p><div class="flow-strip"><span>01 Receive</span><span>02 Dispatch</span><span>03 Trace</span></div></div>
<section class="panel"><span class="eyebrow">{{ $workspace }} WORKSPACE</span><h2>Welcome back</h2><p class="text-secondary">Sign in with your assigned account.</p>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<form method="post" action="/login">@csrf<label class="form-label" for="email">Email</label><input class="form-control mb-3" type="email" id="email" name="email" required autocomplete="username"><label class="form-label" for="password">Password</label><input class="form-control mb-4" id="password" name="password" type="password" required autocomplete="current-password"><button class="btn btn-primary w-100">Enter workspace →</button></form><p class="small text-secondary mt-3">Local coursework prototype · Synthetic demonstration data</p></section></div>
@endsection
