<?php

namespace App\Http\Controllers;

use App\Actions\Auth\ChangePasswordAction;
use App\Actions\Auth\LoginUserAction;
use App\Actions\Auth\LogoutAction;
use App\Actions\Auth\LogoutAllAction;
use App\Actions\Auth\RefreshSessionAction;
use App\Actions\Auth\RegisterUserAction;
use App\Actions\Auth\RevokeAuthSessionAction;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\AuthSessionResource;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Support\Jwt\AccessTokenClaims;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function register(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        $result = $action->handle($request->validated());

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json(['user' => UserResource::make($result)], 201);
    }

    public function login(LoginRequest $request, LoginUserAction $action): JsonResponse
    {
        $data = $request->validated();
        $result = $action->handle(
            $data['email'],
            $data['password'],
            $data['device_name'] ?? 'api',
            $request->ip(),
            $request->userAgent(),
        );

        if ($result instanceof JsonResponse) {
            return $result;
        }

        $result['user'] = UserResource::make($result['user']);

        return response()->json($result);
    }

    public function refresh(RefreshRequest $request, RefreshSessionAction $action): JsonResponse
    {
        return response()->json($action->handle(
            $request->validated('refresh_token'),
            $request->ip(),
            $request->userAgent(),
        ));
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => UserResource::make($request->user())]);
    }

    public function logout(Request $request, LogoutAction $action): JsonResponse
    {
        $action->handle($request->user(), $this->claims($request)?->sessionId);

        return response()->json(null, 204);
    }

    public function logoutAll(Request $request, LogoutAllAction $action): JsonResponse
    {
        $action->handle($request->user());

        return response()->json(null, 204);
    }

    public function tokens(Request $request): JsonResponse
    {
        $sessionId = $this->claims($request)?->sessionId;
        $sessions = $this->auth->tokenSessions($request->user());
        $sessions->each(function ($session) use ($sessionId): void {
            $session->setAttribute('is_current', $sessionId !== null && (string) $session->id === $sessionId);
        });

        return response()->json(['tokens' => AuthSessionResource::collection($sessions)]);
    }

    public function deleteToken(Request $request, int $id, RevokeAuthSessionAction $action): JsonResponse
    {
        $result = $action->handle($request->user(), $id);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json(null, 204);
    }

    public function changePassword(ChangePasswordRequest $request, ChangePasswordAction $action): JsonResponse
    {
        $data = $request->validated();
        $result = $action->handle(
            $request->user(),
            $this->claims($request)?->sessionId,
            $data['current_password'],
            $data['password'],
        );

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json(null, 204);
    }

    private function claims(Request $request): ?AccessTokenClaims
    {
        return $request->attributes->get('jwt_claims');
    }
}
