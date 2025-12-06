<?php

namespace Core\Services;

use League\OAuth2\Client\Provider\Google;
use League\OAuth2\Client\Provider\GoogleUser;

class GoogleAuthService
{
    private Google $provider;

    public function __construct()
    {
        $config = require dirname(__DIR__, 2) . '/config/google.php';
        
        $this->provider = new Google([
            'clientId'     => $config['client_id'],
            'clientSecret' => $config['client_secret'],
            'redirectUri'  => $config['redirect_uri'],
        ]);
    }

    public function getAuthUrl(): string
    {
        return $this->provider->getAuthorizationUrl([
            'scope' => ['email', 'profile']
        ]);
    }

    public function getState(): string
    {
        return $this->provider->getState();
    }

    public function getUser(string $code): ?GoogleUser
    {
        try {
            $token = $this->provider->getAccessToken('authorization_code', [
                'code' => $code
            ]);

            return $this->provider->getResourceOwner($token);
            
        } catch (\Exception $e) {
            error_log("Google OAuth Error: " . $e->getMessage());
            return null;
        }
    }

    public function validateState(string $state): bool
    {
        return hash_equals($_SESSION['oauth2state'], $state);
    }
}