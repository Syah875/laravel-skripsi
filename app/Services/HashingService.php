<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class HashingService
{
    public function hashPassword(string $password, string $algorithm): array
    {
        $startTime = microtime(true);
        $memoryBefore = memory_get_usage();
        
        $hashedPassword = match($algorithm) {
            'argon2id' => $this->hashWithArgon2id($password),
            'bcrypt' => $this->hashWithBcrypt($password),
            'scrypt' => $this->hashWithScrypt($password),
            default => throw new \InvalidArgumentException("Unsupported algorithm: $algorithm")
        };
        
        $endTime = microtime(true);
        $memoryAfter = memory_get_usage();
        
        return [
            'hash' => $hashedPassword,
            'execution_time' => ($endTime - $startTime) * 1000,
            'memory_used' => ($memoryAfter - $memoryBefore) / 1024,
            'algorithm' => $algorithm
        ];
    }

    public function verifyPassword(string $password, string $hash, string $algorithm): array
    {
        $startTime = microtime(true);
        $memoryBefore = memory_get_usage();
        
        $isValid = Hash::check($password, $hash);
        
        $endTime = microtime(true);
        $memoryAfter = memory_get_usage();
        
        return [
            'is_valid' => $isValid,
            'execution_time' => ($endTime - $startTime) * 1000,
            'memory_used' => ($memoryAfter - $memoryBefore) / 1024,
            'algorithm' => $algorithm
        ];
    }

    private function hashWithArgon2id(string $password): string
    {
        return Hash::driver('argon2id')->make($password, [
            'memory' => 65536,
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
        return password_hash($password, PASSWORD_SCRYPT, [
            'cost' => 14,
        ]);
    }

    public function getAlgorithmInfo(string $algorithm): array
    {
        return match($algorithm) {
            'argon2id' => [
                'name' => 'Argon2id',
                'memory' => '64 MB',
                'time_cost' => 4,
                'threads' => 2,
                'description' => 'Hybrid version combining Argon2i and Argon2d'
            ],
            'bcrypt' => [
                'name' => 'Bcrypt',
                'rounds' => 12,
                'description' => 'Based on Blowfish cipher'
            ],
            'scrypt' => [
                'name' => 'Scrypt',
                'cost' => 14,
                'description' => 'Memory-hard function'
            ],
            default => []
        };
    }
}