<?php

namespace App\Http\Controllers;

use App\Services\CinemaChatConversation;
use App\Models\KhachHang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatbotController extends Controller
{
    public function reply(Request $request, CinemaChatConversation $conversation)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'context' => ['nullable', 'string', 'max:4096'],
        ]);

        $user = Auth::guard('sanctum')->user();
        $isLoggedIn = $user instanceof KhachHang && (int) $user->is_active === 1 && (int) $user->is_block === 0;
        $owner = $isLoggedIn ? 'customer:'.$user->getAuthIdentifier() : 'guest';
        return response()->json($conversation->answer($validated['message'], $validated['context'] ?? null, $isLoggedIn, $owner));
    }
}
