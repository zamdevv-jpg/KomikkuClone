<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login')->withErrors([
                'google' => 'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di .env.',
            ]);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login')->withErrors([
                'google' => 'Login Google belum dikonfigurasi.',
            ]);
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'google' => 'Gagal masuk dengan Google. Silakan coba lagi.',
            ]);
        }

        $email = mb_strtolower((string) $google->getEmail());

        if ($email === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Akun Google tidak membagikan alamat email.',
            ]);
        }

        $user = User::query()->where('google_id', $google->getId())->first()
            ?: User::query()->where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'google_id' => $google->getId(),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'avatar' => $user->avatar ?: $google->getAvatar(),
                'username' => $user->username ?: $this->uniqueUsername($user->name ?: Str::before($email, '@')),
            ])->save();
        } else {
            $user = User::query()->create([
                'name' => $google->getName() ?: Str::before($email, '@'),
                'username' => $this->uniqueUsername($google->getName() ?: Str::before($email, '@')),
                'email' => $email,
                'google_id' => $google->getId(),
                'avatar' => $google->getAvatar(),
                'password' => Str::random(48),
                'password_set' => false,
                'email_verified_at' => now(),
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('status', 'Selamat datang, '.$user->name.'!');
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function uniqueUsername(string $base): string
    {
        $base = mb_substr(preg_replace('/[^a-z0-9_]/', '', Str::slug($base, '_')) ?: 'pembaca', 0, 24);
        $candidate = $base;
        $suffix = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = $base.$suffix++;
        }

        return $candidate;
    }
}
