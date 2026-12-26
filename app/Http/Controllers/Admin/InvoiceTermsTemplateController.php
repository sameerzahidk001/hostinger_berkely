<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoiceTermsTemplate;
use Illuminate\Http\Request;

class InvoiceTermsTemplateController extends Controller
{
    public function __construct()
    {
        // Admin + Accountant only (same Payments menu access).
        $this->middleware(function ($request, $next) {
            abort_unless(admin_menu_allowed('payments'), 403);

            return $next($request);
        });
    }

    public function index()
    {
        InvoiceTermsTemplate::ensureTable();
        $templates = InvoiceTermsTemplate::query()
            ->with(['createdBy', 'updatedBy'])
            ->orderBy('id')
            ->get();

        return view('admin.invoice-terms-templates.index', compact('templates'));
    }

    public function create()
    {
        InvoiceTermsTemplate::ensureTable();

        return view('admin.invoice-terms-templates.create');
    }

    public function store(Request $request)
    {
        InvoiceTermsTemplate::ensureTable();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'section' => 'nullable|in:school,journal,events,consulting',
            'body' => 'nullable|string|max:100000',
            'is_active' => 'nullable|in:0,1',
        ]);

        $section = strtolower(trim((string) ($data['section'] ?? 'school'))) ?: 'school';
        $create = [
            'name' => $data['name'],
            'body' => $data['body'] ?? '',
            'is_active' => (string) ($data['is_active'] ?? '1') === '1',
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('invoice_terms_templates', 'section')) {
            $create['section'] = $section === 'school' ? null : $section;
        }
        $template = InvoiceTermsTemplate::create($create);

        // First template (PAYTC1): link to packages + refresh existing invoices once (no Apply button).
        InvoiceTermsTemplate::ensureDefaultLinkedOnce();

        return redirect()
            ->route('admin.invoice-terms-templates.index')
            ->with('success', $template->displayCode() . ' created. Select it on fee packages from the dropdown.');
    }

    public function edit($id)
    {
        InvoiceTermsTemplate::ensureTable();
        $template = InvoiceTermsTemplate::findOrFail($id);

        return view('admin.invoice-terms-templates.edit', compact('template'));
    }

    public function update(Request $request, $id)
    {
        InvoiceTermsTemplate::ensureTable();
        $template = InvoiceTermsTemplate::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'section' => 'nullable|in:school,journal,events,consulting',
            'body' => 'nullable|string|max:100000',
            'is_active' => 'nullable|in:0,1',
        ]);

        $section = strtolower(trim((string) ($data['section'] ?? 'school'))) ?: 'school';
        $payload = [
            'name' => $data['name'],
            'body' => $data['body'] ?? '',
            'is_active' => (string) ($data['is_active'] ?? '1') === '1',
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('invoice_terms_templates', 'section')) {
            $payload['section'] = $section === 'school' ? null : $section;
        }
        $template->update($payload);

        return redirect()
            ->route('admin.invoice-terms-templates.index')
            ->with('success', 'Invoice T&C template updated.');
    }

    public function destroy($id)
    {
        InvoiceTermsTemplate::ensureTable();
        $template = InvoiceTermsTemplate::findOrFail($id);
        $template->delete();

        return redirect()
            ->route('admin.invoice-terms-templates.index')
            ->with('success', 'Invoice T&C template deleted.');
    }
}
