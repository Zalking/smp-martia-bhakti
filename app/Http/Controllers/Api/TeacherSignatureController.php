<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeacherSignature\StoreTeacherSignatureRequest;
use App\Repositories\Interfaces\TeacherSignatureRepositoryInterface;
use App\Services\SignatureService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherSignatureController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SignatureService $signatureService,
        private readonly TeacherSignatureRepositoryInterface $signatureRepo,
    ) {}

    /**
     * [ADMIN] Buat Draf Laporan.
     * POST /api/signatures/draft
     */
    public function storeDraft(StoreTeacherSignatureRequest $request): JsonResponse
    {
        $draft = $this->signatureService->createDraft(
            $request->classroom_id,
            $request->month,
            $request->year
        );

        return $this->createdResponse($draft, 'Draf laporan absensi berhasil dibuat oleh Admin.');
    }

    /**
     * [GURU] Sahkan Laporan.
     * POST /api/signatures/{id}/sign
     */
    public function signReport(Request $request, string $id): JsonResponse
    {
        $teacher = $request->user()->teacher;
        if (! $teacher) return $this->forbiddenResponse('Hanya wali kelas yang dapat mengesahkan laporan.');

        $signedReport = $this->signatureService->signReport($id, $teacher->id);

        return $this->successResponse($signedReport, 'Laporan berhasil disahkan! QR Code terbit.');
    }

    /**
     * [UMUM] Lihat Daftar Laporan.
     * GET /api/signatures
     */
    public function index(Request $request): JsonResponse
    {
        $reports = $this->signatureRepo->getAllReports($request->only(['classroom_id', 'year', 'month']));
        return $this->successResponse($reports);
    }
}