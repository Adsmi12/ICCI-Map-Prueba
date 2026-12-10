<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NoticeRequest;
use App\Models\Notice;
use App\Services\Admin\NoticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(NoticeService $service): View
    {
        return view('admin.notices.index', [
            'notices' => $service->allForAdmin(),
        ]);
    }

    public function create(NoticeService $service): View
    {
        return view('admin.notices.form', $service->formData(new Notice));
    }

    public function store(NoticeRequest $request, NoticeService $service): RedirectResponse
    {
        $service->store($request->validated());

        return redirect()->route('admin.notices.index')
            ->with('status', 'Aviso creado.');
    }

    public function edit(Notice $notice, NoticeService $service): View
    {
        return view('admin.notices.form', $service->formData($notice));
    }

    public function update(
        NoticeRequest $request,
        Notice $notice,
        NoticeService $service
    ): RedirectResponse {
        $service->update($notice, $request->validated());

        return redirect()->route('admin.notices.index')
            ->with('status', 'Aviso actualizado.');
    }

    public function retire(Notice $notice, NoticeService $service): RedirectResponse
    {
        $service->retire($notice);

        return redirect()->route('admin.notices.index')
            ->with('status', 'Aviso retirado.');
    }

    public function destroy(Notice $notice, NoticeService $service): RedirectResponse
    {
        $service->delete($notice);

        return redirect()->route('admin.notices.index')
            ->with('status', 'Aviso eliminado.');
    }
}
