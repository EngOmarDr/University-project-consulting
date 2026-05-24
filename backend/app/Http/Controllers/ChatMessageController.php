<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use App\Events\NewMessageSent;

class ChatMessageController extends Controller
{
    public function index(Request $request)
    {
        $fields = $request->validate([
            'chat_id' => 'required|exists:chats',
            'page' => 'required|numeric',
            'page_size' => 'numeric'
        ]);
        $chatId = $fields['chat_id'];
        $currentPage = $fields['page'];
        $pageSize = $fields['page_size'] ?? 15;
        
        $user = auth()->user();
        
        if(!(Chat::hasParticipant($user->user_id)->where('chat_id', $fields['chat_id'])->first()))
        {
            return response([
                'message' => 'This chat id does not belong to you'
            ]);
        }

        $messages = ChatMessage::where('chat_id', $chatId)
            ->with('user')
            ->latest('created_at')
            ->simplePaginate(
                $pageSize,
                ['*'],
                'page',
                $currentPage
            );

            
        return response($messages->getCollection());
    }

    public function store(Request $request)
    {
        $fields = $request->validate([
            'chat_id' => 'required|integer|exists:chats',
            'message' => 'required|string'
        ]);

        $user = auth()->user();

        if(!(Chat::hasParticipant($user->user_id)->where('chat_id', $fields['chat_id'])->first()))
        {
            return response([
                'message' => 'This chat id does not belong to you'
            ]);
        }

        $chatMessage = ChatMessage::create(['user_id' => $user->user_id, 'chat_id' => $fields['chat_id'], 'message' => $fields['message']]);
        
        $this->send_notification_to_other($chatMessage);

        return response([
            'message' => 'Message created successfully',
        ]);
    }

    private function send_notification_to_other(ChatMessage $chatMessage)
    {
        // $chat_id = $chatMessage->chat_id;
        broadcast(new NewMessageSent($chatMessage))->toOthers();
    }
}
