<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Tim/bagian milik kantor industri yang sedang login.
 * Model Team tersaring tenant (TenantScope), jadi kantor hanya melihat dan mengubah timnya sendiri.
 */
class IndustriTeamController extends Controller
{
    public function index()
    {
        $teams = Team::withCount(['mentors', 'interns'])
            ->orderBy('name')
            ->paginate(10);

        return view('industri.team.index', compact('teams'));
    }

    public function create()
    {
        return view('industri.team.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', $this->namaUnik()],
        ], [
            'name.unique' => 'Nama tim sudah dipakai di kantor Anda.',
        ]);

        Team::create($validated);

        return redirect()->route('industri.team.index')
            ->with('success', 'Tim berhasil ditambahkan.');
    }

    public function edit(Team $team)
    {
        return view('industri.team.edit', compact('team'));
    }

    public function update(Request $request, Team $team)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', $this->namaUnik()->ignore($team->id)],
        ], [
            'name.unique' => 'Nama tim sudah dipakai di kantor Anda.',
        ]);

        $team->update($validated);

        return redirect()->route('industri.team.index')
            ->with('success', 'Tim berhasil diperbarui.');
    }

    public function destroy(Team $team)
    {
        // Mentor & peserta tetap ada, hanya dilepas dari tim.
        $team->mentors()->update(['team_id' => null]);
        $team->interns()->update(['team_id' => null]);

        $team->delete();

        return redirect()->route('industri.team.index')
            ->with('success', 'Tim berhasil dihapus.');
    }

    private function namaUnik()
    {
        return Rule::unique('teams', 'name')->where('tenant_id', Tenant::currentId());
    }
}
