<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** The account the current token belongs to. */
    public function __invoke(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }
}
