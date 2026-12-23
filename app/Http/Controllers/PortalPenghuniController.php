<?php

namespace App\Http\Controllers;

use App\Http\Requests\PortalPenghuni\StoreKomplainPenghuniRequest;
use App\Services\PortalPenghuniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalPenghuniController extends Controller
{
    public function __construct(
        private PortalPenghuniService $portalPenghuniService
    ) {
    }

    public function dashboard(Request $request): View
    {
        $data = $this->portalPenghuniService->getDashboardData($request->user());

        return view('penghuni.dashboard', $data);
    }

    public function storeKomplain(StoreKomplainPenghuniRequest $request): RedirectResponse
    {
        $penghuni = $request->user()->penghuni;

        if (!$penghuni) {
            return redirect()
                ->route('penghuni.dashboard')
                ->with('error', 'Data profil penghuni belum terhubung dengan akun Anda.')
                ->with('active_tab', 'komplain');
        }

        $hasil = $this->portalPenghuniService->buatKomplainDariPenghuni(
            $penghuni,
            $request->validated()
        );

        if (!$hasil['ok']) {
            return redirect()
                ->route('penghuni.dashboard')
                ->with('error', $hasil['message'])
                ->with('active_tab', 'komplain');
        }

        return redirect()
            ->route('penghuni.dashboard')
            ->with('success', $hasil['message'])
            ->with('active_tab', 'komplain');
    }
}
