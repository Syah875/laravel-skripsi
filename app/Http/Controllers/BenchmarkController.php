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
            $algorithmInfo[$algo] = $this->hashingService->getAlgorithmInfo($algo);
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

            foreach ($algorithms as $algorithm) {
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
                            'parameters' => json_encode($this->hashingService->getAlgorithmInfo($algorithm))
                        ]);

                        // Test verification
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
                            'memory_used' => $verifyResult['memory_used'],
                            'parameters' => json_encode($this->hashingService->getAlgorithmInfo($algorithm))
                        ]);
                    }

                    $results[$algorithm] = [
                        'hash' => [
                            'avg' => array_sum($hashTimes) / count($hashTimes),
                            'min' => min($hashTimes),
                            'max' => max($hashTimes),
                        ],
                        'verify' => [
                            'avg' => array_sum($verifyTimes) / count($verifyTimes),
                            'min' => min($verifyTimes),
                            'max' => max($verifyTimes),
                        ],
                        'memory' => [
                            'avg' => array_sum($memoryUsages) / count($memoryUsages),
                        ],
                        'info' => $this->hashingService->getAlgorithmInfo($algorithm)
                    ];
                } catch (\Exception $e) {
                    Log::error("Benchmark error for $algorithm: " . $e->getMessage());
                    $results[$algorithm] = [
                        'error' => $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'results' => $results,
                'iterations' => $iterations,
                'supported_algorithms' => $algorithms
            ]);
        } catch (\Exception $e) {
            Log::error("Benchmark test error: " . $e->getMessage());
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