<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    /**
     * Mint a short-lived, single-use launch token and hand the staff member
     * off to the target service (e.g. /sso/launch/tracker).
     */
    public function launch(Request $request, string $service): RedirectResponse
    {
        $config = config("sso.services.{$service}");

        abort_if(! is_array($config) || blank($config['url']) || blank($config['secret']), 404);

        $user = $request->user();
        abort_if($user->active === false, 403);

        $payload = [
            'sub' => $user->staff_id ?: 'user-'.$user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->is_admin ? 'admin' : 'staff',
            'exp' => now()->addSeconds((int) config('sso.token_ttl', 30))->getTimestamp(),
            'jti' => Str::random(24),
        ];

        $token = $this->encodeToken($payload, $config['secret']);

        return redirect()->to(rtrim($config['url'], '/').'/sso/consume?token='.$token);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encodeToken(array $payload, string $secret): string
    {
        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $encoded, $secret, true)), '+/', '-_'), '=');

        return $encoded.'.'.$signature;
    }
}
