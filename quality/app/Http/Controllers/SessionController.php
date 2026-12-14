<?php

namespace App\Http\Controllers;

use App\Services\OperationsClient;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SessionController extends Controller
{
    public function show()
    {
        return view('login', ['workspace' => 'Quality & Recall']);
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        try {
            $result = app(OperationsClient::class)->call('POST', 'identity/login', $data);
        } catch (HttpException $e) {
            return back()->withErrors(['email' => $e->getMessage()]);
        }
        $r->session()->regenerate();
        $r->session()->put('token', $result['token']);

        return redirect('/');
    }

    public function logout(Request $r)
    {
        try {
            if ($r->session()->get('token')) {
                app(OperationsClient::class)->call('POST', 'identity/logout', [], $r->session()->get('token'));
            }
        } finally {
            $r->session()->invalidate();
            $r->session()->regenerateToken();
        }

        return redirect('/login');
    }
}
