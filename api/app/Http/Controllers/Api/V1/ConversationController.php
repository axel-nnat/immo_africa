<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreConversationRequest;
use App\Http\Resources\Chat\ConversationResource;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Chat\ConversationRetentionService;
use App\Services\Chat\ConversationService;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct(
        private readonly ConversationService $conversations,
        private readonly ConversationRetentionService $retention,
    ) {}

    public function index(Request $request)
    {
        $conversations = Conversation::query()
            ->forParticipant($request->user()->id)
            ->with(['participantOne', 'participantTwo'])
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->paginate(20);

        return ConversationResource::collection($conversations);
    }

    public function store(StoreConversationRequest $request)
    {
        $recipient = User::findOrFail($request->integer('recipient_id'));

        // "Activé uniquement après vérification SMS du locataire" (Étape 4,
        // point 1). ASSOMPTION à confirmer : colonne phone_verified_at sur
        // users (convention Laravel standard, mirroir d'email_verified_at).
        // Si le nom réel diffère, un seul bloc à ajuster ici — voir résumé
        // de session. En pratique ce garde-fou ne devrait jamais se
        // déclencher : l'inscription en 6 étapes (Tome II 1.3) rend déjà la
        // vérification SMS obligatoire avant même la création du compte.
        foreach ([$request->user(), $recipient] as $participant) {
            if ($participant->phone_verified_at === null) {
                return response()->json([
                    'message' => "La messagerie n'est disponible qu'après vérification du numéro de téléphone par SMS.",
                ], 403);
            }
        }

        $conversation = $this->conversations->findOrCreate(
            $request->integer('listing_id'),
            $request->user()->id,
            $recipient->id,
        );

        return (new ConversationResource($conversation->load(['participantOne', 'participantTwo'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Conversation $conversation)
    {
        if (! $request->user()->can('view', $conversation)) {
            return response()->json(['message' => "Vous n'avez pas accès à cette conversation."], 403);
        }

        return new ConversationResource($conversation->load(['participantOne', 'participantTwo']));
    }

    public function requestPurge(Request $request, Conversation $conversation)
    {
        if (! $request->user()->can('requestPurge', $conversation)) {
            return response()->json(['message' => "Vous n'avez pas accès à cette conversation."], 403);
        }

        $conversation = $this->retention->requestPurge($conversation);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $conversation->id,
                'purge_requested_at' => $conversation->purge_requested_at,
            ],
        ], 202);
    }
}
