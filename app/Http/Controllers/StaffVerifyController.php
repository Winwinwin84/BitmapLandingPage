<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Internal credential check for connected services (Project Tracker,
 * ticketing). Protected by the shared SSO secret so staff can sign in to
 * those apps with their Staff Hub username/email + password.
 */
class StaffVerifyController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('sso.shared_secret');
        abort_if(blank($secret), 503, 'SSO is not configured.');

        abort_unless(
            $request->header('X-SSO-Secret') !== null
            && hash_equals($secret, (string) $request->header('X-SSO-Secret')),
            401,
            'Invalid service secret.'
        );

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($data['identifier']);
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $identifier)->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || $user->active === false) {
            return response()->json(['valid' => false], 401);
        }

        return response()->json([
            'valid' => true,
            'staff_id' => $user->staff_id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->is_admin ? 'admin' : 'staff',
        ]);
    }
}
