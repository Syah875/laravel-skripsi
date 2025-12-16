@extends('layouts.app')

@section('title', 'Benchmark')

@section('content')
<div class="max-w-7xl mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">Algorithm Benchmark</h1>

    <!-- Benchmark Controls -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <h3 class="text-xl font-bold mb-4">Run New Benchmark</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-gray-700 font-medium mb-2">Test Password</label>
                <input type="text" id="testPassword" value="TestPassword123!" 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-gray-700 font-medium mb-2">Iterations</label>
                <input type="number" id="iterations" value="10" min="1" max="100"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-end">
                <button onclick="runBenchmark()" 
                        class="w-full bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">
                    <i class="fas fa-play mr-2"></i> Run Benchmark
                </button>
            </div>
        </div>
        
        <!-- Progress Bar -->
        <div id="progressBar" class="hidden mt-4">
            <div class="bg-gray-200 rounded-full h-4 overflow-hidden">
                <div id="progressFill" class="bg-blue-500 h-full transition-all duration-300" style="width: 0%"></div>
            </div>
            <p id="progressText" class="text-center text-gray-600 mt-2">Starting...</p>
        </div>
    </div>

    <!-- Results -->
    <div id="resultsContainer" class="hidden">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Argon2id Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4 text-purple-600">
                    <i class="fas fa-shield-alt"></i> Argon2id
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-600">Hash Time (avg)</p>
                        <p class="text-2xl font-bold" id="argon2id-hash-avg">-</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Verify Time (avg)</p>
                        <p class="text-xl font-semibold" id="argon2id-verify-avg">-</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Memory Usage</p>
                        <p class="text-lg" id="argon2id-memory">-</p>
                    </div>
                </div>
            </div>

            <!-- Bcrypt Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4 text-blue-600">
                    <i class="fas fa-lock"></i> Bcrypt
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-600">Hash Time (avg)</p>
                        <p class="text-2xl font-bold" id="bcrypt-hash-avg">-</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Verify Time (avg)</p>
                        <p class="text-xl font-semibold" id="bcrypt-verify-avg">-</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Memory Usage</p>
                        <p class="text-lg" id="bcrypt-memory">-</p>
                    </div>
                </div>
            </div>

            <!-- Scrypt Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4 text-green-600">
                    <i class="fas fa-key"></i> Scrypt
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-600">Hash Time (avg)</p>
                        <p class="text-2xl font-bold" id="scrypt-hash-avg">-</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Verify Time (avg)</p>
                        <p class="text-xl font-semibold" id="scrypt-verify-avg">-</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Memory Usage</p>
                        <p class="text-lg" id="scrypt-memory">-</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comparison Table -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h3 class="text-xl font-bold mb-4">Detailed Comparison</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Algorithm</th>
                            <th class="px-4 py-3 text-left">Hash Min</th>
                            <th class="px-4 py-3 text-left">Hash Avg</th>
                            <th class="px-4 py-3 text-left">Hash Max</th>
                            <th class="px-4 py-3 text-left">Verify Avg</th>
                            <th class="px-4 py-3 text-left">Winner</th>
                        </tr>
                    </thead>
                    <tbody id="comparisonTable" class="divide-y divide-gray-200">
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Historical Statistics -->
    @if($averages->count() > 0)
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold">Historical Statistics</h3>
            <form action="{{ route('benchmark.clear') }}" method="POST" 
                  onsubmit="return confirm('Are you sure you want to clear all benchmark data?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-500 hover:text-red-700 text-sm">
                    <i class="fas fa-trash"></i> Clear Data
                </button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">Algorithm</th>
                        <th class="px-4 py-3 text-left">Operation</th>
                        <th class="px-4 py-3 text-left">Total Tests</th>
                        <th class="px-4 py-3 text-left">Avg Time (ms)</th>
                        <th class="px-4 py-3 text-left">Avg Memory (KB)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($averages as $stat)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ strtoupper($stat->algorithm) }}</td>
                        <td class="px-4 py-3">{{ ucfirst($stat->operation_type) }}</td>
                        <td class="px-4 py-3">{{ $stat->total_tests }}</td>
                        <td class="px-4 py-3">{{ number_format($stat->avg_time, 2) }}</td>
                        <td class="px-4 py-3">{{ number_format($stat->avg_memory, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
async function runBenchmark() {
    const password = document.getElementById('testPassword').value;
    const iterations = document.getElementById('iterations').value;
    const progressBar = document.getElementById('progressBar');
    const progressFill = document.getElementById('progressFill');
    const progressText = document.getElementById('progressText');
    const resultsContainer = document.getElementById('resultsContainer');
    
    // Show progress bar
    progressBar.classList.remove('hidden');
    resultsContainer.classList.add('hidden');
    
    progressFill.style.width = '30%';
    progressText.textContent = 'Running benchmarks...';
    
    try {
        const response = await fetch('{{ route("benchmark.run") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ password, iterations })
        });
        
        progressFill.style.width = '70%';
        progressText.textContent = 'Processing results...';
        
        const data = await response.json();
        
        progressFill.style.width = '100%';
        progressText.textContent = 'Complete!';
        
        // Display results
        displayResults(data.results);
        
        // Hide progress bar after a delay
        setTimeout(() => {
            progressBar.classList.add('hidden');
            progressFill.style.width = '0%';
        }, 1000);
        
    } catch (error) {
        alert('Error running benchmark: ' + error.message);
        progressBar.classList.add('hidden');
    }
}

function displayResults(results) {
    const algorithms = ['argon2id', 'bcrypt', 'scrypt'];
    
    algorithms.forEach(algo => {
        const data = results[algo];
        document.getElementById(`${algo}-hash-avg`).textContent = 
            data.hash.avg.toFixed(2) + ' ms';
        document.getElementById(`${algo}-verify-avg`).textContent = 
            data.verify.avg.toFixed(2) + ' ms';
        document.getElementById(`${algo}-memory`).textContent = 
            data.memory.avg.toFixed(2) + ' KB';
    });
    
    // Fill comparison table
    const tbody = document.getElementById('comparisonTable');
    tbody.innerHTML = '';
    
    let fastest = { algo: '', time: Infinity };
    
    algorithms.forEach(algo => {
        const data = results[algo];
        if (data.hash.avg < fastest.time) {
            fastest = { algo, time: data.hash.avg };
        }
        
        const row = `
            <tr class="${algo === fastest.algo ? 'bg-green-50' : ''}">
                <td class="px-4 py-3 font-medium">${algo.toUpperCase()}</td>
                <td class="px-4 py-3">${data.hash.min.toFixed(2)} ms</td>
                <td class="px-4 py-3">${data.hash.avg.toFixed(2)} ms</td>
                <td class="px-4 py-3">${data.hash.max.toFixed(2)} ms</td>
                <td class="px-4 py-3">${data.verify.avg.toFixed(2)} ms</td>
                <td class="px-4 py-3">
                    ${algo === fastest.algo ? '<span class="text-green-600 font-semibold"><i class="fas fa-trophy"></i> Fastest</span>' : ''}
                </td>
            </tr>
        `;
        tbody.innerHTML += row;
    });
    
    document.getElementById('resultsContainer').classList.remove('hidden');
}
</script>
@endpush
@endsection