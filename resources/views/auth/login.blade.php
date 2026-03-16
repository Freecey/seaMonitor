@extends('layouts.app')

@section('title', 'Connexion — ' . config('app.name'))

@section('content')
    <div class="max-w-md mx-auto">
        <h1 class="text-xl font-semibold mb-6 text-[#1b1b18] dark:text-[#EDEDEC]">Connexion</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Mot de passe</label>
                <input type="password" name="password" id="password" required autocomplete="current-password"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="remember" id="remember" value="1"
                    class="rounded border-[#d1d5db] dark:border-[#52525b] text-[#1b1b18] dark:bg-[#27272a]">
                <label for="remember" class="text-sm text-[#374151] dark:text-[#E5E7EB]">Se souvenir de moi</label>
            </div>
            <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">
                Connexion
            </button>
        </form>
        <p class="mt-4 text-sm text-[#4b5563] dark:text-[#D4D4D4]">
            Pas encore de compte ? <a href="{{ route('register') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC] hover:opacity-90">S'inscrire</a>
        </p>
    </div>
@endsection
