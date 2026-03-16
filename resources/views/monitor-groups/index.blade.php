@extends('layouts.app')

@section('title', 'Groupes de monitors — ' . config('app.name'))

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Groupes de monitors</h1>
        <a href="{{ route('monitor-groups.create') }}" class="px-4 py-2 bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm text-sm font-medium hover:opacity-90">Nouveau groupe</a>
    </div>

    @if ($groups->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun groupe. <a href="{{ route('monitor-groups.create') }}" class="underline text-[#1b1b18] dark:text-[#EDEDEC]">En créer un</a> pour organiser vos monitors.</p>
    @else
        <ul class="space-y-3">
            @foreach ($groups as $group)
                <li class="flex items-center justify-between p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('monitor-groups.show', $group) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline">{{ $group->name }}</a>
                            <x-group-status :status="$group->getStatus()" />
                        </div>
                        @if ($group->description)
                            <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mt-1">{{ $group->description }}</p>
                        @endif
                        <p class="text-sm text-[#4b5563] dark:text-[#D4D4D4] mt-1">{{ $group->monitors_count }} monitor(s)</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('monitor-groups.edit', $group) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-[#1b1b18] dark:hover:text-white">Modifier</a>
                        <form method="POST" action="{{ route('monitor-groups.destroy', $group) }}" class="inline" onsubmit="return confirm('Supprimer ce groupe ? Les monitors ne seront pas supprimés.');">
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
