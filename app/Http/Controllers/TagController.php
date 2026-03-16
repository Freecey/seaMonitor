<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class TagController extends Controller
{
    public function index(): View
    {
        $tags = auth()->user()
            ->tags()
            ->withCount('monitors')
            ->orderBy('name')
            ->get();

        return view('tags.index', ['tags' => $tags]);
    }

    public function create(): View
    {
        return view('tags.create');
    }

    public function store(StoreTagRequest $request): RedirectResponse
    {
        $name = $request->validated()['name'];
        Tag::findOrCreateForUser((int) auth()->id(), $name);

        return redirect()->route('tags.index')->with('status', 'Tag créé.');
    }

    public function show(Tag $tag): View|RedirectResponse
    {
        $this->authorize('view', $tag);
        $tag->load(['monitors' => fn ($q) => $q->withCount('checks')->latest()]);

        return view('tags.show', ['tag' => $tag]);
    }

    public function edit(Tag $tag): View
    {
        $this->authorize('update', $tag);

        return view('tags.edit', ['tag' => $tag]);
    }

    public function update(UpdateTagRequest $request, Tag $tag): RedirectResponse
    {
        $tag->update([
            'name' => $request->validated()['name'],
            'slug' => Str::slug($request->validated()['name']) ?: $tag->slug,
        ]);

        return redirect()->route('tags.index')->with('status', 'Tag mis à jour.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);
        $tag->monitors()->detach();
        $tag->delete();

        return redirect()->route('tags.index')->with('status', 'Tag supprimé.');
    }
}
