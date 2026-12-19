<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ErrorLog;
use App\Models\SmsLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function audit(Request $request): View
    {
        $prefix = trim((string) $request->query('action', ''));

        return view('admin.audit', [
            'logs' => ActivityLog::with('user:id,name')
                ->when($prefix !== '', fn ($q) => $q->where('action', 'like', addcslashes($prefix, '%_\\').'%'))
                ->latest('created_at')->simplePaginate(30)->withQueryString(),
            'prefix' => $prefix,
            'groups' => ['auth', 'equipment', 'targets', 'alert', 'user', 'article', 'faq', 'testimonial', 'contact', 'report'],
        ]);
    }

    public function errors(): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        return view('admin.errors', ['errorLogs' => ErrorLog::latest('created_at')->simplePaginate(30)]);
    }

    public function sms(): View
    {
        return view('admin.sms', [
            'logs' => SmsLog::with('user:id,name')->latest('created_at')->simplePaginate(30),
            'enabled' => app(\App\Services\SmsService::class)->enabled(),
            'recipients' => \App\Models\User::where('role', \App\Models\User::ROLE_OWNER)->where('sms_alerts', true)->where('is_approved', true)->whereNotNull('phone')->count(),
        ]);
    }
}
