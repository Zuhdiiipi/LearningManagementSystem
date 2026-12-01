<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PemberitahuanLms extends Notification
{
    public function __construct(
        private string $judul,
        private string $pesan,
        private string $url,
        private string $jenis,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'url' => $this->url,
            'jenis' => $this->jenis,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->judul)
            ->view([
                'html' => 'emails.pemberitahuan-lms',
                'text' => 'emails.pemberitahuan-lms-text',
            ], [
                'judul' => $this->judul,
                'nama' => $notifiable->name,
                'pesan' => $this->pesan,
            ]);
    }
}
