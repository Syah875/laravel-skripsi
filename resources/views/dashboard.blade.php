@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">Dashboard</h1>

    <!-- Welcome Card -->
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-2">Welcome, {{ auth()->user()->name }}!</h2>
        <p class="text-blue-100">Your account is secured with {{ strtoupper(auth()->user()->hash_algorithm) }} hashing algorithm</p>
    </div>

    <!-- User Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Hash Algorithm</p>
                    <p class="text-2xl font-bold text-gray-800">{{ strtoupper(auth()->user()->hash_algorithm) }}</p>
                </div>
                <div class="bg-blue-100 p-3 rounded-full">
                    <i class="fas fa-shield-alt text-blue-500 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Hash Time</p>
                    <p class="text-2xl font-bold text-gray-800">
                        {{ number_format(auth()->user()->hash_time, 2) }} ms
                    </p>
                </div>
                <div class="bg-green-100 p-3 rounded-full">
                    <i class="fas fa-clock text-green-500 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Memory Used</p>
                    <p class="text-2xl font-bold text-gray-800">
                        {{ number_format(auth()->user()->memory_used, 2) }} KB
                    </p>
                </div>
                <div class="bg-purple-100 p-3 rounded-full">
                    <i class="fas fa-memory text-purple-500 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Algorithm Comparison -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <h3 class="text-xl font-bold mb-4">Algorithm Comparison</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Algorithm</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Description</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Key Features</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr class="{{ auth()->user()->hash_algorithm == 'argon2id' ? 'bg-blue-50' : '' }}">
                        <td class="px-4 py-3 font-medium">Argon2id</td>
                        <td class="px-4 py-3 text-sm">Winner of Password Hashing Competition (2015)</td>
                        <td class="px-4 py-3 text-sm">Memory-hard, GPU-resistant, Side-channel attack protection</td>
                        <td class="px-4 py-3">
                            @if(auth()->user()->hash_algorithm == 'argon2id')
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-semibold">ACTIVE</span>
                            @else
                            <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-xs">AVAILABLE</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="{{ auth()->user()->hash_algorithm == 'bcrypt' ? 'bg-blue-50' : '' }}">
                        <td class="px-4 py-3 font-medium">Bcrypt</td>
                        <td class="px-4 py-3 text-sm">Based on Blowfish cipher</td>
                        <td class="px-4 py-3 text-sm">Battle-tested, Widely adopted, Adaptive cost factor</td>
                        <td class="px-4 py-3">
                            @if(auth()->user()->hash_algorithm == 'bcrypt')
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-semibold">ACTIVE</span>
                            @else
                            <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-xs">AVAILABLE</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="{{ auth()->user()->hash_algorithm == 'scrypt' ? 'bg-blue-50' : '' }}">
                        <td class="px-4 py-3 font-medium">Scrypt</td>
                        <td class="px-4 py-3 text-sm">Memory-hard key derivation function</td>
                        <td class="px-4 py-3 text-sm">ASIC-resistant, High memory cost, Tunable parameters</td>
                        <td class="px-4 py-3">
                            @if(auth()->user()->hash_algorithm == 'scrypt')
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-semibold">ACTIVE</span>
                            @else
                            <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-xs">AVAILABLE</span>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4">
                <i class="fas fa-chart-bar text-blue-500"></i> Run Benchmarks
            </h3>
            <p class="text-gray-600 mb-4">Compare all three hashing algorithms with performance tests</p>
            <a href="{{ route('benchmark') }}" 
               class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">
                Go to Benchmark
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4">
                <i class="fas fa-book text-green-500"></i> Documentation
            </h3>
            <p class="text-gray-600 mb-4">Learn more about password hashing best practices</p>
            <a href="#" 
               class="inline-block bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded-lg transition">
                View Docs
            </a>
        </div>
    </div>
</div>
@endsection