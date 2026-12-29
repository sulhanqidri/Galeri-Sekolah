<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use App\Support\Live\LivePublishToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LivePublishTokenController extends Controller
{
    /**
     * Mint a short-lived, encrypted publish token for an authorized operator.
     */
    public function issue(Request $request, LivePublishToken $tokens): JsonResponse
    {
        $user = $request->user();

        abort_unless($user, Response::HTTP_UNAUTHORIZED);

        return response()->json([
            'token' => $tokens->issue($user),
            'expires_in' => max(30, (int) config('live.publish_token_ttl_seconds', 120)),
            'whip_path' => config('live.whip_path'),
        ], Response::HTTP_OK, [
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Nginx auth_request endpoint. The bearer token is validated server-side
     * before Nginx forwards the initial WHIP publish request to MediaMTX.
     */
    public function authorizePublish(Request $request, LivePublishToken $tokens): Response
    {
        abort_unless($tokens->isValid($request->bearerToken()), Response::HTTP_UNAUTHORIZED);

        return response()->noContent(Response::HTTP_NO_CONTENT, [
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
        ]);
    }
}
