<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Disposition\ResendDispositionRequest;
use App\Http\Requests\Disposition\StoreDispositionRequest;
use App\Http\Requests\Disposition\SubmitDispositionSignedRequest;
use App\Http\Resources\DispositionResource;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use App\Models\Schedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DispositionController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = $request->integer('per_page', 10);

        $query = Disposition::query()
            ->with(['creator', 'recipients.teacher.user', 'recipients.classroom'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $keyword = $request->string('q')->toString();
                $q->where(function ($inner) use ($keyword) {
                    $inner->where('title', 'like', "%{$keyword}%")
                        ->orWhere('no_surat', 'like', "%{$keyword}%")
                        ->orWhere('no_agenda', 'like', "%{$keyword}%")
                        ->orWhere('perihal', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('month'), fn ($q) => $q->where('month', $request->integer('month')))
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->when($request->filled('no_surat'), fn ($q) => $q->where('no_surat', 'like', '%' . $request->no_surat . '%'))
            ->when($request->filled('no_agenda'), fn ($q) => $q->where('no_agenda', 'like', '%' . $request->no_agenda . '%'))
            ->orderByDesc('created_at');

        if ($user->isTeacher()) {
            $teacherId = $user->teacher?->id;
            $query->whereHas('recipients', fn ($q) => $q->where('teacher_id', $teacherId));
        }

        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            DispositionResource::collection($paginator)
        );
    }

    public function store(StoreDispositionRequest $request): JsonResponse
    {
        $payload = $request->validated();

        $disposition = DB::transaction(function () use ($request, $payload) {
            $path = $request->file('draft_file')->store('dispositions/drafts', 'public');

            $disposition = Disposition::create([
                'created_by' => $request->user()->id,
                'title' => $payload['title'],
                'no_surat' => $payload['no_surat'] ?? null,
                'no_agenda' => $payload['no_agenda'] ?? null,
                'description' => $payload['description'] ?? null,
                'perihal' => $payload['perihal'] ?? null,
                'kepada' => $payload['kepada'] ?? null,
                'jumlah_lampiran' => $payload['jumlah_lampiran'] ?? 0,
                'jenis_surat' => $payload['jenis_surat'] ?? null,
                'klasifikasi_surat' => $payload['klasifikasi_surat'] ?? null,
                'sifat_surat' => $payload['sifat_surat'] ?? null,
                'tanggal_surat' => $payload['tanggal_surat'] ?? null,
                'tanggal_batas_baca' => $payload['tanggal_batas_baca'] ?? null,
                'pejabat_penandatangan' => $payload['pejabat_penandatangan'] ?? null,
                'asal_surat' => $payload['asal_surat'] ?? null,
                'tanggal_undangan' => $payload['tanggal_undangan'] ?? null,
                'waktu_undangan' => $payload['waktu_undangan'] ?? null,
                'lokasi_undangan' => $payload['lokasi_undangan'] ?? null,
                'month' => $payload['month'] ?? null,
                'year' => $payload['year'] ?? null,
                'status' => 'assigned',
                'draft_file_path' => $path,
            ]);

            foreach ($payload['classroom_ids'] as $classroomId) {
                $teacherIds = Schedule::query()
                    ->where('classroom_id', $classroomId)
                    ->distinct()
                    ->pluck('teacher_id')
                    ->filter()
                    ->values();

                foreach ($teacherIds as $teacherId) {
                    DispositionRecipient::create([
                        'disposition_id' => $disposition->id,
                        'teacher_id' => $teacherId,
                        'classroom_id' => $classroomId,
                        'status' => 'assigned',
                    ]);
                }
            }

            return $disposition;
        });

        return $this->createdResponse(
            new DispositionResource($disposition->load(['creator', 'recipients.teacher.user', 'recipients.classroom'])),
            'Disposisi surat berhasil dibuat dan dikirim ke guru.'
        );
    }

    public function show(string $id): JsonResponse
    {
        $disposition = Disposition::with(['creator', 'recipients.teacher.user', 'recipients.classroom'])->find($id);
        if (! $disposition) {
            return $this->notFoundResponse('Disposisi tidak ditemukan.');
        }

        return $this->successResponse(new DispositionResource($disposition));
    }

    public function submitSigned(
        SubmitDispositionSignedRequest $request,
        string $dispositionId,
        string $recipientId
    ): JsonResponse {
        $teacherId = $request->user()->teacher?->id;
        if (! $teacherId) {
            return $this->forbiddenResponse('Hanya guru yang dapat mengunggah surat bertanda tangan.');
        }

        $recipient = DispositionRecipient::with('disposition')
            ->where('id', $recipientId)
            ->where('disposition_id', $dispositionId)
            ->where('teacher_id', $teacherId)
            ->first();

        if (! $recipient) {
            return $this->forbiddenResponse('Disposisi ini bukan untuk Anda.');
        }

        $path = $request->file('signed_file')->store('dispositions/signed', 'public');

        if ($recipient->signed_file_path && Storage::disk('public')->exists($recipient->signed_file_path)) {
            Storage::disk('public')->delete($recipient->signed_file_path);
        }

        $recipient->update([
            'signed_file_path' => $path,
            'signed_at' => now(),
            'status' => 'signed',
            'note' => $request->input('note'),
        ]);

        $this->refreshDispositionStatus($recipient->disposition);

        return $this->successResponse(
            new DispositionResource($recipient->disposition->fresh(['creator', 'recipients.teacher.user', 'recipients.classroom'])),
            'Surat bertanda tangan berhasil dikirim ulang ke admin.'
        );
    }

    public function resend(ResendDispositionRequest $request, string $id): JsonResponse
    {
        $disposition = Disposition::with('recipients')->find($id);
        if (! $disposition) {
            return $this->notFoundResponse('Disposisi tidak ditemukan.');
        }

        $path = $request->file('draft_file')->store('dispositions/drafts', 'public');

        if ($disposition->draft_file_path && Storage::disk('public')->exists($disposition->draft_file_path)) {
            Storage::disk('public')->delete($disposition->draft_file_path);
        }

        foreach ($disposition->recipients as $recipient) {
            if ($recipient->signed_file_path && Storage::disk('public')->exists($recipient->signed_file_path)) {
                Storage::disk('public')->delete($recipient->signed_file_path);
            }

            $recipient->update([
                'signed_file_path' => null,
                'signed_at' => null,
                'status' => 'assigned',
                'note' => $request->input('note'),
            ]);
        }

        $disposition->update([
            'draft_file_path' => $path,
            'status' => 'assigned',
            'resend_count' => $disposition->resend_count + 1,
            'archived_at' => null,
            'archived_by' => null,
        ]);

        return $this->successResponse(
            new DispositionResource($disposition->fresh(['creator', 'recipients.teacher.user', 'recipients.classroom'])),
            'Surat disposisi berhasil dikirim ulang ke guru.'
        );
    }

    public function archive(Request $request, string $id): JsonResponse
    {
        $disposition = Disposition::find($id);
        if (! $disposition) {
            return $this->notFoundResponse('Disposisi tidak ditemukan.');
        }

        $disposition->update([
            'status' => 'archived',
            'archived_at' => now(),
            'archived_by' => $request->user()->id,
        ]);

        return $this->successResponse(
            new DispositionResource($disposition->load(['creator', 'recipients.teacher.user', 'recipients.classroom'])),
            'Surat berhasil diarsipkan.'
        );
    }

    public function downloadDraft(string $id)
    {
        $disposition = Disposition::find($id);
        if (! $disposition || ! Storage::disk('public')->exists($disposition->draft_file_path)) {
            abort(404);
        }

        return Storage::disk('public')->download($disposition->draft_file_path);
    }

    public function downloadSigned(string $dispositionId, string $recipientId)
    {
        $recipient = DispositionRecipient::query()
            ->where('id', $recipientId)
            ->where('disposition_id', $dispositionId)
            ->first();

        if (! $recipient || ! $recipient->signed_file_path || ! Storage::disk('public')->exists($recipient->signed_file_path)) {
            abort(404);
        }

        return Storage::disk('public')->download($recipient->signed_file_path);
    }

    private function refreshDispositionStatus(Disposition $disposition): void
    {
        $pending = $disposition->recipients()->where('status', '!=', 'signed')->exists();

        $disposition->update([
            'status' => $pending ? 'assigned' : 'signed',
        ]);
    }
}
