@extends('layouts.app')

@section('title', 'Register')

@section('content')
<div class="max-w-md mx-auto">
    <div class="bg-white shadow-lg rounded-lg p-8">
        <h2 class="text-2xl font-bold text-center mb-6">Register Account</h2>
        
        <form action="{{ route('register') }}" method="POST">
            @csrf
            
            <!-- Name -->
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Name</label>
                <input type="text" name="name" value="{{ old('name') }}"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                       required>
                @error('name')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Email</label>
                <input type="email" name="email" value="{{ old('email') }}"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('email') border-red-500 @enderror"
                       required>
                @error('email')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Password</label>
                <input type="password" name="password"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('password') border-red-500 @enderror"
                       required>
                @error('password')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
                <p class="text-gray-500 text-sm mt-1">Minimum 8 characters</p>
            </div>

            <!-- Password Confirmation -->
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Confirm Password</label>
                <input type="password" name="password_confirmation"
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                       required>
            </div>

            <!-- Hash Algorithm Selection -->
            <div class="mb-6">
                <label class="block text-gray-700 font-medium mb-2">Hash Algorithm</label>
                <div class="space-y-2">
                    <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                        <input type="radio" name="hash_algorithm" value="argon2id" 
                               {{ old('hash_algorithm') == 'argon2id' ? 'checked' : '' }}
                               class="mr-3" required>
                        <div>
                            <div class="font-medium">Argon2id</div>
                            <div class="text-sm text-gray-600">Winner of Password Hashing Competition (2015)</div>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                        <input type="radio" name="hash_algorithm" value="bcrypt"
                               {{ old('hash_algorithm') == 'bcrypt' ? 'checked' : '' }}
                               class="mr-3" required>
                        <div>
                            <div class="font-medium">Bcrypt</div>
                            <div class="text-sm text-gray-600">Industry standard, widely adopted</div>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                        <input type="radio" name="hash_algorithm" value="scrypt"
                               {{ old('hash_algorithm') == 'scrypt' ? 'checked' : '' }}
                               class="mr-3" required>
                        <div>
                            <div class="font-medium">Scrypt</div>
                            <div class="text-sm text-gray-600">Memory-hard function</div>
                        </div>
                    </label>
                </div>
                @error('hash_algorithm')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <button type="submit" 
                    class="w-full bg-blue-500 hover:bg-blue-600 text-white font-medium py-3 rounded-lg transition duration-200">
                Register
            </button>
        </form>

        <p class="text-center mt-6 text-gray-600">
            Already have an account? 
            <a href="{{ route('login') }}" class="text-blue-500 hover:text-blue-600 font-medium">Login</a>
        </p>
    </div>
</div>
@endsection