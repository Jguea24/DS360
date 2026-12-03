<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        return AdminActivityLog::with('admin:id,name,email')
            ->latest('id')->paginate(min(max($request->integer('per_page', 30), 1), 100));
    }
}
