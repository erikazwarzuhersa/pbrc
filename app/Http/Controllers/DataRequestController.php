<?php

namespace App\Http\Controllers;

use App\Models\DataRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataRequestController extends Controller
{
    public function index(Request $request): View
    {
        $dataRequests = DataRequest::whereBelongsTo($request->user())->latest()->paginate(10);

        return view('account.data-requests', compact('dataRequests'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'request_type' => ['required', 'in:access,correction,deletion'],
            'details' => ['required', 'string', 'max:2000'],
        ]);

        $dataRequest = DataRequest::create([
            ...$data,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('account.data-requests')->with('status', 'Permintaan data pribadi berhasil dikirim dengan nomor '.$dataRequest->id.'.');
    }
}
