<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\System\Actions\IntegrationTokens;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\IntegrationTokenRequest;
use App\Http\Resources\System\IntegrationTokenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Token integrasi (service account). Otorisasi: can:system.configure di route. */
class IntegrationTokenController extends Controller
{
    public function __construct(private readonly IntegrationTokens $tokens) {}

    public function index(): AnonymousResourceCollection
    {
        return IntegrationTokenResource::collection($this->tokens->list());
    }

    /** Plaintext token hanya dikembalikan SEKALI di respons ini. */
    public function store(IntegrationTokenRequest $request): JsonResponse
    {
        $new = $this->tokens->issue($request->validated('name'), $request->validated('abilities'), $request->days(), $request->user());

        return (new IntegrationTokenResource($new->accessToken->tokenable->load('tokens')))
            ->additional(['meta' => ['token' => $new->plainTextToken, 'token_type' => 'Bearer']])
            ->response()->setStatusCode(201);
    }

    public function destroy(Request $request, string $token): Response
    {
        $this->tokens->revoke($this->tokens->find($token), $request->user());

        return response()->noContent();
    }
}
