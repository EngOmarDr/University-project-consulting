<?php

namespace App\Http\Controllers;

use App\Models\Consulting;
use App\Models\Expert;
use App\Models\ExpertConsulting;
use App\Models\Rate;
use App\Models\User;
use Illuminate\Http\Request;

class ConsultingController extends Controller
{
    public function get_all_consultings()
    {
        $consultings = Consulting::all();

        return response([
            'consultings' => $consultings
        ]);
    }

    public function consulting_experts($consulting_id)
    {
        $consulting = Consulting::find($consulting_id);
        if(!$consulting)
        {
            return response([
                'message' => 'Consulting not found'
            ], 404);
        }

        $consulting_experts = $consulting->consulting_experts->makeHidden(['user','country','street','city','cost']);
        $data = [];
        foreach($consulting_experts as $expert)
        {
            $expert['first_name'] = $expert->user->first_name;
            $expert['last_name'] = $expert->user->last_name;
            $consulting = ExpertConsulting::where('expert_id', $expert->expert_id)->where('consulting_id', $consulting_id)->first();
            $expert['expert_consulting_id'] = $consulting->expert_consulting_id;
            $users = $consulting->rate_users;
            $rate = 0;
            if(count($users)!=0)
            {
                foreach($users as $user)
                {
                    $rate +=$user->pivot->rate;
                }
                $rate /= count($users);
            }

            $expert['rate'] = $rate;
            $data[] = $expert;

        }

        return response([
            'data' => $data
        ]);

    }

    public function rate_expert(Request $request,$expert_consulting_id)
    {
        $rate = $request->validate(['rate' => 'required']);

        if(auth()->user()->visits()?->where('expert_consulting_id',$expert_consulting_id)?->first()==null)
            return response(['message'=>'you cant rate this expert']);
        auth()->user()->user_rates()->syncWithoutDetaching([$expert_consulting_id => $rate]);
    }



    public function add_consulting(Request $request)
    {
        $fields = $request->validate([
            'consulting_name' => 'required',
            'consulting_name.*' => 'required|string',
        ]);

        $expert = auth()->user()->expert;




        foreach($fields['consulting_name'] as $key => $consulting_name)
        {
            $consulting = Consulting::where('consulting_name', $consulting_name)->first();

            $consulting_exists = $expert->expert_consultings()->wherePivot('consulting_id', $consulting?->consulting_id)->first();

            if(isset($consulting_exists))
            {
                return response([
                    'message' => 'Consulting aready exists'
                ]);
            }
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

            $expert->expert_consultings()->syncWithoutDetaching([
                'consulting_id' => $consulting->consulting_id,
            ]);
        }


        return response([
            'message' => 'Consultings were added successfully'
        ]);
    }

    public function update_consulting(Request $request, $consulting_id)
    {
        $fields = $request->validate([
            'consulting_name' => 'required',
            'consulting_name.*' => 'required|string',
        ]);

        $expert = auth()->user()->expert;
        $expert_consulting = $expert->expert_consultings()->wherePivot('consulting_id', $consulting_id)->first();
        if(!isset($expert_consulting))
        {
            return response([
                'message' => 'You do not have this consulting'
            ]);
        }
        $consulting = Consulting::where('consulting_name', $fields['consulting_name'])->first();
        if(!isset($consulting))
        {
            $consulting = Consulting::create([
                'consulting_name' => $fields['consulting_name'],
            ]);
        }
        $expert->expert_consultings()->detach($expert_consulting['pivot']['consulting_id']);

        $old_consulting = $expert->expert_consultings()->wherePivot('consulting_id', $consulting->consulting_id)->first();

        if(isset($old_consulting))
        {
            return response([
                'message' => 'You already had this consulting before'
            ], 422);
        }
        $expert->expert_consultings()->attach($consulting->consulting_id);


        return response([
            'message' => 'Consulting was updated successfully'
        ]);
    }

    public function delete_consulting($consulting_id)
    {
        $expert = auth()->user()->expert;
        $expert_consulting = $expert->expert_consultings()->wherePivot('consulting_id', $consulting_id)->first();
        if(!isset($expert_consulting))
        {
            return response([
                'message' => 'You do not have this consulting'
            ]);
        }

        $expert->expert_consultings()->detach($expert_consulting['pivot']['consulting_id']);

        return response([
            'message' => 'Consulting was removed successfully'
        ]);
    }

    // public function search($consulting_name)      // not available
    // {
    //     $consulting = Consulting::where('consulting_name',$consulting_name)->first();
    //     if(!isset($consulting))
    //         return response(['message'=>'consulting not found'], 404);

    //     $data['experts'] = $consulting->consulting_experts;

    //     foreach($data['experts'] as $expert)
    //     {
    //         $data['experts_names'][$expert->expert_id][0]= $expert->user->first_name;
    //         $data['experts_names'][$expert->expert_id][1]= $expert->user->last_name;
    //     }
    //     return response(['data' => $data]);
    // }
}
