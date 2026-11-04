<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Advisor\AdviseRequest;
use App\Services\AI\ConversationAdvisorService;
use Illuminate\Http\JsonResponse;

class AdvisorController extends Controller
{
    public function __construct(private readonly ConversationAdvisorService $advisor) {}

    public function advise(AdviseRequest $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->advisor->advise($request->string('message')->toString())]);
    }
}
