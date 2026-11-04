<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agents\SubmitCertificationRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function submitCertification(SubmitCertificationRequest $request): JsonResponse
    {
        $paths = [];
        foreach (['professional_card', 'identity_document', 'accreditation'] as $field) {
            $paths[$field] = $request->file($field)->store("agent-certifications/{$request->user()->id}", 'local');
        }

        $request->user()->forceFill([
            'agent_certification_documents' => $paths,
            'agent_certification_status' => 'pending',
        ])->save();

        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'pending',
                'sla_hours' => 48,
                'badge' => false,
            ],
        ], 202);
    }

    public function review(Request $request, User $user): JsonResponse
    {
        $request->validate(['status' => ['required', 'in:certified,rejected']]);

        $status = $request->string('status')->toString();
        $user->forceFill([
            'agent_certification_status' => $status,
            'agent_certified_at' => $status === 'certified' ? now() : null,
        ])->save();

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'status' => $user->agent_certification_status,
                'badge' => $user->agent_certification_status === 'certified',
                'sla_hours' => 48,
            ],
        ]);
    }
}
