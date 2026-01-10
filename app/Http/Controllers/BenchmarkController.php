<?php

namespace App\Http\Controllers;

use App\Models\HashBenchmark;
use App\Services\HashingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BenchmarkController extends Controller
{
    protected $hashingService;

    public function __construct(HashingService $hashingService)
    {
        $this->hashingService = $hashingService;
    }

    /**
     * Show benchmark page
     */
    public function index()
    {
        $recentBenchmarks = HashBenchmark::orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $averages = HashBenchmark::selectRaw('
                algorithm,
                operation_type,
                AVG(execution_time) as avg_time,
                AVG(memory_used) as avg_memory,
                COUNT(*) as total_tests
            ')
            ->groupBy('algorithm', 'operation_type')
            ->get();

        // Get supported algorithms info
        $supportedAlgorithms = $this->hashingService->getSupportedAlgorithms();
        $algorithmInfo = [];

        foreach ($supportedAlgorithms as $algo) {
        $algorithmInfo[$algo['id']] = $algo; // ✅ Simpan seluruh data
        }

        return view('benchmark', compact('recentBenchmarks', 'averages', 'supportedAlgorithms', 'algorithmInfo'));
    }

    /**
     * Run benchmark test
     */
public function runTest(Request $request)
{
    // Increase time limit for large iterations
    set_time_limit(600); // 10 minutes
    ini_set('memory_limit', '512M');
    
    try {
        $password = $request->input('password', 'TestPassword123!');
        $iterations = min((int)$request->input('iterations', 10), 100); // Max 100 iterations
        
        // Hanya gunakan algoritma yang tersedia
        $algorithms = $this->hashingService->getSupportedAlgorithms();
        
        if (empty($algorithms)) {
            return response()->json([
                'success' => false,
                'error' => 'No supported hashing algorithms found on this server.'
            ], 500);
        }
        
        $results = [];
        
        foreach ($algorithms as $algo) {
            $algorithm = $algo['id']; // ✅ Ambil ID string (bcrypt, argon2id, scrypt)
            
            try {
                $hashTimes = [];
                $verifyTimes = [];
                $memoryUsages = [];
                $hashedPassword = null;
                
                for ($i = 0; $i < $iterations; $i++) {
                    // Test hashing
                    $hashResult = $this->hashingService->hashPassword($password, $algorithm);
                    $hashTimes[] = $hashResult['execution_time'];
                    $memoryUsages[] = $hashResult['memory_used'];
                    
                    if ($i === 0) {
                        $hashedPassword = $hashResult['hash'];
                    }
                    
                    // Save benchmark
                    HashBenchmark::create([
                        'algorithm' => $algorithm,
                        'operation_type' => 'hash',
                        'execution_time' => $hashResult['execution_time'],
                        'memory_used' => $hashResult['memory_used'],
                        'parameters' => json_encode($algo) // ✅ Simpan info lengkap
                    ]);
                    
                    // Test verification
                    if ($hashedPassword) {
                        $verifyResult = $this->hashingService->verifyPassword(
                            $password,
                            $hashedPassword,
                            $algorithm
                        );
                        $verifyTimes[] = $verifyResult['execution_time'];
                        
                        // Save verification benchmark
                        HashBenchmark::create([
                            'algorithm' => $algorithm,
                            'operation_type' => 'verify',
                            'execution_time' => $verifyResult['execution_time'],
                            'memory_used' => 0,
                            'parameters' => json_encode($algo)
                        ]);
                    }
                }
                
                $results[$algorithm] = [
                    'algorithm' => $algorithm,
                    'name' => $algo['name'],
                    'hash' => [
                        'avg' => array_sum($hashTimes) / count($hashTimes),
                        'min' => min($hashTimes),
                        'max' => max($hashTimes)
                    ],
                    'verify' => [
                        'avg' => count($verifyTimes) > 0 ? array_sum($verifyTimes) / count($verifyTimes) : 0,
                        'min' => count($verifyTimes) > 0 ? min($verifyTimes) : 0,
                        'max' => count($verifyTimes) > 0 ? max($verifyTimes) : 0
                    ],
                    'memory' => [
                        'avg' => array_sum($memoryUsages) / count($memoryUsages),
                        'max' => max($memoryUsages)
                    ],
                    'iterations' => $iterations
                ];
                
            } catch (\Exception $e) {
                \Log::error("Benchmark failed for {$algorithm}: " . $e->getMessage());
                
                $results[$algorithm] = [
                    'algorithm' => $algorithm,
                    'name' => $algo['name'],
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return response()->json([
            'success' => true,
            'results' => $results,
            'iterations' => $iterations
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Benchmark error: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Get benchmark statistics
     */
    public function getStatistics()
    {
        $stats = HashBenchmark::selectRaw('
                algorithm,
                operation_type,
                COUNT(*) as total_tests,
                AVG(execution_time) as avg_time,
                MIN(execution_time) as min_time,
                MAX(execution_time) as max_time,
                AVG(memory_used) as avg_memory
            ')
            ->groupBy('algorithm', 'operation_type')
            ->get();

        return response()->json($stats);
    }

    /**
     * Clear benchmark data
     */
    public function clearBenchmarks()
    {
        HashBenchmark::truncate();
        return back()->with('success', 'Benchmark data cleared successfully');
    }

    /**
     * Get supported algorithms
     */
    public function getSupportedAlgorithms()
    {
        $algorithms = $this->hashingService->getSupportedAlgorithms();
        $info = [];
        
        foreach ($algorithms as $algo) {
            $info[$algo] = $this->hashingService->getAlgorithmInfo($algo);
        }

        return response()->json([
            'supported' => $algorithms,
            'info' => $info
        ]);
    }
}