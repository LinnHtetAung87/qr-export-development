<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user() && $request->user()->hasRole('admin'), 403);
        $logs = ActivityLog::with('user')->latest()->limit(100)->get();
        return view('admin.activity.index', compact('logs'));
    }
}
