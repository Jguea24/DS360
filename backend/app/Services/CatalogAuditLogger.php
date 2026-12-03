<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CatalogAuditLogger
{
    public function record(Request $request, string $action, ?Model $subject = null, array $metadata = []): void
    {
        AdminActivityLog::create([
            'admin_user_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass() ?? ($subject ? $subject::class : null),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
        ]);
        Cache::forget(CatalogService::HOME_CACHE_KEY);
    }
}
