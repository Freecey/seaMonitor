@extends('layouts.app')

@section('title', 'Nouveau tag — ' . config('app.name'))

@section('content')
    <h1 class="text-xl font-semibold mb-6 text-[#1b1b18] dark:text-[#EDEDEC]">Nouveau tag</h1>
    <form method="POST" action="{{ route('tags.store') }}" class="max-w-lg space-y-4">
        @csrf
        <div>
            <label for="name" class="block text-sm font-medium mb-1 text-[#374151] dark:text-[#E5E7EB]">Nom</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="64"
                class="w-full px-3 py-2 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615] text-[#1b1b18] dark:text-[#EDEDEC]">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Créer</button>
            <a href="{{ route('tags.index') }}" class="px-4 py-2 border border-[#d1d5db] dark:border-[#52525b] rounded-sm text-sm text-[#374151] dark:text-[#EDEDEC] bg-transparent dark:bg-[#27272a] hover:bg-[#f3f4f6] dark:hover:bg-[#3f3f46]">Annuler</a>
        </div>
    </form>
@endsection
