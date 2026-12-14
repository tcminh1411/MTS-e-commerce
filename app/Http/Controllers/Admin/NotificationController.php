<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\AdminActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class NotificationController extends Controller
{
    private function inbox(Request $request): MorphMany
    {
        return $request->user()->notifications()->where('type', AdminActivityNotification::class);
    }

    private function countUnread(Request $request): int
    {
        return $this->inbox($request)->whereNull('read_at')->count();
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'filter' => ['sometimes', 'in:all,unread'],
            'cursor' => ['nullable', 'string', 'max:1024'],
        ]);
        $data = ['unread' => $this->countUnread($request)];

        if (! $request->boolean('count_only')) {
            $page = $this->inbox($request)
                ->when($request->input('filter') === 'unread', fn ($query) => $query->whereNull('read_at'))
                ->reorder()->latest('created_at')->orderByDesc('id')
                ->cursorPaginate(12);

            $data['next'] = $page->nextCursor()?->encode();
            $data['items'] = $page->getCollection()->map(function (DatabaseNotification $note) {
                $payload = $note->data;
                // Chỉ dùng đường dẫn nội bộ, kể cả với dữ liệu cũ chứa tên miền khác.
                $path = parse_url((string) ($payload['url'] ?? ''), PHP_URL_PATH);
                $url = is_string($path) && preg_match('~^/admin/[A-Za-z0-9_/-]+$~D', $path) ? $path : null;

                return [
                    'id' => $note->id,
                    'title' => $payload['title'] ?? 'Thông báo',
                    'message' => $payload['message'] ?? '',
                    'actor' => $payload['actor'] ?? '',
                    'time' => $note->created_at->timezone('Asia/Ho_Chi_Minh')->format('H:i · d/m/Y'),
                    'url' => $url,
                    'unread' => $note->unread(),
                    'readUrl' => route('admin.notifications.read', $note->id, false),
                ];
            })->values();
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $this->inbox($request)->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['unread' => $this->countUnread($request)]);
    }

    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        $this->inbox($request)->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['unread' => $this->countUnread($request)])
            : back();
    }
}
