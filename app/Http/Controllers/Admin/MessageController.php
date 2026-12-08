<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $messages = ContactMessage::orderByRaw("CASE status WHEN 'new' THEN 0 ELSE 1 END")
            ->latest()
            ->simplePaginate(20);

        $selectedId = (int) $request->query('message', 0);
        $selectedMessage = $selectedId
            ? ($messages->getCollection()->firstWhere('id', $selectedId) ?? ContactMessage::find($selectedId))
            : null;
        $selectedMessage ??= $messages->first();

        return view('admin.messages.index', [
            'messages' => $messages,
            'selectedMessage' => $selectedMessage,
            'newCount' => ContactMessage::where('status', 'new')->count(),
            'totalCount' => ContactMessage::count(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->status === 'new') {
            $message->forceFill(['status' => 'read'])->save();
        }

        return view('admin.messages.show', compact('message'));
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['new', 'read', 'replied'])]]);

        $message->forceFill(['status' => $data['status']])->save();
        ActivityLog::record('message.status', "Marked message #{$message->id} as {$data['status']}");

        return back()->with('status', 'Message marked as '.$data['status'].'.');
    }
}
