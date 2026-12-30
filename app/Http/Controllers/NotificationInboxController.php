<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationInboxController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('kategori', 'all');
        $allowedTypes = [
            'pnbp' => 'pnbp-reminder',
            'revisi' => 'revisi-berkas',
            'selesai' => 'layanan-selesai',
        ];

        $user = $request->user();
        $query = $user->notifications()->latest();

        if (isset($allowedTypes[$filter])) {
            $query->where('type', $allowedTypes[$filter]);
        } else {
            $filter = 'all';
        }

        $notifications = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
            'pnbp' => $user->notifications()->where('type', 'pnbp-reminder')->count(),
            'revisi' => $user->notifications()->where('type', 'revisi-berkas')->count(),
            'selesai' => $user->notifications()->where('type', 'layanan-selesai')->count(),
        ];

        return view('notifications.index', compact('notifications', 'filter', 'counts'));
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail()
            ->markAsRead();

        return back()->with('status', 'Pesan inbox ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Seluruh pesan inbox ditandai sudah dibaca.');
    }
}
