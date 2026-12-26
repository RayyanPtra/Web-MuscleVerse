<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamMemberRequest;
use App\Http\Resources\TeamMemberResource;
use App\Models\TeamMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** REST API anggota tim. */
class TeamMemberController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return TeamMemberResource::collection(TeamMember::urut()->get());
    }

    public function show(TeamMember $member): TeamMemberResource
    {
        return new TeamMemberResource($member);
    }

    public function store(TeamMemberRequest $request): JsonResponse
    {
        $member = new TeamMember($request->validated());
        $member->dibuat_oleh = $request->user()->id;
        $member->save();

        return (new TeamMemberResource($member->refresh()->load('pembuat')))
            ->additional(['message' => 'Anggota tim berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(TeamMemberRequest $request, TeamMember $member): TeamMemberResource
    {
        $member->update($request->validated());

        return (new TeamMemberResource($member->load('pembuat')))->additional(['message' => 'Anggota tim berhasil diperbarui.']);
    }

    public function destroy(TeamMember $member): JsonResponse
    {
        $member->delete();

        return response()->json(['message' => $member->nama.' berhasil dihapus dari tim.']);
    }
}
