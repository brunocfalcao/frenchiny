<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeviceAuthRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeviceAuthController extends Controller
{
    public function store(DeviceAuthRequest $request): JsonResponse
    {
        $deviceId = $request->string('device_id')->trim()->toString();
        $deviceName = $request->string('device_name')->trim()->toString() ?: 'iPhone';

        $result = DB::transaction(function () use ($deviceId, $deviceName): array {
            $user = User::query()->firstOrCreate(
                ['device_id' => $deviceId],
                ['name' => $deviceName],
            );

            $token = $user->createToken('mobile-'.$deviceName)->plainTextToken;

            return ['user' => $user, 'token' => $token];
        });

        return response()->json([
            'token' => $result['token'],
            'user' => [
                'id' => $result['user']->id,
                'name' => $result['user']->name,
            ],
        ]);
    }
}
