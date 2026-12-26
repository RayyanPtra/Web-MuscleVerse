<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamMemberRequest;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeamMemberController extends Controller
{
    public function index(): View
    {
        return view('admin.tim.index', ['members' => TeamMember::with('pembuat')->urut()->get()]);
    }

    public function create(): View
    {
        return view('admin.tim.form', [
            'member' => new TeamMember(['urutan' => (TeamMember::max('urutan') ?? 0) + 10]),
        ]);
    }

    public function store(TeamMemberRequest $request): RedirectResponse
    {
        $member = new TeamMember($request->validated());
        $member->dibuat_oleh = $request->user()->id;
        $member->save();

        return redirect()->route('admin.tim.index')->with('status', $member->nama.' ditambahkan ke tim.');
    }

    public function edit(TeamMember $member): View
    {
        return view('admin.tim.form', ['member' => $member]);
    }

    public function update(TeamMemberRequest $request, TeamMember $member): RedirectResponse
    {
        $member->update($request->validated());

        return redirect()->route('admin.tim.index')->with('status', 'Data '.$member->nama.' diperbarui.');
    }

    public function destroy(TeamMember $member): RedirectResponse
    {
        $member->delete();

        return redirect()->route('admin.tim.index')->with('status', $member->nama.' dihapus dari tim.');
    }
}
