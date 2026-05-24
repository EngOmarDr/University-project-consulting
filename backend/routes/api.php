<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ConsultingController;
use App\Http\Controllers\ExpertController;
use App\Http\Controllers\FreeTimeController;
use App\Http\Controllers\PhoneNumberController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:api', 'expert', 'expert_data']], function()
{
    //Expert
    Route::get('/expert_profile',[ExpertController::class,'expert_profile']);
    Route::post('/update_expert',[ExpertController::class,'update_expert_info']);

    //Consulting
    Route::post('/consultings',[ConsultingController::class,'add_consulting']);
    Route::put('/consulting/{consulting_id}',[ConsultingController::class,'update_consulting']);
    Route::delete('/consulting/{consulting_id}',[ConsultingController::class,'delete_consulting']);

    //Appointment
    Route::get('/booked_appointments', [ExpertController::class, 'booked_appointments']);

    //Phone Number
    Route::post('/phone_numbers', [PhoneNumberController::class, 'create']);
    Route::put('/phone_number/{phone_number_id}', [PhoneNumberController::class, 'update']);
    Route::delete('/phone_number/{phone_number_id}', [PhoneNumberController::class, 'destroy']);
});

Route::group(['middleware' => ['auth:api', 'expert_data']], function()
{
    //Auth
    Route::post('/logout',[UserController::class,'logout']);
    //Consiltings
    Route::get('/consultings',[ConsultingController::class,'get_all_consultings']);
    Route::get('/consulting_experts/{consulting_id}',[ConsultingController::class,'consulting_experts']);
    //Search
    Route::get('/search/expert_name/{expert_name}',[UserController::class,'search']);
    //Route::get('/search/consulting_name/{consulting_name}',[ConsultingController::class,'search']);
    //Appointments
    Route::post('/book_appointment/{expert_id}/{expert_consulting_id}', [UserController::class, 'book_appointment']);
    Route::get('/user_booked_appointments', [UserController::class, 'user_booked_appointments']);

    //Data
    Route::get('/is_completed',[UserController::class,'is_completed']);
    Route::get('/account_type',[UserController::class,'account_type']);
    Route::get('/show_expert_info/{expert_id}',[ExpertController::class,'show_expert_info']);
    //Favorites
    Route::post('/favorite/{expert_id}', [UserController::class, 'add_to_favorite']);
    Route::get('/favorites', [UserController::class, 'get_favorite_expert']);
    Route::delete('/favorite/{expert_id}', [UserController::class, 'delete_favorite_expert']);
    //Free Times
    Route::post('/free_times', [FreeTimeController::class, 'create']);
    Route::put('/free_time/{time_id}', [FreeTimeController::class, 'update']);
    Route::delete('/free_time/{time_id}', [FreeTimeController::class, 'destroy']);
    // UD
    Route::post('/update_user', [UserController::class, 'update']);
    Route::post('/delete_user', [UserController::class, 'delete']);
    //chats
    Route::get('/chats', [ChatController::class, 'index']);
    Route::post('/chats', [ChatController::class, 'store']);
    //messages
    Route::get('/messages', [ChatMessageController::class, 'index']);
    Route::post('/messages', [ChatMessageController::class, 'store']);

    // Rate
    Route::post('/rate_expert/{expert_consulting_id}',[ConsultingController::class,'rate_expert']);

    // UD of user
    Route::post('/update_user', [UserController::class, 'update']);
    Route::delete('/delete_user', [UserController::class, 'delete']);

    Route::get('/user_profile',[UserController::class,'user_profile']);

});

//Auth

Route::group(['middleware' => ['auth:api', 'expert']], function()
{
    Route::post('/expert', [ExpertController::class,'register']);
});

Route::post('/register',[UserController::class,'register']);
Route::post('/login',[UserController::class,'login']);
