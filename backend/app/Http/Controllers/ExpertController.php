<?php

namespace App\Http\Controllers;

use App\Models\Expert;
use App\Models\Consulting;
use App\Models\ExpertConsulting;
use App\Models\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class ExpertController extends Controller
{
    public function register(Request $request)
    {
        $fields = $request->validate([
            'phone_number' => 'required',
            'phone_number.*' => 'integer',
            'country' => 'required|string',
            'city' => 'required|string',
            'street' => 'required|string',
            'cost' => 'required|integer',
            'experience_name' => 'required',
            'experience_name.*' => 'string',
            'experience_description' => 'required',
            'experience_description.*' => 'string',
            'consulting_name' => 'required',
            'consulting_name.*' => 'required|string',
            'start_time' => 'required',
            'start_time.*' => 'required',
            'start_time.*.*' => 'date_format:H:i',
            'end_time' => 'required',
            'end_time.*' => 'required',
            'end_time.*.*' => 'date_format:H:i|after:start_time.*.*',
        ]);

        //validation

        $fields['expert_id'] = auth()->user()->user_id;

        $expert = Expert::find($fields['expert_id']);

        if($expert)
        {
            return response([
               'message' => 'This expert has already registered'
            ], 422);
        }

        if(count($fields['phone_number']) != count(array_unique($fields['phone_number'])))
        {
            return response([
                'message' => 'The phone number cannot be duplicated'
            ],422);
        }


        foreach($fields['phone_number'] as $phone_number)
        {
            if(!is_numeric($phone_number))
            {
                return response([
                        'message' => 'The phone number can only include numbers'
                    ],422);
            }

            if(PhoneNumber::where('phone_number', $phone_number)->first())
            {
                return response([
                    'message' => 'The phone number has already been taken'
                ],422);
            }

        }

        foreach($fields['experience_name'] as $key => $experience)
        {
            if(!isset($fields['experience_description'][$key]))
            {
                return response([
                    'message' => 'Experience must have description'
                ], 422);
            }
        }

        foreach($fields['experience_description'] as $key => $experience)
        {
            if(!isset($fields['experience_name'][$key]))
            {
                return response([
                    'message' => 'Description must have experience name'
                ], 422);
            }

        }

        // foreach($fields['end_time'] as $key => $times)
        // {
        //     if(!isset($fields['start_time'][$key]))
        //     {
        //         return response([
        //             'message' => 'End time must have start time'
        //         ], 422);
        //     }
        // }

        if((max(array_keys($fields['start_time'])) > 7) || (max(array_keys($fields['end_time'])) > 7))
        {
            return response([
                'message' => 'Wrong day number'
            ], 422);
        }

        foreach($fields['start_time'] as $key => $days)
        {
            foreach($days as $sub_key => $start_time)
            {
                $end_time = $fields['end_time'][$key][$sub_key];
                if(!isset($end_time))
                {
                    return response([
                        'message' => 'Start time must have end time'
                    ], 422);
                }
                if(date('i', strtotime($start_time)) != date('i', strtotime($end_time)))
                {
                    return response([
                        'message' => 'Start time and end time should start at the same minute'
                    ], 422);
                }
            }
        }

        foreach($fields['end_time'] as $key => $times)
        {
            foreach($times as $sub_key => $end_time)
            {
                if(!isset($fields['start_time'][$key][$sub_key]))
                {
                    return response([
                        'message' => 'End time must have start time'
                    ], 422);
                }
            }
        }



        foreach($fields['start_time'] as $days)
        {
            for($i = 0; $i < count($days) - 1; $i++)
            {
                if(strtotime($days[$i]) >= strtotime($days[$i + 1]))
                {
                    return response([
                        'message' => 'Times should be inserted in order'
                    ], 422);
                }
            }
        }

        foreach($fields['end_time'] as $key => $days)
        {
            for($i = 0; $i < count($days) - 1; $i++)
            {
                if(strtotime($days[$i]) >= strtotime($days[$i + 1]))
                {
                    return response([
                        'message' => 'Times should be inserted in order'
                    ], 422);
                }
            }
        }

        foreach($fields['start_time'] as $key => $days)
        {
            $end_time = $fields['end_time'][$key];
            for($i = 0; $i < count($days) - 1; $i++)
            {
                if(strtotime($days[$i]) >= strtotime($days[$i + 1]) || strtotime($days[$i + 1]) <= strtotime($end_time[$i]))
                {
                    return response([
                        'message' => 'Times should be inserted in order'
                    ], 422);
                }
            }
        }


        if($request->hasFile('image'))
        {
            $fields['image'] = $request->file('image')->store('profiles', 'public');
        }


        // creating data

        Expert::create($fields);

        $expert = Expert::find($fields['expert_id']);

        foreach($fields['phone_number'] as $phone_number)
        {
            $expert->phone_numbers()->create([
                'expert_id' => $fields['expert_id'],
                'phone_number' => $phone_number,
            ]);
        }

        foreach($fields['experience_name'] as $key => $experience)
        {
            $expert->experiences()->create([
                'name' => $experience,
                'description' => $fields['experience_description'][$key],
                'expert_id' => $fields['expert_id']
            ]);
        }

        foreach($fields['consulting_name'] as $key => $consulting_name)
        {
            $consulting = Consulting::where('consulting_name', $consulting_name)->first();
            if(!isset($consulting))
            {
                $consulting = Consulting::create([
                    'consulting_name' => $consulting_name,
                ]);
            }
                $expert->expert_consultings()->attach([
                    'consulting_id' => $consulting->consulting_id,
                ]);
        }

        foreach($fields['start_time'] as $key => $days)
        {
            $free_appointement = $expert->free_appointments()->create([
                'expert_id' => $fields['expert_id'],
                'day' => $key,
            ]);

            foreach($days as $sub_key => $time)
            {

                $expert->free_appointments()->find($free_appointement->free_appointment_id)->free_times()->create([
                        'free_appointment_id' => $key,
                        'start_time' => $time,
                        'end_time' => $fields['end_time'][$key][$sub_key],
                ]);
            }
        }

        return response([
            'message' => 'Your expert account has been created successfully'
        ], 201);
    }

    public function booked_appointments()
    {
        $expert = auth()->user()->expert;

        $this->check_old_appointments();

        return response([
            'Booked_appointments' => $expert->appointments
        ]);
    }

    private function check_old_appointments()
    {
        $expert = auth()->user()?->expert;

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
        if(isset($expert->appointments->pivot))
        {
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

                $appointment['date'] = date('Y-m-d', strtotime($created_at_date. '+'.$diff_between_days.' day'));
            }
        }
        else
            return response([
                'message'=>'there is no appointments'
            ], 402);
    }

    public function show_expert_info($expert_id)
    {   

        $expert = Expert::find($expert_id)?->makeHidden('user');

        if(!isset($expert))
            return response([
                'message'=>'Expert not found'
            ], 404);


        $expert['from_user_favorites'] = false;
        $favorites = auth()->user()->favorite_experts()->wherePivot('expert_id', $expert_id)?->first();
        if(isset($favorites))
            $expert['from_user_favorites'] = true;

        $rate = [];
        $expert_consulting_ids = [];
        $totalrate = 0;
        foreach($expert->expert_consultings as $consulting)
        {

            $consulting_users = ExpertConsulting::where('expert_id', $expert->expert_id)->where('consulting_id', $consulting->consulting_id)->first();
            $expert_consulting_ids[$consulting->consulting_name] = $consulting_users->expert_consulting_id;
            $consulting_users = $consulting_users->rate_users;
            $rate[$consulting->consulting_name] = 0;
            if(count($consulting_users)!=0)
            {
                foreach($consulting_users as $consulting_user)
                {
                    $rate[$consulting->consulting_name] +=$consulting_user->pivot->rate;
                }
                $rate[$consulting->consulting_name] /= count($consulting_users);
                $totalrate+=$rate[$consulting->consulting_name];
            }
        }

        $expert['rates_of_consultings'] = $rate;
        $expert['ids_of_consultings'] = $expert_consulting_ids;
        $totalrate /=count($expert->expert_consultings);


        $expert['first_name'] = $expert->user->first_name;
        $expert['last_name'] = $expert->user->last_name;
        $expert['email'] = $expert->user->email;
        $expert['total_rate'] = $totalrate;


        $expert->phone_numbers;

        $expert->experiences;

        $expert->expert_consultings;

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
        $expert['free_times'] = $free_times;
        return $expert;
    }

    public function expert_profile()
    {
        $expert = $this->show_expert_info(auth()->user()->user_id);
        $expert['booked_appointments'] = $this->booked_appointments()->original;
        $expert['balance'] = auth()->user()->wallet;    
        // $expert_consultings = $expert->expert_consultings;

        // $rate = [];
        // foreach($expert_consultings as $consulting)
        // {
        //     $users = ExpertConsulting::where('expert_id', $expert->expert_id)->where('consulting_id', $consulting->consulting_id)->first()->rate_users;

        //     $rate[$consulting->consulting_name] = 0;
        //     if(count($users)!=0)
        //     {
        //         foreach($users as $user)
        //         {
        //             $rate[$consulting->consulting_name] +=$user->pivot->rate;
        //         }
        //         $rate[$consulting->consulting_name] /= count($users);
        //     }
        //     $expert['rates_of_consultings'] = $rate;
        // }
        unset($expert['from_user_favorites']);
        return $expert;

    }

    public function update_expert_info(Request $request)
    {
        $fields = $request->validate([
            'password' => 'required',
            'country' => 'string',
            'city' => 'string',
            'street' => 'string',
            'cost' => 'integer',
        ]);

        $user = auth()->user();

        if(!Hash::check($fields['password'], $user->password))
        {
            return response([
                'message' => 'Bad creds'
            ], 403);
        }

        if($request->hasFile('image'))
        {
            $fields['image'] = $request->file('image')->store('profiles', 'public');
        }
        else
        {
            $fields['image'] = 'profile/default.jpg';
        }

        $expert = $user->expert;

        $expert->update($fields);

        return response([
            'message' => 'Data updated successfully'
        ]);
    }



}
