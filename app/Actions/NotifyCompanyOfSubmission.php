<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Contracts\Submission;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewSubmissionReceived;
use App\Support\AdminPush;
use App\Support\SiteSettings;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as AdminNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class NotifyCompanyOfSubmission
{
    public function __construct(private SiteSettings $settings, private AdminPush $push) {}

    /**
     * Emails the company, puts a notification in the admin panel and on admins' phones.
     * A failure is logged but never shown to the visitor, because the submission is already safely stored.
     */
    public function handle(Model&Submission $submission, NewSubmissionReceived $notification): void
    {
        try {
            Notification::route('mail', $this->settings->notificationEmail())->notify($notification);
        } catch (Throwable $e) {
            report($e);
        }

        try {
            $this->notifyAdmins($submission, $notification->title);
        } catch (Throwable $e) {
            report($e);
        }

        if ($this->push->isConfigured()) {
            $message = $this->pushMessage($submission, $notification->title);

            // Sent once the visitor's page has been returned, so a slow push service never delays it.
            defer(function () use ($message): void {
                try {
                    $this->push->toAdmins($message);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }
    }

    private function notifyAdmins(Model&Submission $submission, string $title): void
    {
        $admins = User::query()->where('role', UserRole::Admin)->get();

        if ($admins->isEmpty()) {
            return;
        }

        $viewUrl = $this->viewUrl($submission);

        $notification = AdminNotification::make()
            ->title("{$title} · {$submission->reference()}")
            ->body($this->summary($submission))
            ->icon(Heroicon::OutlinedInboxArrowDown)
            ->iconColor('primary')
            ->actions($viewUrl === null ? [] : [
                Action::make('view')
                    ->label(__('View request'))
                    ->button()
                    ->url($viewUrl)
                    // The admin panel navigates without a page reload, so the slide-over must be closed explicitly.
                    ->alpineClickHandler("markAsRead(); \$dispatch('close-modal', { id: 'database-notifications' })"),
                Action::make('markAsRead')
                    ->label(__('Mark as read'))
                    ->link()
                    ->markAsRead(),
            ]);

        // Filament queues database notifications; sent now, they don't depend on a queue worker.
        Notification::sendNow($admins, $notification->toDatabase());
    }

    /**
     * What was asked for, then name (and company), email and phone, one per line.
     * Visitor text is escaped because the body is rendered as HTML.
     */
    private function summary(Model&Submission $submission): string
    {
        $company = $submission->getAttribute('company_name') ?? $submission->getAttribute('company');

        $lines = [
            implode(' · ', array_filter([$submission->senderName(), is_string($company) ? $company : null])),
            $submission->getAttribute('email'),
            $submission->getAttribute('phone'),
        ];

        $lines = array_filter($lines, fn (mixed $line): bool => is_string($line) && $line !== '');
        $body = array_map(fn (string $line): string => e(Str::limit($line, 120)), $lines);

        $subject = '<strong>'.e(Str::limit($submission->subjectLine(), 120)).'</strong>';

        if ($submission instanceof Order && $submission->exceedsStock()) {
            $subject .= '<br><strong>'.e(__('Only :count in stock', ['count' => $submission->product?->stock_quantity])).'</strong>';
        }

        return implode('<br>', [$subject, ...$body]);
    }

    private function viewUrl(Model&Submission $submission): ?string
    {
        $resource = Filament::getPanel('admin')->getModelResource($submission);

        return $resource === null ? null : $resource::getUrl('view', ['record' => $submission], panel: 'admin');
    }

    /**
     * Plain text for the lock screen: what was asked for, then who asked and their phone.
     *
     * @return array{title: string, body: string, url: string, tag: string}
     */
    private function pushMessage(Model&Submission $submission, string $title): array
    {
        $phone = $submission->getAttribute('phone');
        $subject = $submission->subjectLine();

        if ($submission instanceof Order && $submission->exceedsStock()) {
            $subject .= ' ('.__('only :count in stock', ['count' => $submission->product?->stock_quantity]).')';
        }

        $lines = [
            Str::limit($subject, 100),
            Str::limit(implode(' · ', array_filter([$submission->senderName(), is_string($phone) ? $phone : null])), 100),
        ];

        return [
            'title' => $title,
            'body' => implode("\n", array_filter($lines, fn (string $line): bool => $line !== '')),
            'url' => $this->viewUrl($submission) ?? Filament::getPanel('admin')->getUrl() ?? url('/admin'),
            'tag' => $submission->reference(),
        ];
    }
}
