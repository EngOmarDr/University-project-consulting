<?php

namespace App\Http\Controllers;

use App\Events\NewMessageSent;
use App\Models\ChatMessage;
use App\Models\Consulting;

use App\Models\Expert;
use App\Models\ExpertConsulting;
use App\Models\User;
use Illuminate\Http\Request;

use function PHPUnit\Framework\isEmpty;

class UserController extends Controller
{
    // sign in user - post

    public function register(Request $request)
    {
        $user_data = $request->validate(
        [
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|min:6',
            'is_expert' => 'required|boolean'
        ]);

        $user_data['password'] = bcrypt($user_data['password']);

        $user = User::create($user_data);

        $user->wallet()->create([
            'balance' => 10000
        ]);

        return $this->login($request);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        if(isset($request->first_name))
            $user->first_name = $request->first_name;
        if(isset($request->last_name))
            $user->first_name = $request->last_name;
        if(isset($request->email))
            $user->email = $request->email;
        if(isset($request->password))
            $user->password = $request->password;
        if(isset($request->is_expert))
            $user->is_expert = $request->is_expert;

        $user->save();
    }


    public function delete(Request $request)
    {
        auth()->user()->delete();
    }


    public function login(Request $request)
    {
        $fields = $request->validate
        ([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if(!auth()->attempt($fields))
        {
            return response([
                'message' => 'Invalid credentials'
            ], 401);
        }

        $token = auth()->user()->createToken("token")->accessToken;


        return response([
            'message' => 'Logged in successfully',
            'user_id' => auth()->user()->user_id,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->token()->revoke();
        return response(['message'=>'Logged out successfuly']);
    }


    public function book_appointment(Request $request, $expert_id,$expert_consulting_id)
    {
        $fields = $request->validate([
            'day' => 'required',
            'start_time' => 'required|date_format:H:i',
            'number_of_hours' => 'required'
        ]);
        $user = auth()->user();

        if($user->user_id == $expert_id)
        {
            return response([
                'message' => 'You cannot book an appointment with yourself'
            ], 405);
        }



        $expert = User::find($expert_id)?->expert;

        if(!$expert)
        {
            return response([
                'message' => 'Expert not found'
            ], 404);
        }

         $this->check_old_appointments($expert);

        $appointment_cost = ($expert->cost * $fields['number_of_hours']);

        if($user->wallet->balance < $appointment_cost)
        {
            return response([
                'message' => 'You have to charge your card first'
            ], 405);
        }

        if($fields['day'] > 7 || $fields['day'] < 1)
        {
            return response([
                'message' => 'Wrong day number'
            ], 402);
        }

        $start_time = strtotime($fields['start_time']);

        $end_time = strtotime($fields['start_time']. '+'.$fields['number_of_hours'].' hour');

        $free_times = $expert->free_appointments()->firstWhere('day', $fields['day'])?->free_times;
        if(!isset($free_times))
        {
            return response([
                'message' => 'Out of working days'
            ], 422);
        }
        foreach($this->times($expert)[$fields['day']] as $key => $free_time)
        {
            $curr_start_time = strtotime($free_time);

            if((date('H', $start_time)) == (date('H', $curr_start_time)))
            {
                if((date('i', $start_time)) != (date('i', $curr_start_time)))
                {
                    return response([
                        'message' => 'Start time must start at minute: '. date('i', $curr_start_time),
                    ], 422);
                }
            }

        }

        foreach($free_times as $key => $free_time)
        {
            $curr_start_time = strtotime($free_time['start_time']);

            $curr_end_time = strtotime($free_time['end_time']);

            // if(date('i', $start_time) != date('i', $curr_start_time))
            // {

            //     $temp_start_time = strtotime($fields['start_time'] . '-' . date('i', $curr_start_time) . ' minute');
            //     dd(date('H:i', $temp_start_time));
            //     if($temp_start_time == $curr_start_time)
            //     {
            //         return response([
            //             'message' => 'Start time must start at minute: '.date('i', $curr_start_time),
            //         ], 422);
            //     }
            // }

            if(($start_time >= $curr_start_time) && ($end_time <= $curr_end_time))
            {
                $taken_appointments = $expert->appointments()->Where('day', $fields['day'])->get();

                foreach($taken_appointments as $taken_appointment)
                {
                    $taken_start_time = strtotime($taken_appointment['pivot']['start_time']);

                    $taken_end_time = strtotime($taken_appointment['pivot']['start_time']. '+'.$taken_appointment['pivot']['number_of_hours'].' hour');

                    if((($start_time < $taken_end_time) && ($taken_start_time < $end_time)))
                    {
                        return response([
                            'message' => 'Appointment is already taken'
                        ], 422);
                    }
                }

                $user->appointments()->attach([
                    $expert_id => [
                        'day' => $fields['day'],
                        'start_time' => $fields['start_time'],
                        'number_of_hours' => $fields['number_of_hours']
                        ]
                ]);

                $user->wallet()->update(['balance' => $user->wallet->balance - $appointment_cost]);

                $expert->user->wallet()->update(['balance' => $expert->user->wallet->balance + $appointment_cost]);

                if($user->visits()?->where('expert_consulting_id',$expert_consulting_id)?->first()==null)
                    $user->visits()->create(['expert_consulting_id'=>$expert_consulting_id]);

                return response([
                    'message' => 'Appointment booked successfully'
                ]);
            }
        }
        return response([
            'message' => 'Out of working times'
        ], 422);
    }

    public function add_to_favorite($expert_id)
    {
        $expert = User::find($expert_id)?->expert;

        if(!$expert)
        {
            return response([
                'message' => 'Expert not found'
            ], 404);
        }
        $user = auth()->user();

        if($user->user_id == $expert_id)
        {
            return response([
                'message' => 'You cannot add yourself to favorite experts'
            ], 405);
        }

        if(($user->favorite_experts?->find($expert_id)))
        {
            return response([
                'message' => 'This expert is already in favorites'
            ], 422);
        }

        $user->favorite_experts()->syncWithoutDetaching($expert->expert_id);

        return response([
            'message' => 'Expert has been added to favorite successfully'
        ]);
    }


    public function check_old_appointments($expert)
    {
        $current_date = date('Y-m-d');
        $days = [
            'Sat' => 1,
            'Sun' => 2,
            'Mon' => 3,
            'Tue' => 4,
            'Wed' => 5,
            'Thu' => 6,
            'Fri' => 7
        ];

        foreach($expert->appointments as $appointment)
        {

            $created_at_date = $appointment->pivot->created_at->toDateTimeString();
            $taken_day = $days[date('D', strtotime($created_at_date))];
            $diff_between_days = $appointment['day'] - $taken_day;
            if($diff_between_days < 0)
                $diff_between_days += 7;

            $appointment['date'] = date('Y-m-d H:i:s', strtotime($created_at_date. '+'.$diff_between_days.' day'));
            if(strtotime($current_date) > strtotime($appointment['date']))
            {
                $expert->appointments()->newPivotStatement()->Where('day', $appointment['day'])->where('created_at', $created_at_date)->delete();
            }
        }
    }

    private function times($expert)
    {
        $days = $expert->free_appointments;

        $this->check_old_appointments($expert);

        $appointments = $expert->appointments;

        $free_times = [];
        $key = 0;
        if(count($appointments)>0)
        {
            $appointment = $appointments[$key];
        }
        foreach($days as $day)
        {
            $times = $day->free_times;
            foreach($times as $time)
            {
                $sub_start_time = strtotime($time->start_time);
                $sub_end_time = strtotime($time->end_time);
                for($i = $sub_start_time;$i<$sub_end_time;)
                {
                    if(count($appointments)>0 && $i != strtotime($appointment->pivot->start_time))
                    {
                        $free_times[$day->day][] = date('H:i',$i);
                        $i = strtotime(date('H:i',$i).'+ 1 hour');
                        continue;
                    }
                    if(count($appointments)>0)
                        $i = strtotime(date('H:i',$i).'+'.$appointment->pivot->number_of_hours.' hour');
                    else
                    {
                        $free_times[$day->day][] = date('H:i',$i);
                        $i = strtotime(date('H:i',$i).'+ 1 hour');
                    }
                    if($key+1<count($appointments))
                    {
                        $appointment = $appointments[++$key];

                    }
                }
            }
        }
        return $free_times;
    }


    public function search($expert_name)
    {
        $expert_name_edited = str_replace(['_','-'],' ',$expert_name);
        $sub_name = str($expert_name_edited)->explode(' ');
        $full_name = false;
        if(count($sub_name)==2 && $sub_name[1]!='')
        {
            $first_name = $sub_name[0];
            $last_name = $sub_name[1];
            $full_name = true;
        }
        else if(count($sub_name)==1 || (count($sub_name)>=2 && $sub_name[1]=='' && $sub_name[0]!=''))
        {
            $first_name = $last_name = $sub_name[0];
        }
        else
        {
            return response(['message' => 'Wrong Search'], 401);
        }
        if($full_name)
        {
            $users = User::select('first_name','last_name','user_id')->with('expert')->where('first_name','like','%'.$first_name.'%')->where('last_name','like','%'.$last_name.'%')->where('is_expert',1)->get();
        }
        else
        {
            $users = User::select('first_name','last_name','user_id')->with('expert')->where('first_name','like','%'.$first_name.'%')->where('is_expert',1)->orWhere('last_name','like','%'.$last_name.'%')->where('is_expert',1)->get();
        }
        $data = [];
        $data['user_datails'][] = $users;
        if(count($users)>0)
        {
            foreach($users as $user)
            {
                $data['expert_datails'][] = $user->expert->makeHidden(['country','street','city','cost','expert_consultings']);
                $totalrate = 0;
                foreach($user->expert->expert_consultings as $consulting)
                {

                    $consulting_users = ExpertConsulting::where('expert_id', $user->user_id)->where('consulting_id', $consulting->consulting_id)->first()->rate_users;
                    $rate = 0;
                    if(count($consulting_users)!=0)
                    {
                        foreach($consulting_users as $consulting_user)
                        {
                            // return $user;
                            $rate +=$consulting_user->pivot->rate;
                        }
                        $rate /= count($consulting_users);
                        $totalrate+=$rate;
                    }
                }

                $totalrate /=count($user->expert->expert_consultings);
                $data['expert_total_rate'][$user->user_id] = $totalrate;
                //return $totalrate;
            }
        }
        else
            return response(['message' => 'Expert not found'], 404);

        return response(['data',$data]);
    }

    public function is_completed()
    {
        $user = auth()->user();
        if($user->is_expert == 0)
        {
            return response([
                'message' => 'Completed'
            ]);
        }

        if(isset($user->expert->phone_numbers))
        {
            return response([
                'message' => 'Completed'
            ]);
        }

        return response([
            'message' => 'Not completed'
        ], 403);
    }

    public function account_type()
    {
        $user = auth()->user();
        if($user->is_expert == 0)
        {
            return response([
                'message' => 'Normal user'
            ]);
        }
        else
        {
            return response([
                'message' => 'Expert'
            ]);
        }
    }

    public function get_favorite_expert()
    {
        $user = auth()->user();
        $favorite_experts = $user->favorite_experts?->makeHidden(['country', 'city', 'street', 'cost', 'user']);
        foreach($favorite_experts as $favorite_expert)
        {
            $favorite_expert['fitst_name'] = $favorite_expert->user['first_name'];
            $favorite_expert['last_name'] = $favorite_expert->user['last_name'];
        }
        if(!isset($favorite_experts[0]))
        {
            return response([
                'message' => 'You do not have any favorite experts'
            ]);
        }

        return response([
            'Favorite experts' => $favorite_experts
        ]);
    }

    public function delete_favorite_expert($expert_id)
    {
        $user = auth()->user();

        $expert = $user->favorite_experts()->newPivotStatement()->where('expert_id', $expert_id)?->delete();

        if(!$expert)
        {
            return response([
                'message' => 'This is not in your favorite list'
            ], 404);
        }

        return response([
            'message' => 'Expert was removed from favorites successfully'
        ]);
    }

    public function user_profile()
    {
        $data = auth()->user()->MakeVisible('email')->load('wallet');
        return response(['data'=>$data]);
    }

    public function user_booked_appointments()
    {
        $user = auth()->user();
        return $user->appointments->load('user');
    }


    // public function create_chat($expert_id)
    // {
    //     $expert = User::find($expert_id)?->expert;

    //     if(!$expert)
    //     {
    //         return response([
    //             'message' => 'Expert not found'
    //         ], 404);
    //     }
    //     $user = auth()->user();

    //     if($user->user_id == $expert_id)
    //     {
    //         return response([
    //             'message' => 'You cannot make a chat with yourself'
    //         ], 405);
    //     }

    //     if(($user->chats?->find($expert_id)))
    //     {
    //         return response([
    //             'message' => 'This chat already exists'
    //         ], 422);
    //     }

    //     $user->chats()->syncWithoutDetaching($expert->expert_id);

    //     return response([
    //         'message' => 'Chat created successfully'
    //     ]);
    // }

    // public function get_chats()
    // {
    //     $user = auth()->user();
    //     $chats = $user->chats?->makeHidden(['country', 'city', 'street', 'cost', 'user']);

    //     foreach($chats as $chat)
    //     {
    //         $chat['fitst_name'] = $chat->user['first_name'];
    //         $chat['last_name'] = $chat->user['last_name'];
    //     }

    //     if(!isset($chats[0]))
    //     {
    //         return response([
    //             'message' => 'You do not have any chats'
    //         ]);
    //     }

    //     return response([
    //         'Chats' => $chats
    //     ]);
    // }   


    // public function create_message(Request $request, $chat_id)
    // {
    //     $fields = $request->validate([
    //         'message' => 'required|string'
    //     ]);

    //     $user = auth()->user();

    //     $chat = $user->chats()->wherePivot('chat_id', $chat_id)->first();

    //     if(!$chat)
    //     {
    //         return response([
    //             'message' => 'Chat does not exists'
    //         ], 404);
    //     }
        
    //     // dd($chat->pivot->messages);
    //     // dd($chat->pivot->messages);
    //     $chatMessage = $user->messages()->create([
    //             'user_id' =>  $user->user_id,
    //             'chat_id' => $chat_id,
    //             'message' => $fields['message']
    //     ]);

    // $this->send_notification_to_other($chatMessage);


    //     return response([
    //         'message' => 'Chat created successfully'
    //     ]);
    // }

    // private function send_notification_to_other(ChatMessage $chatMessage)
    // {
    //     // $chat_id = $chatMessage->chat_id;
    //     broadcast(new NewMessageSent($chatMessage))->toOthers();
    // }

    // public function get_messages($chat_id)
    // {
    //     $user = auth()->user();

    //     dd($user);
    //     $chat_messages = $user->chats()->wherePivot('chat_id', $chat_id)->first()?->pivot->messages;

    //     if(!$chat_messages)
    //     {
    //         return response([
    //             'message' => 'Chat does not exists'
    //         ], 404);
    //     }

    //     return response($chat_messages->load('user'));
    // }
}
