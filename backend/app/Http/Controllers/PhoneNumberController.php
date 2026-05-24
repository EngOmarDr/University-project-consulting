<?php

namespace App\Http\Controllers;

use App\Models\PhoneNumber;
use Illuminate\Http\Request;

class PhoneNumberController extends Controller
{
    public function create(Request $request)
    {
        $fields = $request->validate([
            'phone_number' => 'required',
            'phone_number.*' => 'integer',
        ]);
        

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


        $expert = auth()->user()->expert;

        foreach($fields['phone_number'] as $phone_number)
        {
            $expert->phone_numbers()->create(['phone_number' => $phone_number]);
        }

        return response([
            'message' => 'Phone number created successfully'
        ]);
    }

    public function update(Request $request, $phone_number_id)
    {
        $fields = $request->validate([
            'phone_number' => 'integer|unique:phone_numbers|digits_between:4,15'
        ]);
        
        $expert = auth()->user()->expert;

        $phone_number = $expert->phone_numbers()->find($phone_number_id)?->update($fields);
        
        if(!isset($phone_number))
        {
            return response([
                'message' => 'This phone number does not belongs to you'
            ], 403); 
        }

        return response([
            'message' => 'Phone number updated successfully'
        ]);
    }

    public function destroy($phone_number_id)
    {
        $expert = auth()->user()->expert;

        $phone_numbers = $expert->phone_numbers;
        if (count($phone_numbers) < 2)
        {
            return response([
                'message' => 'You should have at least one phone number'
            ], 403); 
        }

        $phone_number = $expert->phone_numbers()->find($phone_number_id)?->delete();
        
        if(!isset($phone_number))
        {
            return response([
                'message' => 'This phone number does not belongs to you'
            ], 403); 
        }

        return response([
            'message' => 'Phone number deleted successfully'
        ]);
    }
}
