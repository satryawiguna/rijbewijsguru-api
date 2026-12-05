<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\OAuthTokenRequest;
use Illuminate\Http\Request;

/**
 * @tags Auth Client
 */
class OAuthTokenController
{
    /**
     * Get Passport Access Token
     *
     *
     * @response 200 scenario="Success" {
     *   "token_type": "Bearer",
     *   "expires_in": 3600,
     *   "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..."
     * }
     * @response 401 scenario="Invalid credentials" {
     *   "error": "invalid_client",
     *   "error_description": "Client authentication failed",
     *   "message": "Client authentication failed"
     * }
     *
     * @unauthenticated
     */
    public function issueToken(OAuthTokenRequest $request)
    {
        // Validate the request using OAuthTokenRequest rules
        $validated = $request->validated();

        // Make an internal request to Passport's token endpoint
        $tokenRequest = Request::create(
            '/oauth/token',
            'POST',
            $validated
        );

        return app()->handle($tokenRequest);
    }
}
