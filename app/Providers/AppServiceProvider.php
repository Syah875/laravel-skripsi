<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Auth\Authenticatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register custom auth provider untuk multi-algorithm
        Auth::provider('multi-algorithm', function ($app, array $config) {
            return new MultiAlgorithmUserProvider(
                $app['hash'],
                $config['model']
            );
        });
    }
}

/**
 * Custom User Provider - Support Argon2id, Bcrypt, Scrypt
 */
class MultiAlgorithmUserProvider extends EloquentUserProvider
{
    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        $plain = $credentials['password'];
        $hashedPassword = $user->getAuthPassword();
        
        if ($this->isArgon2id($hashedPassword)) {
            return password_verify($plain, $hashedPassword);
        } 
        elseif ($this->isScrypt($hashedPassword)) {
            try {
                return sodium_crypto_pwhash_str_verify($hashedPassword, $plain);
            } catch (\Exception $e) {
                return false;
            }
        } 
        elseif ($this->isBcrypt($hashedPassword)) {
            return $this->hasher->check($plain, $hashedPassword);
        }
        
        return $this->hasher->check($plain, $hashedPassword);
    }
    
    protected function isArgon2id(string $hash): bool
    {
        return str_starts_with($hash, '$argon2id$') || 
               str_starts_with($hash, '$argon2i$');
    }
    
    protected function isScrypt(string $hash): bool
    {
        return str_starts_with($hash, '$7$');
    }
    
    protected function isBcrypt(string $hash): bool
    {
        return str_starts_with($hash, '$2y$') || 
               str_starts_with($hash, '$2a$') ||
               str_starts_with($hash, '$2b$');
    }
}