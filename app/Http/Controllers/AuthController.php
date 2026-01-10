<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\HashingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    protected $hashingService;

    public function __construct(HashingService $hashingService)
    {
        $this->hashingService = $hashingService;
    }

    /**
     * Show registration form
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Handle registration
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'hash_algorithm' => 'required|in:argon2id,bcrypt,scrypt'
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Hash password dengan algoritma yang dipilih
        $hashResult = $this->hashingService->hashPassword(
            $request->password,
            $request->hash_algorithm
        );

        // Create user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $hashResult['hash'],
            'hash_algorithm' => $request->hash_algorithm,
            'hash_time' => $hashResult['execution_time'],
            'memory_used' => $hashResult['memory_used']
        ]);

        // Login user
if ($this->hashingService->verifyPassword(
        $request->password,
        $user->password
    )) {

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 
            "Akun berhasil dibuat dengan {$request->hash_algorithm}! " .
            "Hash time: " . number_format($hashResult['execution_time'], 2) . " ms"
        );
    }
    }
    /**
     * Show login form
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Handle login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'Email tidak ditemukan'])->withInput();
        }

        // Verify password dan ukur waktu
        $verifyResult = $this->hashingService->verifyPassword(
            $request->password,
            $user->password,
            $user->hash_algorithm
        );

        if ($verifyResult['is_valid']) {
            Auth::login($user, $request->filled('remember'));
            
            return redirect()->route('dashboard')->with('success', 
                "Login berhasil! Verify time: " . 
                number_format($verifyResult['execution_time'], 2) . " ms"
            );
        }

        return back()->withErrors(['password' => 'Password salah'])->withInput();
    }

    /**
     * Handle logout
     */
    public function logout()
    {
        Auth::logout();
        return redirect()->route('login')->with('success', 'Logout berhasil');
    }
}