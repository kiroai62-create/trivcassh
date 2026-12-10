<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegalPageController extends Controller
{
    public function index(): View
    {
        return view('admin.legal-pages.index', ['pages' => LegalPage::orderBy('title')->get()]);
    }

    public function edit(LegalPage $legalPage): View
    {
        return view('admin.legal-pages.form', ['page' => $legalPage]);
    }

    public function update(Request $request, LegalPage $legalPage): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:200000'],
            'version' => ['required', 'string', 'max:20'],
            'effective_at' => ['nullable', 'date'],
        ]);
        $data['is_published'] = $request->boolean('is_published');
        $data['updated_by'] = $request->user()->id;
        $legalPage->update($data);

        return back()->with('status', 'Legal page saved (version '.$legalPage->version.').');
    }
}
