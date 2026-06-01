<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Message;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index()
    {
        $messages = Message::orderBy('created_at')->take(50)->get();

        return view('chat', compact('messages'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sender'  => ['required', 'string', 'max:50'],
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $message = Message::create($validated);

        broadcast(new MessageSent($message));

        return response()->json($message, 201);
    }
}
