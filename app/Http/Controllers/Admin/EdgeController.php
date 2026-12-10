<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EdgeStatusRequest;
use App\Models\Edge;
use App\Services\Admin\EdgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EdgeController extends Controller
{
    public function index(EdgeService $service): View
    {
        return view('admin.edges.index', $service->datosAdministracion());
    }

    public function update(
        EdgeStatusRequest $request,
        Edge $edge,
        EdgeService $service
    ): RedirectResponse {
        $isActive = $request->boolean('is_active');
        $service->setActive($edge, $isActive);

        return redirect()->route('admin.edges.index')
            ->with('status', $isActive ? 'Tramo activado.' : 'Tramo desactivado.');
    }
}
