<?php

namespace App\Http\Controllers;

use App\Support\Themes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppearanceController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in(Themes::ids())],
        ]);

        $user = $request->user();
        $user->theme = $data['theme'];
        $user->save();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['ok' => true, 'theme' => $data['theme']]);
        }

        return back()->with('success', 'Apparence mise à jour.');
    }
}
