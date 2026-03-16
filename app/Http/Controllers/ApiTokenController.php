<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ApiTokenController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()->tokens()->latest()->get();

        return view('api-tokens.index', ['tokens' => $tokens]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['name' => ['required', 'string', 'max:255']]);

        $token = $request->user()->createToken($request->name);

        return redirect()->route('api-tokens.index')
            ->with('status', 'Token créé. Copiez-le maintenant, il ne sera plus affiché.')
            ->with('new_token_plain', $token->plainTextToken)
            ->with('new_token_name', $request->name);
    }

    public function destroy(Request $request, string $tokenId): RedirectResponse
    {
        $request->user()->tokens()->where('id', $tokenId)->delete();

        return redirect()->route('api-tokens.index')->with('status', 'Token révoqué.');
    }
}
