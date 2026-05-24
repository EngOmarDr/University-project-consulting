<?php

namespace App\Http\Controllers;

use App\Models\FreeTime;
use Illuminate\Http\Request;

class FreeTimeController extends Controller
{
    public function create(Request $request)
    {
        $fields = $request->validate([
            'start_time' => 'required',
            'start_time.*' => 'required',
            'start_time.*.*' => 'date_format:H:i',
            'end_time' => 'required',
            'end_time.*' => 'required',
            'end_time.*.*' => 'date_format:H:i|after:start_time.*.*',
        ]);

        $expert = auth()->user()->expert;
        $fields['expert_id'] = $expert->expert_id;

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
                if(!isset($fields['end_time'][$key][$sub_key]))
                {
                    return response([
                        'message' => 'Start time must have end time'
                    ], 422);
                }
                $end_time = $fields['end_time'][$key][$sub_key];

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
        
        foreach($fields['start_time'] as $key => $days)
        {
            $free_appointement = $expert->free_appointments()->where('day', $key)->first();
            if(!isset($free_appointement))
            {
                // $free_appointement = $expert->free_appointments()->create([
                //     'expert_id' => $fields['expert_id'],
                //     'day' => $key,
                // ]);    
                continue;            
            }
            $taken_free_times = $expert->free_appointments()->find($free_appointement->free_appointment_id)->free_times;

            foreach($days as $sub_key => $new_start_time)
            {
                $new_start_time = strtotime($new_start_time);
                $new_end_time = strtotime($fields['end_time'][$key][$sub_key]);
 
                foreach($taken_free_times as $taken_time)
                {
                    $taken_start_time = strtotime($taken_time['start_time']);
                    $taken_end_time = strtotime($taken_time['end_time']);

                    if(($new_start_time < $taken_end_time) && ($taken_start_time < $new_end_time))
                    {   
                        return response([
                            'message' => 'You can not add the same free time twice'
                        ], 422);
                    }    
                }
            }
        }

        foreach($fields['start_time'] as $key => $days)
        {
            $free_appointement = $expert->free_appointments()->where('day', $key)->first();
            if(!isset($free_appointement))
            {
                $free_appointement = $expert->free_appointments()->create([
                    'expert_id' => $fields['expert_id'],
                    'day' => $key,
                ]);    
            }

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
            'message' => 'Times were added successfully'
        ]);
    }

    public function update(Request $request, $time_id)
    {
        $fields = $request->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $expert = auth()->user()->expert;
        $fields['expert_id'] = $expert->expert_id;

        $new_time = FreeTime::find($time_id);

        $expert_id = $new_time?->free_appointment->expert->expert_id;

        if($expert_id != $fields['expert_id'])
        {
            return response([
                'message' => 'This time does not belong to you'
            ], 403);
        }

        if(!isset($fields['start_time']) || !isset($fields['end_time'])) 
        {
            return response([
                'message' => 'Start time and end time must be entered'
            ], 422);
        }


        if(date('i', strtotime($fields['start_time'])) != date('i', strtotime($fields['end_time'])))
        {
            return response([
                'message' => 'Start time and end time should start at the same minute'
            ], 422);
        }
        
        if(strtotime($fields['start_time']) > strtotime($fields['end_time']))
        {
            return response([
                'message' => 'Time should be entered in order'
            ], 422);
        }


        // $taken_free_times = $expert->free_appointments()->find($free_appointement->free_appointment_id)->free_times;

        $taken_free_times = $new_time->free_appointment->free_times;

        $new_start_time = strtotime($fields['start_time']);
        $new_end_time = strtotime($fields['end_time']);

        foreach($taken_free_times as $taken_time)
        {
            $taken_start_time = strtotime($taken_time['start_time']);
            $taken_end_time = strtotime($taken_time['end_time']);

            if(($new_start_time < $taken_end_time) && ($taken_start_time < $new_end_time))
            {   
                return response([
                    'message' => 'You can not add the same free time twice'
                ], 422);
            }    
        }

        $new_time->update($fields);
        
        return response([
            'message' => 'Time was updated successfully'
        ]);
    }

    public function destroy($time_id)
    {
        $expert = auth()->user()->expert;
        $fields['expert_id'] = $expert->expert_id;

        $new_time = FreeTime::find($time_id);

        $expert_id = $new_time?->free_appointment->expert->expert_id;

        if($expert_id != $fields['expert_id'])
        {
            return response([
                'message' => 'This time does not belong to you'
            ], 403);
        }

        $new_time->delete();


        return response([
            'message' => 'Time was deleted successfully'
        ]);
    }
}
