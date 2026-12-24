<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Admin\AdminPublicChatController;
use App\Models\PublicChatMember;
use App\Models\PublicChatMessage;
use App\Models\User;
use App\Support\PublicChat;

/**
 * Akun industri membaca dan memoderasi ruang Chat Publik kantornya sendiri.
 * Tindakan admin BBLSDM (menyembunyikan pesan, membungkam) tidak dapat dibatalkan dari sini.
 */
class IndustriPublicChatController extends AdminPublicChatController
{
    protected string $rute = 'industri.public-chat';

    protected function batasKantor(): ?int
    {
        return auth()->user()->kantorPantauan() ?? abort(403);
    }

    protected function pastikanPesan(PublicChatMessage $message): void
    {
        abort_unless($message->kantorId() === $this->batasKantor(), 404);
        abort_if(PublicChat::roleOf($message->user) === 'admin', 403, 'Pesan admin tidak dapat dimoderasi.');
        abort_if((bool) $message->hiddenBy?->isAdmin(), 403, 'Pesan ini disembunyikan oleh admin BBLSDM.');
    }

    protected function pastikanUser(User $user): void
    {
        abort_unless(PublicChat::kantorId($user) === $this->batasKantor(), 404);
        $member = PublicChatMember::with('mutedBy')->find($user->id);
        abort_if($member?->isMuted() && $member->mutedBy?->isAdmin(), 403, 'Pengguna ini dibungkam oleh admin BBLSDM.');
    }
}
