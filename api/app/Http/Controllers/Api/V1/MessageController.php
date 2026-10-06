<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Http\Resources\Chat\MessageResource;
use App\Models\Conversation;
use App\Services\Chat\ConversationService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private readonly ConversationService $conversations)
    {
    }

    public function index(Request $request, Conversation $conversation)
    {
        if (! $request->user()->can('view', $conversation)) {
            return response()->json(['message' => "Vous n'avez pas accès à cette conversation."], 403);
        }

        // Plus récent en premier (pagination "charger plus ancien") ; le
        // front inverse l'ordre de la page pour l'affichage chronologique.
        $messages = $conversation->messages()
            ->orderByDesc('id')
            ->paginate(30);

        return MessageResource::collection($messages);
    }

    public function store(StoreMessageRequest $request, Conversation $conversation)
    {
        if (! $request->user()->can('sendMessage', $conversation)) {
            return response()->json(['message' => "Vous n'avez pas accès à cette conversation."], 403);
        }

        $message = $this->conversations->sendMessage($conversation, $request->user(), $request->validated());

        return (new MessageResource($message))->response()->setStatusCode(201);
    }
}
