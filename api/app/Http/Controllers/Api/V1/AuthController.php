<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\RequestOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Otp\OtpService;
use App\Services\Reliability\ReliabilityScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Tome II 1.3 — mapping des 6 étapes du parcours d'inscription sur les
 * endpoints demandés (voir docs/decisions/0008 pour le raisonnement) :
 *   1-2. téléphone + code SMS      -> requestOtp()
 *   3.   validation + création     -> verifyOtp() (crée un compte "nu" si
 *        le numéro est nouveau, ou connecte le compte existant sinon — la
 *        Tome II ne décrit pas de flux de connexion séparé)
 *   4.   choix du rôle (+ nom)     -> register() (une seule fois)
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly ReliabilityScoreService $reliabilityScoreService,
    ) {}

    public function requestOtp(RequestOtpRequest $request): JsonResponse
    {
        $this->otpService->generateAndSend($request->validated('phone'));

        return ApiResponse::success(message: 'Code envoyé par SMS.');
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $phone = $request->validated('phone');
        $code = $request->validated('code');

        if (! $this->otpService->verify($phone, $code)) {
            return ApiResponse::error('Code invalide ou expiré.', status: 422);
        }

        $isNewAccount = ! User::where('phone', $phone)->exists();

        $user = User::firstOrCreate(
            ['phone' => $phone],
            ['phone_verified_at' => now()],
        );

        $user->refresh();

        // Défensif : si le compte existait déjà mais n'était pas encore

        // marqué vérifié (ne devrait pas arriver dans ce flux, mais on ne
        // laisse pas passer une incohérence silencieuse).
        if ($user->phone_verified_at === null) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        $this->reliabilityScoreService->refreshAndPersist($user);
        $token = $user->createToken('immoafrica-api')->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
            'is_new_account' => $isNewAccount,
        ]);
    }

    /**
     * Connexion de l'administrateur par numéro et mot de passe. Réservée au
     * rôle admin : les autres comptes passent toujours par le code SMS.
     * Le message d'échec est le même dans tous les cas, pour ne pas révéler
     * quel numéro est administrateur.
     */
    public function adminLogin(AdminLoginRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->validated('phone'))
            ->where('role', 'admin')
            ->first();

        $password = (string) $request->validated('password');

        if ($user === null || ! is_string($user->password) || $user->password === ''
            || ! Hash::check($password, $user->password)) {
            return ApiResponse::error('Numéro ou mot de passe incorrect.', status: 422);
        }

        $token = $user->createToken('immoafrica-admin')->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
            'is_new_account' => false,
        ]);
    }

    /**
     * Révoque uniquement le jeton présenté : les autres appareils du compte
     * restent connectés.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return ApiResponse::success(message: 'Déconnexion effectuée.');
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== null) {
            return ApiResponse::error('Ce compte a déjà choisi un rôle.', status: 409);
        }

        $password = $request->validated('password');

        $user->forceFill([
            'name' => $request->validated('name'),
            'role' => $request->validated('role'),
            'password' => $password,
        ])->save();

        $this->reliabilityScoreService->refreshAndPersist($user);

        return ApiResponse::success(new UserResource($user->fresh()));
    }
}
