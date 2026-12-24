<?php

namespace App\Providers;

use App\Models\Intern;
use App\Models\Mentor;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use App\Models\Workspace;
use App\Observers\InternObserver;
use App\Observers\MentorObserver;
use App\Observers\MessageObserver;
use App\Services\MitraVerifikasiService;
use App\Services\WorkspaceProvisioner;
use App\Support\WorkspaceBroadcast;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Kebijakan password untuk pendaftaran dan reset: minimal 8 karakter, memuat huruf dan angka.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Di belakang Cloudflare + nginx request terbaca http; paksa https agar redirect tidak diblokir CSP form-action.
        if (app()->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Verifikasi akun mitra: kunci menu dan kartu status di sisi mitra, angka antrean di sidebar admin.
        View::composer([
            'layouts.partials.industri-nav', 'layouts.partials.institusi-nav',
            'industri.dashboard', 'institusi.dashboard',
        ], function ($view) {
            $user = auth()->user();

            if ($user && ($user->isIndustri() || $user->isInstitusi())) {
                // Dipakai beberapa bagian halaman sekaligus: cukup dihitung sekali per request.
                $data = request()->attributes->get('mitraApproval') ?? app(MitraVerifikasiService::class)->untukUser($user);
                request()->attributes->set('mitraApproval', $data);
                $view->with('mitraApproval', $data);
            }
        });
        View::composer('layouts.partials.admin-nav', function ($view) {
            $jumlah = request()->attributes->get('mitraPendingCount') ?? app(MitraVerifikasiService::class)->jumlahMenunggu();
            request()->attributes->set('mitraPendingCount', $jumlah);
            $view->with('mitraPendingCount', $jumlah);
        });

        View::composer('admin.dashboard', fn ($view) => $view->with('mitraQueue', app(MitraVerifikasiService::class)->ringkasanAntrean()));

        Intern::observe(InternObserver::class);
        Mentor::observe(MentorObserver::class);
        Message::observe(MessageObserver::class);

        // Notifikasi baru tersimpan → sinyal realtime ke lonceng user (bila realtime aktif).
        DatabaseNotification::created(function (DatabaseNotification $notification) {
            if ($notification->notifiable_type === User::class) {
                WorkspaceBroadcast::notified((int) $notification->notifiable_id);
            }
        });

        // Reaksi emoji tidak menyentuh baris pesan, jadi diteruskan sebagai perubahan pesan juga.
        $reactionChanged = function (MessageReaction $reaction): void {
            $channel = $reaction->message?->channel;

            if ($channel) {
                WorkspaceBroadcast::messageChanged($channel);
            }
        };
        MessageReaction::created($reactionChanged);
        MessageReaction::deleted($reactionChanged);

        // Intern dihapus: arsipkan Space-nya agar tidak menjadi workspace yatim yang masih bisa ditulisi.
        // Harus sebelum baris terhapus, karena setelah itu workspaces.intern_id menjadi NULL oleh foreign key.
        Intern::deleting(function (Intern $intern) {
            Workspace::where('type', 'intern')->where('intern_id', $intern->id)->update(['is_archived' => true]);
        });

        // Mentor dihapus: interns.mentor_id di-NULL oleh foreign key tanpa event model. Catat intern bimbingannya
        // sebelum dihapus, lalu sinkronkan ulang supaya mereka dianggap tanpa mentor dan admin diberi tahu.
        $orphanedInterns = [];

        Mentor::deleting(function (Mentor $mentor) use (&$orphanedInterns) {
            $orphanedInterns[$mentor->id] = Intern::where('mentor_id', $mentor->id)->where('is_active', true)->pluck('id')->all();
        });

        Mentor::deleted(function (Mentor $mentor) use (&$orphanedInterns) {
            $internIds = $orphanedInterns[$mentor->id] ?? [];
            unset($orphanedInterns[$mentor->id]);

            foreach (Intern::whereIn('id', $internIds)->get() as $intern) {
                try {
                    app(WorkspaceProvisioner::class)->sync($intern);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

        // Menghapus User langsung menghapus intern lewat cascade database (tanpa event model), jadi dicegat di sini juga.
        User::deleting(function (User $user) {
            Workspace::where('type', 'intern')
                ->whereIn('intern_id', Intern::where('user_id', $user->id)->select('id'))
                ->update(['is_archived' => true]);
        });
    }
}
