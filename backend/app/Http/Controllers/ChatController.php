<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use Illuminate\Http\Request;

use function PHPUnit\Framework\isNull;

class ChatController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $chats = Chat::hasParticipant($user->user_id)->with('last_message.user')->get();
        // dd(auth()->user()->user_id);

        foreach($chats as $chat)
        {
            if($chat['participants'][0]->user_id != $user->user_id)
            {
                $chat['other_user'] = $chat['participants'][0]['user'];
                $chat['other_user']['image'] = null;
                if($chat['other_user']->expert?->image)
                {
                    $chat['other_user']['image'] = $chat['other_user']->expert->image;
                }
            }
            else
            {
                $chat['other_user'] = $chat['participants'][1]['user'];
                $chat['other_user']['image'] = null;
                if($chat['other_user']->expert?->image)
                {
                    $chat['other_user']['image'] = $chat['other_user']->expert->image;
                }
            }
        }

        return response($chats);

        
        

        // if(!isset($participants));
        // {
        //     return response([
        //         'message' => 'You do not have any chats'
        //     ], 422);
        // }

        return response($chats);
    }

    public function store(Request $request)
    {
        $fields = $request->validate([
            'expert_id' => 'required|integer|exists:experts',
        ]);

        $fields['user_id'] = $fields['expert_id'];

        $user = auth()->user();

        $user_id = $user->user_id;
        $expert_id = $fields['expert_id'];
                
        if($user->user_id == $fields['expert_id'])
        {
            return response([
                'message' => 'You can not create a chat with yourself'
            ], 422);
        }

        $chat = Chat::whereHas('participants', function($query) use ($user_id)
        {
            $query->where('user_id', $user_id);
        })
        ->whereHas('participants', function($query) use ($expert_id)
        {
            $query->where('user_id', $expert_id);
        })->first();

        // $curr_chats = $user->chats->load('participants');
        // $participant = null;

        // // dd($curr_chats);
        
        // foreach($curr_chats as $chat)
        // {
        //     $participant = $chat->participants()->where('user_id', $fields['user_id'])->first();
        // }

        // if(dd($participant))
        // {
        //     return response([
        //         'message' => 'This chat already exists'
        //     ], 422);
        // }
        if($chat)
        {
            return response([
            'message' => 'This chat already exists',
            'chat_id' => $chat->chat_id
            ], 422);
        }

        $chat = Chat::create(['user_id' => $user->user_id]);

        $chat->participants()->createMany([
            [
                'user_id' => $fields['expert_id']
            ],
            [
                'user_id' => $user->user_id
            ]
        ]);
    
        return response([
            'message' => 'Chat with participants are created successfully',
            'chat_id' => $chat->chat_id,
        ]);
    }
}
