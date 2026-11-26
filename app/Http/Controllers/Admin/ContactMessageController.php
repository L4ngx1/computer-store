<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContactMessage::query()->with('user:id,name,email')->latest();

        $status = SearchHelper::stringParam($request, 'status');
        if (in_array($status, ['new', 'read', 'replied'], true)) {
            $query->where('status', $status);
        }

        $q = SearchHelper::stringParam($request, 'q');
        if ($q !== '') {
            $like = '%' . SearchHelper::escapeLike($q) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('message', 'like', $like);
            });
        }

        $messages = $query->paginate(15)->withQueryString();
        $newCount = ContactMessage::query()->where('status', 'new')->count();

        return view('admin.contacts.index', compact('messages', 'newCount'));
    }

    public function updateStatus(Request $request, ContactMessage $contact): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:new,read,replied',
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $contact->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? $contact->admin_note,
            'replied_at' => $validated['status'] === 'replied'
                ? ($contact->replied_at ?? now())
                : ($validated['status'] === 'new' ? null : $contact->replied_at),
        ]);

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $contact->user_id,
                'actor_id' => Auth::id(),
                'action' => 'contact.updated',
                'description' => "Cập nhật trạng thái liên hệ #{$contact->id} -> {$validated['status']}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['contact_id' => $contact->id, 'status' => $validated['status']],
            ]);
        }

        return redirect()->back()->with('success', "Đã cập nhật liên hệ #{$contact->id}.");
    }

    public function destroy(Request $request, ContactMessage $contact): RedirectResponse
    {
        $id = $contact->id;
        $email = $contact->email;
        $contact->delete();

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => null,
                'actor_id' => Auth::id(),
                'action' => 'contact.deleted',
                'description' => "Xóa liên hệ #{$id} ({$email})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['contact_id' => $id, 'email' => $email],
            ]);
        }

        return redirect()->route('admin.contacts.index')->with('success', "Đã xóa tin nhắn liên hệ #{$id}.");
    }
}
