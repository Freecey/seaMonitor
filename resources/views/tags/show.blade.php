@extends('layouts.app')

@section('title', $tag->name . ' — ' . config('app.name'))

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('tags.index') }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:underline">← Tags</a>
            <h1 class="text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC] mt-1">{{ $tag->name }}</h1>
        </div>
        <a href="{{ route('tags.edit', $tag) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:text-white">Modifier</a>
    </div>

    <h2 class="text-lg font-semibold mb-3 text-[#1b1b18] dark:text-[#EDEDEC]">Monitors avec ce tag</h2>
    @if ($tag->monitors->isEmpty())
        <p class="text-[#4b5563] dark:text-[#D4D4D4]">Aucun monitor avec ce tag. <a href="{{ route('monitors.index') }}" class="underline">Modifier un monitor</a> pour lui ajouter ce tag.</p>
    @else
        <ul class="space-y-3">
            @foreach ($tag->monitors as $monitor)
                <li class="flex items-center justify-between p-4 border border-[#e3e3e0] dark:border-[#3E3E3A] rounded-sm bg-white dark:bg-[#161615]">
                    <span class="inline-block w-3 h-3 rounded-full shrink-0 {{ $monitor->status === 'up' ? 'bg-green-500' : ($monitor->status === 'down' ? 'bg-red-500' : 'bg-[#dbdbd7] dark:bg-[#3E3E3A]') }}"></span>
                    <a href="{{ route('monitors.show', $monitor) }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:underline flex-1 mx-3">{{ $monitor->name }}</a>
                    <a href="{{ route('monitors.edit', $monitor) }}" class="text-sm text-[#4b5563] dark:text-[#D4D4D4] hover:underline">Modifier</a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
