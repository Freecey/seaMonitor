@extends('layouts.app')

@section('title', 'Status pages — ' . config('app.name'))

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Status pages</h1>
        <a href="{{ route('status-pages.create') }}" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Nouvelle status page</a>
    </div>

    @if ($statusPages->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucune status page. <a href="{{ route('status-pages.create') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC]">En créer une</a>.</p>
    @else
        <ul class="space-y-3">
            @foreach ($statusPages as $page)
                <li class="flex items-center justify-between p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div>
                        <a href="{{ route('status-pages.show', $page) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline">{{ $page->name }}</a>
                        <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mt-1">
                            /status/{{ $page->slug }}
                            · {{ $page->groups_count }} groupe(s), {{ $page->monitors_count }} site(s) individuel(s)
                            @if ($page->is_public)
                                · <a href="{{ route('status.show', $page->slug) }}" target="_blank" rel="noopener" class="underline">Voir la page publique</a>
                            @else
                                · <span class="text-[#6b7280] dark:text-[#9ca3af]">Privée</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('status-pages.edit', $page) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Modifier</a>
                        <form method="POST" action="{{ route('status-pages.destroy', $page) }}" class="inline" onsubmit="return confirm('Supprimer cette status page ?');">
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
