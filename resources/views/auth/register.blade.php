@extends('layouts.app')

@section('title', 'Inscription — ' . config('app.name'))

@section('content')
    <div class="max-w-md mx-auto">
        <h1 class="text-xl font-semibold mb-6 text-[#1b1b18] dark:text-[#EDEDEC]">Inscription</h1>
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nom</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Mot de passe</label>
                <input type="password" name="password" id="password" required autocomplete="new-password"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Confirmer le mot de passe</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"
                    class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
            </div>
            <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">
                S'inscrire
            </button>
        </form>
        <p class="mt-4 text-sm text-[#4b5563] dark:text-[#D4D4D4]">
            Déjà un compte ? <a href="{{ route('login') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC] hover:opacity-90">Connexion</a>
        </p>
    </div>
@endsection
