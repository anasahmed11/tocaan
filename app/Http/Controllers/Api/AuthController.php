<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Exception;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;

#[Group('auth', 'APIs for manage auth')]
final class AuthController extends Controller
{
    private $AuthService;

    public function __construct(AuthService $AuthService)
    {
        $this->AuthService = $AuthService;
    }

    #[Endpoint('register')]
    #[ResponseFromApiResource(UserResource::class, User::class, 200, additional: ['token' => '1|127dsolhgjhudgydgi13'])]
    #[Response('{"message": "error","error": "any error"}', 500)]
    #[Response('{"message": "The name field is required.","errors": {"name": ["The name field is required."]}}', 422)]
    public function register(RegisterRequest $request)
    {
        try {
            $data = $request->validated();
            $response = $this->AuthService->register($data);

            return response()->json([
                'data' => new UserResource($response['user']),
                'token' => $response['token'],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => __('error'),
                'error' => $e->getMessage(),
            ], 500);
        }

    }

    #[Endpoint('login')]
    #[ResponseFromApiResource(UserResource::class, User::class, 200, additional: ['token' => '1|127dsolhgjhudgydgi13'])]
    #[Response('{"message": "error","error": "Invalid credentials"}', 401)]
    #[Response('{"message": "The email field is required.","errors": {"email": ["The email field is required."]}}', 422)]
    public function login(LoginRequest $request)
    {
        try {
            $response = $this->AuthService->login($request);

            return response()->json([
                'data' => new UserResource($response['user']),
                'token' => $response['token'],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => __('error'),
                'error' => $e->getMessage(),
            ], 401);
        }
    }

    #[Endpoint('logout')]
    #[Authenticated]
    #[Response('{"message": "logout successfully"}', 200)]
    #[Response('{"message": "error while logout"}', 400)]
    #[Response('{"message": "Unauthenticated."}', 401)]
    public function logout(Request $request)
    {
        try {
            $status = $this->AuthService->logout();
            if (! $status) {
                return response()->json([
                    'message' => __('error while logout'),
                ], 400);

            }

            return response()->json([
                'message' => __('logout successfully'),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => __('error'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
