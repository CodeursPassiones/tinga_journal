<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

/** Refonte C (#49) : boîte de réception des messages de contact. */
class ContactMessageAdminController extends Controller
{
    public function index()
    {
        $messages = ContactMessage::orderByDesc('created_at')->orderByDesc('id')->paginate(20);

        return view('v2.pages.admin.contact-messages.index', [
            'messages' => $messages,
            'unread' => ContactMessage::unread()->count(),
        ]);
    }

    public function show(ContactMessage $message)
    {
        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        return view('v2.pages.admin.contact-messages.show', ['message' => $message]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        $action = $request->validate(['action' => ['required', 'in:read,unread,handled,unhandled']])['action'];

        match ($action) {
            'read' => $message->update(['read_at' => $message->read_at ?? now()]),
            'unread' => $message->update(['read_at' => null]),
            'handled' => $message->update(['handled_at' => now(), 'read_at' => $message->read_at ?? now()]),
            'unhandled' => $message->update(['handled_at' => null]),
        };

        return back()->with('success', 'Message mis à jour.');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.contact-messages.index')->with('success', 'Message supprimé.');
    }
}
