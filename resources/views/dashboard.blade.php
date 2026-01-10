@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">Dashboard</h1>

    <!-- Welcome Card -->
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-2">Welcome, {{ auth()->user()->name }}!</h2>
        <p class="text-blue-100">Akun diamankan dengan {{ strtoupper(auth()->user()->hash_algorithm) }} hashing algoritma</p>
    </div>

    <!-- User Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Algoritma Hashing</p>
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
                    <p class="text-gray-500 text-sm">Waktu Hashing</p>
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
                    <p class="text-gray-500 text-sm">Penggunaan Memori</p>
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
        <h3 class="text-xl font-bold mb-4">Perbandingan Algoritma</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Algoritma</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Deskripsi</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Fitur Utama</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr class="{{ auth()->user()->hash_algorithm == 'argon2id' ? 'bg-blue-50' : '' }}">
                        <td class="px-4 py-3 font-medium">Argon2id</td>
                        <td class="px-4 py-3 text-sm">Pemenang Password Hashing Kompetisi (2015)</td>
                        <td class="px-4 py-3 text-sm">Memori-keras, tahan GPU, Perlindungan serangan saluran samping</td>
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
                        <td class="px-4 py-3 text-sm">Berdasarkan sandi Blowfish</td>
                        <td class="px-4 py-3 text-sm">Teruji dalam pertempuran, diadopsi secara luas, Faktor biaya adaptif</td>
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
                        <td class="px-4 py-3 text-sm">Fungsi derivasi kunci memori-keras</td>
                        <td class="px-4 py-3 text-sm">Tahan ASIC, Biaya memori tinggi, Parameter merdu</td>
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


@endsection