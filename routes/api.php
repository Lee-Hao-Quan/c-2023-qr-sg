<?php

use App\Models\Categories;
use App\Models\Courses;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');


Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => 'string|required|email',
        'password' => 'string'
    ]);

    if (Auth::attempt($credentials)) {

        $user = User::where('email', $request->email)->first();

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'user' => $user->only([
                    'id',
                    'email',
                    'first_name',
                    'last_name',
                    'is_staff',
                    'created_at',
                    'updated_at'
                ])
            ]
        ], 200);
    }

    return response()->json([
        'message' => 'Invalid login'
    ], 400);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/logout', function () {
        auth()->user()->currentAccessToken()->delete();
    });

    Route::get('/student/myprofile', function (Request $request) {
        $user = $request->user();


        return response()->json(
            $user->only([
                'id',
                'email',
                'first_name',
                'last_name',
                'phone',
                'street',
                'city',
                'zip_code',
                'profile_picture'
            ]),
            200
        );
    });

    Route::post('/student/update', function (Request $request) {
        $validated = Validator::make($request->all(), [
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'street' => 'required|string',
            'city' => 'required|string'
        ]);

        if ($validated->fails()) {
            return response()->json([
                'message' => 'Missing details'
            ], 400);
        }

        if (Validator::make($request->all(), [
            'profile_picture' => 'mimes:jpg,png'
        ])->fails()) {
            return response()->json([
                'message' => 'Invalid or unsupported image format'
            ], 400);
        }

        if (Validator::make($request->all(), [
            'profile_picture' => 'max:200'
        ])->fails()) {
            return response()->json([
                'message' => 'Invalid file size'
            ], 400);
        }

        $phone = str_replace(" ", '', request()->phone);

        if (str_starts_with($phone, '+65')) {
            $phone = substr($phone, 3);
        }

        if (strlen($phone) != 8 || !ctype_digit($phone) || !in_array($phone[0], ['6', '8', '9']) || str_starts_with($phone, '99')) {
            return response()->json([
                'message' => 'Phone number is invalid'
            ], 400);
        }

        $zip_code = request()->zip_code;

        if (strlen($zip_code) != 6 || !ctype_digit($zip_code)) {
            return response()->json([
                'message' => 'Zip code is invalid'
            ], 400);
        }

        Auth::user()->update([
            'first_name' => request()->first_name,
            'last_name' => request()->last_name,
            'phone' => $phone,
            'street' => request()->street,
            'city' => request()->city,
            'zip_code' => $zip_code,
            'profile_picture' => request()->profile_picture,
        ]);

        return response()->json([
            'message' => 'Update OK'
        ], 200);
    });

    Route::post('/courses/add', function (Request $request) {
        if (!$request->user()->is_staff) {
            return response()->json([
                'Unauthorized user'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'course_name' => 'required|string',
            'course_description' => 'required|string',
            'available_slots' => 'required|integer',
            'course_image' => 'mimes:jpg,png|max:200',
            'course_price' => 'required|decimal:2'
        ],
        [
            'course_image.mimes' => 'Invalid or unsupported image format',
            'course_image.max' => 'Invalid file size',
        ]);

        if($validator->fails()){
            return response()->json([
                'message' => $validator->errors()
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
        ]);

        if ($validator->fails()){
            return response()->json([
                'message' => $validator->errors()
            ], 400);
        }

        Courses::create([
            'category_id' => request()->category_id,
            'course_name' => request()->course_name,
            'course_description' => request()->course_description,
            'available_slots' => request()->available_slots,
            'course_image' => request()->course_image,
            'course_price' => request()->course_price,
        ]);
    });

    Route::get('/courses', function(){
        
    });
});

Route::post('/student/register', function (Request $request) {
    $validated = Validator::make($request->all(), [
        'first_name' => 'required|string',
        'last_name' => 'required|string',
        'street' => 'required|string',
        'city' => 'required|string'
    ]);

    if ($validated->fails()) {
        return response()->json([
            'message' => 'Invalid user credentials'
        ], 400);
    }

    if (Validator::make(request()->all(), [
        "email" => "required|email"
    ])->fails()) {

        return response()->json([
            "message" => "Email is invalid"
        ], 400);
    }

    if (Validator::make(request()->all(), [
        'email' => 'unique:users|email'
    ])->fails()) {

        return response()->json([
            "message" => "Email already exists!"
        ], 400);
    }

    $phone = str_replace(' ', '', request()->phone);

    if (str_starts_with($phone, '+65')) {
        $phone = substr($phone, 3);
    }

    if (strlen($phone) != 8 || !ctype_digit($phone) || !in_array($phone[0], ['6', '8', '9']) || str_starts_with($phone, '99')) {
        return response()->json([
            'message' => 'Phone number is invalid'
        ], 400);
    }

    $zip_code = request()->zip_code;

    if (strlen($zip_code) != 6 || !ctype_digit($zip_code)) {
        return response()->json([
            'message' => 'Zip code is invalid'
        ], 400);
    }

    if (Validator::make(request()->all(), [
        'profile_picture' => 'mimes:jpg,png'
    ])->fails()) {
        return response()->json([
            'message' => 'Invalid or unsupported image format'
        ], 400);
    }

    if (Validator::make(request()->all(), [
        'profile_picture' => 'max:200'
    ])->fails()) {
        return response()->json([
            'message' => 'Invalid file size'
        ], 400);
    }

    $user = User::create([
        'email' => request()->email,
        'password' => request()->password,
        'first_name' => request()->first_name,
        'last_name' => request()->last_name,
        'phone' => $phone,
        'street' => request()->street,
        'city' => request()->city,
        'zip_code' => $zip_code,
        'profile_picture' => request()->profile_picture,
        'is_staff' => 0
    ]);

    $user->createToken('api')->plainTextToken;

    return response()->json([
        'message' => 'Registration success'
    ], 200);
});

Route::post('/staff/register', function (Request $request) {
    $validated = Validator::make($request->all(), [
        'first_name' => 'required|string',
        'last_name' => 'required|string',
        'street' => 'required|string',
        'city' => 'required|string'
    ]);

    if ($validated->fails()) {
        return response()->json([
            'message' => 'Invalid user credentials'
        ], 400);
    }

    if (Validator::make(request()->all(), [
        "email" => "required|email"
    ])->fails()) {

        return response()->json([
            "message" => "Email is invalid"
        ], 400);
    }

    if (Validator::make(request()->all(), [
        'email' => 'unique:users|email'
    ])->fails()) {

        return response()->json([
            "message" => "Email already exists!"
        ], 400);
    }

    $phone = str_replace(' ', '', request()->phone);

    if (str_starts_with($phone, '+65')) {
        $phone = substr($phone, 3);
    }

    if (strlen($phone) != 8 || !ctype_digit($phone) || !in_array($phone[0], ['6', '8', '9']) || str_starts_with($phone, '99')) {
        return response()->json([
            'message' => 'Phone number is invalid'
        ], 400);
    }

    $zip_code = request()->zip_code;

    if (strlen($zip_code) != 6 || !ctype_digit($zip_code)) {
        return response()->json([
            'message' => 'Zip code is invalid'
        ], 400);
    }

    if (Validator::make(request()->all(), [
        'profile_picture' => 'mimes:jpg,png'
    ])->fails()) {
        return response()->json([
            'message' => 'Invalid or unsupported image format'
        ], 400);
    }

    if (Validator::make(request()->all(), [
        'profile_picture' => 'max:200'
    ])->fails()) {
        return response()->json([
            'message' => 'Invalid file size'
        ], 400);
    }

    $user = User::create([
        'email' => request()->email,
        'password' => request()->password,
        'first_name' => request()->first_name,
        'last_name' => request()->last_name,
        'phone' => $phone,
        'street' => request()->street,
        'city' => request()->city,
        'zip_code' => $zip_code,
        'profile_picture' => request()->profile_picture,
        'is_staff' => 1
    ]);

    $user->createToken('api')->plainTextToken;

    return response()->json([
        'message' => 'Registration success'
    ], 200);
});
