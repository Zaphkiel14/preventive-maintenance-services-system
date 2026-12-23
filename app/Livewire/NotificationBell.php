<?php

namespace App\Livewire;

use App\Models\User;
use App\Notifications\Reminder;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Throwable;

/**
 * The header's notices: the signed-in person's own, and nobody else's. Stays empty rather than break the page while the
 * notifications table is not there.
 */
class NotificationBell extends Component
{
    private const LIMIT = 10;

    #[Computed]
    public function unreadCount(): int
    {
        try {
            return $this->user()->unreadNotifications()->count();
        } catch (QueryException $exception) {
            report($exception);

            return 0;
        }
    }

    /**
     * The latest ten, newest first.
     *
     * @return list<array{id: string, title: string, body: string, time: CarbonInterface|null, read: bool, url: string|null}>
     */
    #[Computed]
    public function notices(): array
    {
        try {
            $notices = $this->user()->notifications()->limit(self::LIMIT)->get();
        } catch (QueryException $exception) {
            report($exception);

            return [];
        }

        return array_values($notices->map(fn (DatabaseNotification $notice): array => [
            'id' => (string) $notice->getKey(),
            'title' => $this->text($notice, 'title') ?: 'Notification',
            'body' => $this->text($notice, 'body'),
            'time' => $notice->created_at,
            'read' => $notice->read_at !== null,
            'url' => $this->url($notice),
        ])->all());
    }

    /** Mark one read and go where it leads. */
    public function open(string $id): void
    {
        $notice = $this->user()->notifications()->whereKey($id)->firstOrFail();
        $notice->markAsRead();
        unset($this->unreadCount, $this->notices);

        $url = $this->url($notice);

        if ($url !== null) {
            $this->redirect($url, navigate: true);
        }
    }

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications()->update(['read_at' => now()]);
        unset($this->unreadCount, $this->notices);
    }

    public function render(): View
    {
        return view('livewire.notification-bell');
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function text(DatabaseNotification $notice, string $key): string
    {
        $value = $notice->data[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    /** A path within the app, from a known route and plain parameters; null for anything else. */
    private function url(DatabaseNotification $notice): ?string
    {
        $route = $this->text($notice, 'route');
        $params = $notice->data['params'] ?? [];

        if (! in_array($route, Reminder::ROUTES, true) || ! is_array($params)) {
            return null;
        }

        try {
            return route($route, array_filter($params, is_scalar(...)), absolute: false);
        } catch (Throwable) {
            return null;
        }
    }
}
