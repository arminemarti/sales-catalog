<?php

namespace App\Services;

use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActivityLogService
{
    public function log(
        User $user,
        string $action,
        ?Material $material = null,
        array $metadata = []
    ): void {
        DB::table('activity_logs')->insert([
            'user_id' => $user->id,
            'material_id' => $material?->id,
            'action' => $action,
            'metadata' => json_encode(
                $metadata,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'created_at' => now(),
        ]);
    }
}