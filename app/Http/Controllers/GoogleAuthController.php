<?php

namespace App\Http\Controllers;

use App\Events\UserStatusChanged;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
    {
        $driver = Socialite::driver('google');

        if (! config('services.google.redirect')) {
            $driver->redirectUrl(route('auth.google'));
        }

        return $driver->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            Log::error('Google OAuth callback failed: '.$e->getMessage());

            return redirect()->route('login')
                ->withErrors(['email' => 'La connexion via Google a échoué. Réessayez.']);
        }

        $user = User::where('email', $googleUser->getEmail())->first();

        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Utilisateur',
                'username' => $this->generateUniqueUsername($googleUser->getName(), $googleUser->getNickname()),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => null,
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => now(),
            ]);
        } elseif (! $user->google_id) {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $user->avatar ?: $googleUser->getAvatar(),
            ]);
        }

        Auth::login($user);
        request()->session()->regenerate();
        $user->update(['status' => 'online', 'last_seen_at' => now()]);
        event(new UserStatusChanged($user->id, 'online', now()->toISOString()));

        return redirect()->route('conversations.index');
    }

    private function generateUniqueUsername(?string $name, ?string $nickname): string
    {
        $source = $name ?: $nickname;
        $base = $source
            ? Str::ascii(Str::lower($source))
            : explode('@', $source ?: 'user')[0];
        $base = Str::slug(preg_replace('/[^a-z0-9 ]/', '', $base ?: 'user'), '-') ?: 'user';
        $base = Str::limit($base, 40, '');

        $username = $base;
        $i = 1;
        while (User::where('username', $username)->exists()) {
            $username = $base.'-'.$i++;
        }

        return $username;
    }
}
