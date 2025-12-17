<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class HashingService
{
    public function hashPassword(string $password, string $algorithm): array
    {
        // Validasi algoritma tersedia
        if (!$this->isAlgorithmSupported($algorithm)) {
            throw new \RuntimeException("Algorithm $algorithm is not supported on this server. Please check PHP extensions.");
        }

        // Force garbage collection dan reset peak
        gc_collect_cycles();
        memory_reset_peak_usage();
        
        $startTime = microtime(true);
        
        try {
            $hashedPassword = match($algorithm) {
                'argon2id' => $this->hashWithArgon2id($password),
                'bcrypt' => $this->hashWithBcrypt($password),
                'scrypt' => $this->hashWithScrypt($password),
                default => throw new \InvalidArgumentException("Unsupported algorithm: $algorithm")
            };
        } catch (\Exception $e) {
            Log::error("Hashing error for $algorithm: " . $e->getMessage());
            throw new \RuntimeException("Failed to hash with $algorithm: " . $e->getMessage());
        }
        
        $endTime = microtime(true);
        $memoryPeak = memory_get_peak_usage(true); // Get peak memory during operation
        
        // Calculate approximate memory based on algorithm
        $memoryUsed = $this->estimateMemoryUsage($algorithm, $memoryPeak);
        
        return [
            'hash' => $hashedPassword,
            'execution_time' => ($endTime - $startTime) * 1000, // milliseconds
            'memory_used' => $memoryUsed, // KB
            'algorithm' => $algorithm
        ];
    }

    private function estimateMemoryUsage(string $algorithm, int $peakBytes): float
    {
        // Convert to KB and add algorithm-specific estimates
        $baseMemory = $peakBytes / 1024;
        
        return match($algorithm) {
            'argon2id' => max($baseMemory, 65536), // Minimum 64 MB untuk Argon2id
            'bcrypt' => max($baseMemory, 1024), // Minimum 1 MB untuk Bcrypt
            'scrypt' => max($baseMemory, 16384), // Minimum 16 MB untuk Scrypt (cost 14)
            default => $baseMemory
        };
    }

    public function verifyPassword(string $password, string $hash, string $algorithm): array
    {
        // Force garbage collection
        gc_collect_cycles();
        memory_reset_peak_usage();
        
        $startTime = microtime(true);
        
        try {
            $isValid = Hash::check($password, $hash);
        } catch (\Exception $e) {
            Log::error("Verification error: " . $e->getMessage());
            $isValid = false;
        }
        
        $endTime = microtime(true);
        $memoryPeak = memory_get_peak_usage(true);
        
        return [
            'is_valid' => $isValid,
            'execution_time' => ($endTime - $startTime) * 1000,
            'memory_used' => $memoryPeak / 1024, // KB
            'algorithm' => $algorithm
        ];
    }

    private function hashWithArgon2id(string $password): string
    {
        if (!defined('PASSWORD_ARGON2ID')) {
            throw new \RuntimeException('Argon2id is not available. PHP must be compiled with libargon2.');
        }

        return Hash::driver('argon2id')->make($password, [
            'memory' => 65536, // 64 MB
            'time' => 4,
            'threads' => 2,
        ]);
    }

    private function hashWithBcrypt(string $password): string
    {
        return Hash::driver('bcrypt')->make($password, [
            'rounds' => 12,
        ]);
    }

    private function hashWithScrypt(string $password): string
    {
        if (!defined('PASSWORD_SCRYPT') && !extension_loaded('scrypt')) {
            throw new \RuntimeException('Scrypt is not available. Requires PHP 7.2+ with scrypt support.');
        }

        // Gunakan scrypt_hash jika PASSWORD_SCRYPT tidak tersedia tapi extension loaded
        if (defined('PASSWORD_SCRYPT')) {
            return password_hash($password, PASSWORD_SCRYPT, [
                'cost' => 14,
            ]);
        } else {
            // Fallback menggunakan fungsi scrypt langsung
            $salt = random_bytes(32);
            $hash = scrypt($password, $salt, 16384, 8, 1, 64);
            return base64_encode($salt . $hash);
        }
    }

    public function getAlgorithmInfo(string $algorithm): array
    {
        return match($algorithm) {
            'argon2id' => [
                'name' => 'Argon2id',
                'memory' => '64 MB',
                'time_cost' => 4,
                'threads' => 2,
                'description' => 'Hybrid version combining Argon2i and Argon2d',
                'supported' => $this->isAlgorithmSupported('argon2id')
            ],
            'bcrypt' => [
                'name' => 'Bcrypt',
                'rounds' => 12,
                'description' => 'Based on Blowfish cipher',
                'supported' => $this->isAlgorithmSupported('bcrypt')
            ],
            'scrypt' => [
                'name' => 'Scrypt',
                'cost' => 14,
                'description' => 'Memory-hard function',
                'supported' => $this->isAlgorithmSupported('scrypt')
            ],
            default => []
        };
    }

    public function isAlgorithmSupported(string $algorithm): bool
    {
        return match($algorithm) {
            'argon2id' => defined('PASSWORD_ARGON2ID'),
            'bcrypt' => defined('PASSWORD_BCRYPT'),
            'scrypt' => defined('PASSWORD_SCRYPT') || extension_loaded('scrypt'),
            default => false
        };
    }

    public function getSupportedAlgorithms(): array
    {
        $algorithms = ['argon2id', 'bcrypt', 'scrypt'];
        return array_filter($algorithms, fn($algo) => $this->isAlgorithmSupported($algo));
    }
}