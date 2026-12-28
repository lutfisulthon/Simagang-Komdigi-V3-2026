<?php

namespace App\Notifications\Channels;

use App\Models\Channel;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Notifications\Notification;

/**
 * Kanal push notification ke aplikasi mobile. Isi diambil dari toFcm() bila ada,
 * selain itu dari toArray(): judul dari 'kind', 'message' jadi isi, dan id terkait
 * (task/workspace/channel) ikut di data supaya aplikasi bisa membuka halaman yang sesuai.
 */
class FcmChannel
{
    /** Judul push per jenis notifikasi (kunci = NotificationPreferences::CATALOG type). */
    private const TITLES = [
        'task_assigned' => 'Tugas Baru',
        'task_in_review' => 'Tugas Menunggu Review',
        'task_approved' => 'Tugas Disetujui',
        'task_revision' => 'Tugas Perlu Revisi',
        'task_due_soon' => 'Deadline Besok',
        'task_overdue' => 'Tugas Terlambat',
        'task_commented' => 'Komentar Baru',
        'deadline_extended' => 'Deadline Diperpanjang',
        'sprint_leader' => 'Ketua Sprint',
        'sprint_to_divide' => 'Tugas Menunggu Dibagi',
        'group_joined' => 'Kelompok Baru',
        'mentioned' => 'Anda Disebut',
        'announcement' => 'Pengumuman',
        'intern_joined' => 'Intern Baru',
        'intern_without_mentor' => 'Intern Tanpa Mentor',
        'report_reviewed' => 'Laporan Akhir',
        'certificate_issued' => 'Sertifikat Terbit',
    ];

    /** Kunci data yang diteruskan ke aplikasi untuk navigasi. */
    private const DATA_KEYS = ['kind', 'task_id', 'workspace_id', 'channel_id', 'message_id', 'sprint_id'];

    public function __construct(private FcmService $fcm)
    {
    }

    /** True bila FCM aktif dan user punya minimal satu perangkat terdaftar. */
    public static function reaches(object $notifiable): bool
    {
        return $notifiable instanceof User
            && app(FcmService::class)->enabled()
            && $notifiable->fcmTokens()->exists();
    }

    public static function titleFor(?string $kind): string
    {
        return self::TITLES[$kind] ?? 'SIMAGANG';
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User) {
            return;
        }

        if (method_exists($notification, 'toFcm')) {
            $payload = $notification->toFcm($notifiable);
        } else {
            $array = $notification->toArray($notifiable);
            $data = array_filter(
                array_intersect_key($array, array_flip(self::DATA_KEYS)),
                fn ($v) => is_scalar($v),
            );

            // Pesan channel (mis. pengumuman) perlu workspace_id supaya aplikasi bisa membuka chat-nya.
            if (! empty($data['channel_id']) && empty($data['workspace_id'])) {
                $workspaceId = Channel::whereKey($data['channel_id'])->value('workspace_id');
                if ($workspaceId) {
                    $data['workspace_id'] = $workspaceId;
                }
            }

            $payload = [
                'title' => self::titleFor($array['kind'] ?? null),
                'body' => (string) ($array['message'] ?? ''),
                'data' => $data,
            ];
        }

        if (($payload['body'] ?? '') === '') {
            return;
        }

        $this->fcm->sendToUser($notifiable, $payload['title'] ?? 'SIMAGANG', $payload['body'], $payload['data'] ?? []);
    }
}
