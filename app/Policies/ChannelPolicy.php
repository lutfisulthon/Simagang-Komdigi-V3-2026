<?php

namespace App\Policies;

use App\Models\Channel;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspaceAccess;
use Illuminate\Support\Facades\DB;

class ChannelPolicy
{
    use ChecksWorkspaceAccess;

    /**
     * Admin melihat semua channel BBLSDM. Akun industri (kantornya) dan super admin (kantor lain) melihat channel, kecuali percakapan
     * privat (DM dan channel tertutup). Pengguna lain harus anggota channel dan anggota aktif
     * workspace-nya, sehingga channel tim lain dan DM intern lain tertutup (403).
     * #pengumuman (tanpa workspace) terbuka untuk semua pengguna di kantor yang sama.
     */
    public function view(User $user, Channel $channel): bool
    {
        $tenantId = $this->kantorChannel($channel);

        if ($this->isWorkspaceAdmin($user, $tenantId)) {
            return ! $this->percakapanPrivatKantorLain($channel, $tenantId);
        }

        if ($this->hanyaMemantau($user, $tenantId)) {
            return $this->memantau($user, $tenantId) && $channel->type !== 'direct' && ! $channel->is_private;
        }

        if (! $this->canUseWorkspace($user)) {
            return false;
        }

        if ($channel->workspace_id === null) {
            $pusat = fn () => Tenant::pusat()?->id;

            return (int) ($channel->tenant_id ?? $pusat()) === (int) ($user->tenant_id ?? $pusat());
        }

        return $this->isChannelMember($user, $channel)
            && $this->isMember($user, $channel->workspace);
    }

    /** Kirim pesan, balas thread, dan mention. #pengumuman hanya untuk admin dan mentor. */
    public function post(User $user, Channel $channel): bool
    {
        if ($channel->is_archived || ! $this->view($user, $channel)) {
            return false;
        }

        if ($this->hanyaMemantau($user, $this->kantorChannel($channel))) {
            return false;
        }

        if ($channel->workspace_id === null) {
            return $this->isWorkspaceAdmin($user, $channel->tenant_id) || $user->isMentor();
        }

        $workspace = $channel->workspace;

        if ($this->isWorkspaceAdmin($user, $workspace->tenant_id)) {
            return ! $workspace->is_archived;
        }

        return $this->canWrite($user, $workspace);
    }

    /** Memberi reaksi: semua yang boleh melihat, kecuali yang hanya memantau. */
    public function react(User $user, Channel $channel): bool
    {
        return ! $this->hanyaMemantau($user, $this->kantorChannel($channel)) && $this->view($user, $channel);
    }

    /** Membuat channel di workspace: admin atau mentor workspace itu. Pemakaian: can('create', [Channel::class, $workspace]) */
    public function create(User $user, Workspace $workspace): bool
    {
        if ($workspace->is_archived) {
            return false;
        }

        return $this->isWorkspaceAdmin($user, $workspace->tenant_id) || $this->isWorkspaceMentor($user, $workspace);
    }

    /** Menghapus pesan orang lain dan pin pesan: admin, atau mentor di channel timnya. */
    public function moderate(User $user, Channel $channel): bool
    {
        if ($this->isWorkspaceAdmin($user, $tenantId = $this->kantorChannel($channel))) {
            return ! $this->percakapanPrivatKantorLain($channel, $tenantId);
        }

        return $channel->workspace_id !== null
            && $this->isWorkspaceMentor($user, $channel->workspace);
    }

    /** Mengarsipkan channel: admin, atau mentor di workspace channel itu. */
    public function archive(User $user, Channel $channel): bool
    {
        return $this->moderate($user, $channel);
    }

    /** Mention @channel: khusus admin dan mentor. */
    public function mentionAll(User $user, Channel $channel): bool
    {
        return $this->post($user, $channel)
            && ($this->isWorkspaceAdmin($user, $this->kantorChannel($channel)) || $user->isMentor());
    }

    /** DM dan channel tertutup di kantor selain BBLSDM tidak dibuka untuk super admin. */
    private function percakapanPrivatKantorLain(Channel $channel, ?int $tenantId): bool
    {
        $pusat = Tenant::pusat()?->id;

        return ($channel->type === 'direct' || $channel->is_private) && (int) ($tenantId ?? $pusat) !== (int) $pusat;
    }

    private function kantorChannel(Channel $channel): ?int
    {
        return $channel->workspace_id === null ? $channel->tenant_id : $channel->workspace?->tenant_id;
    }

    private function isChannelMember(User $user, Channel $channel): bool
    {
        return DB::table('channel_members')
            ->where('channel_id', $channel->id)
            ->where('user_id', $user->id)
            ->exists();
    }
}
