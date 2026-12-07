<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\GeminiMenuAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuAssistantController extends Controller
{
    public function __construct(protected GeminiMenuAssistantService $assistant)
    {
    }

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'menu_id' => ['nullable', 'integer', 'exists:menus,id_menu'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'in:user,model'],
            'history.*.text' => ['required_with:history', 'string', 'max:1000'],
        ]);

        $selectedMenu = ! empty($validated['menu_id'])
            ? Menu::find($validated['menu_id'])
            : null;

        $reply = $this->assistant->reply(
            $validated['message'],
            $selectedMenu,
            $validated['history'] ?? []
        );

        return response()->json([
            'reply' => $reply,
            'menu' => $selectedMenu ? [
                'id' => $selectedMenu->id_menu,
                'name' => $selectedMenu->nama_menu,
            ] : null,
        ]);
    }
}
