<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A notice shown in the header bell, and emailed too when pmss.mail_reminders is on. The notice is written at once;
 * only the email waits for the queue.
 *
 * @phpstan-type Link array{route: string, params: array<string, string>}
 */
abstract class Reminder extends Notification implements ShouldQueue
{
    use Queueable;

    /** The only places a stored notice may lead. */
    public const ROUTES = ['schedule.index', 'maintenance.index', 'devices.index'];

    abstract public function title(): string;

    /** @return non-empty-list<string> plain text */
    abstract public function lines(): array;

    /** @return Link */
    abstract public function link(): array;

    /**
     * The database first, so a failing email never costs the notice.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return config('pmss.mail_reminders') === true ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /** Nobody deactivated since it was queued is written to. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User && $notifiable->isActive() && ! $notifiable->isServiceAccount();
    }

    /** @return array{title: string, body: string, route: string, params: array<string, string>} */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title(), 'body' => implode("\n", $this->lines()), ...$this->link()];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $link = $this->link();
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting($this->plain("Hello {$notifiable->name},"));

        foreach ($this->lines() as $line) {
            $message->line($this->plain($line));
        }

        return $message->action(__('Open in :app', ['app' => config('app.name')]), route($link['route'], $link['params']));
    }

    /**
     * Mail lines are Markdown, and these carry names, notes and offices: on one line, with nothing that could make a
     * link, image or formatting. HTML is escaped by the mail view.
     */
    private function plain(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return (string) preg_replace('/[\\\\`*_\[\]#|~!]/', '\\\\$0', $text);
    }
}
