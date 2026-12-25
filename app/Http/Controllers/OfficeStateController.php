<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class OfficeStateController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(OfficePageController::buildOfficeState()['state']);
    }
}
