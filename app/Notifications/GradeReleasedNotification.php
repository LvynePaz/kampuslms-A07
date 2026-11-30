<?php

namespace App\Notifications;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GradeReleasedNotification extends Notification
{
    use Queueable;

    public function __construct(public Submission $submission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        if (! $this->submission->relationLoaded('assignment')) {
            $this->submission->load('assignment');
        }

        return [
            'submission_id' => $this->submission->id,
            'title' => $this->submission->assignment?->title ?? 'Tugas',
        ];
    }
}
