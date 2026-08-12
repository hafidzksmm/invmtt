<?php

namespace App\Http\Controllers;

use App\Models\DeleteRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DeleteRequestController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()->isDeleteApprover(), Response::HTTP_FORBIDDEN);

        $requests = DeleteRequest::with(['model', 'requestedBy'])
            ->pending()
            ->latest()
            ->get();

        return view('delete-requests.index', compact('requests'));
    }

    public function approve(DeleteRequest $deleteRequest)
    {
        abort_unless(Auth::user()->isDeleteApprover(), Response::HTTP_FORBIDDEN);

        $deleteRequest->model?->delete();

        $deleteRequest->update([
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'decided_at'  => now(),
        ]);

        return back()->with('success', 'Data berhasil dihapus.');
    }

    public function reject(Request $request, DeleteRequest $deleteRequest)
    {
        abort_unless(Auth::user()->isDeleteApprover(), Response::HTTP_FORBIDDEN);

        $deleteRequest->update([
            'status'      => 'rejected',
            'approved_by' => Auth::id(),
            'decided_at'  => now(),
            'note'        => $request->input('note'),
        ]);

        return back()->with('success', 'Permintaan hapus ditolak.');
    }
}