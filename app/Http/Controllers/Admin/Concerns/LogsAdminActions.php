<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AdminLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait LogsAdminActions
{
    protected function logAction(Request $request, string $action, ?Model $subject = null, array $meta = []): void
    {
        AdminLog::create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
            'ip' => $request->ip(),
        ]);
    }
}
