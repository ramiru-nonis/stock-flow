<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\AuthenticateActiveUser;
use App\Enums\ApiAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreApiTokenRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthTokenController extends Controller
{
    public function store(StoreApiTokenRequest $request, AuthenticateActiveUser $authenticate): JsonResponse
    {
        $user = $authenticate(
            $request->string('email')->lower()->toString(),
            $request->string('password')->toString(),
        );

        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        // A password alone must not bypass two-factor authentication.
        abort_if(
            $user->hasEnabledTwoFactorAuthentication(),
            403,
            'This account uses two-factor authentication. Create a token from the API Tokens page instead.',
        );

        $abilities = $request->validated('abilities') ?? ApiAbility::values();
        $expiresAt = now()->addDays(config('shop.api_token_ttl_days'));

        $token = $user->createToken($request->validated('device_name'), $abilities, $expiresAt);

        return response()->json([
            // The plain-text token is shown once; only its hash is stored.
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => UserResource::make($user),
        ], 201);
    }

    /** Revoke the token used for this request. */
    public function destroyCurrent(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }

    /** Revoke every token belonging to the signed-in user. */
    public function destroyAll(Request $request): Response
    {
        $request->user()->tokens()->delete();

        return response()->noContent();
    }
}
