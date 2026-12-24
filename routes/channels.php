<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Workspace: aturan sama dengan WorkspacePolicy@view (anggota workspace atau admin).
Broadcast::channel('workspace.{workspaceId}', function ($user, $workspaceId) {
    $workspace = \App\Models\Workspace::find($workspaceId);

    return $workspace !== null && $user->can('view', $workspace);
});

// #pengumuman tiap kantor (tanpa workspace): aturan sama dengan ChannelPolicy@view.
Broadcast::channel('announcements.{tenantId}', function ($user, $tenantId) {
    $channel = \App\Models\Channel::whereNull('workspace_id')->where('tenant_id', $tenantId)->first();

    return $channel !== null && $user->can('view', $channel);
});

// Chat Publik: admin, mentor, peserta magang, dan industri yang aktif (sama dengan middleware public-chat), hanya ruang kantornya.
// "public-chat" = ruang BBLSDM, "public-chat.{id}" = ruang kantor lain (lihat PublicChat::channel).
Broadcast::channel('public-chat', function ($user) {
    return \App\Support\PublicChat::canAccess($user)
        && \App\Support\PublicChat::channel(\App\Support\PublicChat::kantorId($user)) === 'public-chat';
});
Broadcast::channel('public-chat.{kantorId}', function ($user, $kantorId) {
    return \App\Support\PublicChat::canAccess($user)
        && \App\Support\PublicChat::kantorId($user) === (int) $kantorId;
});
