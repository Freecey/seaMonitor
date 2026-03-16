@extends('layouts.app')

@section('title', 'Tags — ' . config('app.name'))

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Tags / Catégories</h1>
        <a href="{{ route('tags.create') }}" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Nouveau tag</a>
    </div>

    @if ($tags->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun tag. <a href="{{ route('tags.create') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC]">En créer un</a> pour catégoriser vos monitors.</p>
    @else
        <ul class="space-y-3">
            @foreach ($tags as $tag)
                <li class="flex items-center justify-between p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div>
                        <a href="{{ route('tags.show', $tag) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline">{{ $tag->name }}</a>
                        <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mt-1">{{ $tag->monitors_count }} monitor(s)</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('tags.edit', $tag) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Modifier</a>
                        <form method="POST" action="{{ route('tags.destroy', $tag) }}" class="inline" onsubmit="return confirm('Supprimer ce tag ? Il sera retiré de tous les monitors.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-600 dark:text-red-400 hover:underline">Supprimer</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
