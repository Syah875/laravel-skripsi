<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class HashingService
{
    /**
     * Hash password dengan algoritma yang dipilih
     */
    public function hashPassword(string $password, string $algorithm): array
    {
        $start = microtime(true);
        $memoryBefore = memory_get_usage();
        
        try {
            $hash = match ($algorithm) {
                'bcrypt' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                
                'argon2id' => password_hash($password, PASSWORD_ARGON2ID, [
                    'memory_cost' => 65536,  // 64 MB
                    'time_cost' => 4,
                    'threads' => 1
                ]),
                
                'scrypt' => $this->hashWithScrypt($password),
                
                default => throw new \RuntimeException("Algorithm '$algorithm' not supported. Use: bcrypt, argon2id, or scrypt"),
            };
            
            $executionTime = (microtime(true) - $start) * 1000; // Convert to milliseconds
            $memoryUsed = memory_get_usage() - $memoryBefore;
            
            // Log untuk debugging dan research
            Log::info('Password hashed successfully', [
                'algorithm' => $algorithm,
                'hash_prefix' => substr($hash, 0, 15),
                'execution_time_ms' => number_format($executionTime, 4),
                'memory_used_bytes' => $memoryUsed
            ]);
            
            return [
                'hash' => $hash,
                'execution_time' => $executionTime,
                'memory_used' => $memoryUsed,
                'algorithm' => $algorithm,
                'hash_length' => strlen($hash),
                'success' => true
            ];
            
        } catch (\Exception $e) {
            Log::error('Password hashing failed', [
                'algorithm' => $algorithm,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
  /**
 * Hash password menggunakan Scrypt
 * Menggunakan scrypt salsa20/8 (format $7$)
 */
protected function hashWithScrypt(string $password): string
{
    // Generate random salt
    $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_SALTBYTES);
    
    // Derive key menggunakan scrypt dengan parameters yang tepat
    $derivedKey = sodium_crypto_pwhash_scryptsalsa208sha256(
        64,  // Output length (64 bytes)
        $password,
        $salt,
        SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_OPSLIMIT_INTERACTIVE,   // 524288
        SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_MEMLIMIT_INTERACTIVE    // 16777216 (16 MB)
    );
    
    // Format hash string sesuai format Modular Crypt Format (MCF)
    // Format: $7$params$salt$hash
    $saltBase64 = rtrim(base64_encode($salt), '=');
    $keyBase64 = rtrim(base64_encode($derivedKey), '=');
    
    // Encode parameters (N=16384, r=8, p=1)
    $N = 16384;
    $r = 8;
    $p = 1;
    $params = base64_encode(pack('N3', $N, $r, $p));
    $params = rtrim($params, '=');
    
    $hash = sprintf(
        '$7$%s$%s$%s',
        $params,
        $saltBase64,
        $keyBase64
    );
    
    Log::info('Scrypt hash details', [
        'N' => $N,
        'r' => $r,
        'p' => $p,
        'opslimit' => SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_OPSLIMIT_INTERACTIVE,
        'memlimit' => SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_MEMLIMIT_INTERACTIVE,
        'hash_prefix' => substr($hash, 0, 15),
        'salt_length' => strlen($salt),
        'key_length' => strlen($derivedKey)
    ]);
    
    return $hash;
}
    
    /**
     * Verify password terhadap hash
     * Mendukung Bcrypt, Argon2id, dan Scrypt
     */
    public function verifyPassword(string $password, string $hash, string $algorithm = null): array
    {
        $start = microtime(true);
        
        try {
            // Auto-detect algorithm dari hash format jika tidak disediakan
            if (!$algorithm) {
                $algorithm = $this->detectAlgorithm($hash);
            }
            
            Log::info('Password verification attempt', [
                'algorithm' => $algorithm,
                'hash_prefix' => substr($hash, 0, 15)
            ]);
            
            // Verify berdasarkan algoritma
            $isValid = match ($algorithm) {
                'bcrypt', 'argon2id' => password_verify($password, $hash),
                'scrypt' => $this->verifyScryptHash($password, $hash),
                default => password_verify($password, $hash), // Fallback
            };
            
            $executionTime = (microtime(true) - $start) * 1000;
            
            Log::info('Password verification completed', [
                'algorithm' => $algorithm,
                'is_valid' => $isValid,
                'execution_time_ms' => number_format($executionTime, 4)
            ]);
            
            return [
                'is_valid' => $isValid,
                'execution_time' => $executionTime,
                'algorithm' => $algorithm,
                'success' => true
            ];
            
        } catch (\Exception $e) {
            Log::error('Password verification failed', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'is_valid' => false,
                'execution_time' => 0,
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
 /**
 * Verify Scrypt hash
 */
protected function verifyScryptHash(string $password, string $hash): bool
{
    // Parse hash format: $7$params$salt$key
    if (!str_starts_with($hash, '$7$')) {
        return false;
    }
    
    $parts = explode('$', $hash);
    if (count($parts) !== 5) {
        return false;
    }
    
    [, , $paramsEncoded, $saltEncoded, $expectedKeyEncoded] = $parts;
    
    // Decode parameters (meskipun kita tidak pakai, untuk validasi saja)
    $paramsDecoded = base64_decode($paramsEncoded . str_repeat('=', (4 - strlen($paramsEncoded) % 4) % 4));
    $params = unpack('N3', $paramsDecoded);
    [$N, $r, $p] = array_values($params);
    
    // Decode salt
    $salt = base64_decode($saltEncoded . str_repeat('=', (4 - strlen($saltEncoded) % 4) % 4));
    
    // Derive key dengan password yang diinput
    $derivedKey = sodium_crypto_pwhash_scryptsalsa208sha256(
        64,
        $password,
        $salt,
        SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_OPSLIMIT_INTERACTIVE,
        SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_MEMLIMIT_INTERACTIVE
    );
    
    // Encode derived key
    $derivedKeyEncoded = rtrim(base64_encode($derivedKey), '=');
    
    // Compare dengan expected key (timing-safe comparison)
    return hash_equals($expectedKeyEncoded, $derivedKeyEncoded);
}
    
    /**
     * Detect algoritma hashing dari format hash string
     */
    protected function detectAlgorithm(string $hash): string
    {
        return match (true) {
            str_starts_with($hash, '$argon2id$') => 'argon2id',
            str_starts_with($hash, '$argon2i$') => 'argon2id',
            str_starts_with($hash, '$7$') => 'scrypt',
            str_starts_with($hash, '$2y$') => 'bcrypt',
            str_starts_with($hash, '$2a$') => 'bcrypt',
            str_starts_with($hash, '$2b$') => 'bcrypt',
            default => 'unknown',
        };
    }
    
    /**
     * Compare semua algoritma untuk benchmarking
     */
    public function compareAllAlgorithms(string $password): array
    {
        $results = [];
        
        foreach (['bcrypt', 'argon2id', 'scrypt'] as $algo) {
            try {
                $results[$algo] = $this->hashPassword($password, $algo);
            } catch (\Exception $e) {
                $results[$algo] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Get informasi detail algoritma
     */
    public function getAlgorithmInfo(string $algorithm): array
    {
        return match ($algorithm) {
            'bcrypt' => [
                'name' => 'Bcrypt',
                'description' => 'Industry standard password hashing algorithm',
                'cost' => 12,
                'security_level' => 'High',
                'year_introduced' => 1999,
                'recommended' => true
            ],
            'argon2id' => [
                'name' => 'Argon2id',
                'description' => 'Winner of Password Hashing Competition 2015',
                'memory_cost' => '64 MB',
                'time_cost' => 4,
                'threads' => 1,
                'security_level' => 'Very High',
                'year_introduced' => 2015,
                'recommended' => true
            ],
            'scrypt' => [
                'name' => 'Scrypt',
                'description' => 'Memory-hard key derivation function (Salsa20/8)',
                'N' => 16384,
                'r' => 8,
                'p' => 1,
                'security_level' => 'High',
                'year_introduced' => 2009,
                'recommended' => true
            ],
            default => [
                'name' => 'Unknown',
                'description' => 'Algorithm not recognized',
                'recommended' => false
            ]
        };
    }
/**
 * Get list of supported algorithms
 */
public function getSupportedAlgorithms(): array
{
    return [
        [
            'id' => 'bcrypt',
            'name' => 'Bcrypt',
            'description' => 'Industry standard password hashing',
            'security_level' => 'High',
            'year_introduced' => 1999,
            'recommended' => true
        ],
        [
            'id' => 'argon2id',
            'name' => 'Argon2id',
            'description' => 'Winner of Password Hashing Competition 2015',
            'security_level' => 'Very High',
            'year_introduced' => 2015,
            'recommended' => true
        ],
        [
            'id' => 'scrypt',
            'name' => 'Scrypt',
            'description' => 'Memory-hard key derivation function',
            'security_level' => 'High',
            'year_introduced' => 2009,
            'recommended' => true
        ]
    ];
}
}