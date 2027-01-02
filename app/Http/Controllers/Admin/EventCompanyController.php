<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventCompany;
use App\Models\EventPartner;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventCompanyController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventCompany::ensureTable();
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $companies = EventCompany::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('company_name', 'like', '%' . $search . '%')
                        ->orWhere('website_url', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('company_name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.events.companies', compact('companies', 'search'));
    }

    public function create()
    {
        return view('admin.events.company-form', ['company' => new EventCompany()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['logo'] = $this->storeLogo($request, null);
        if (trim((string) ($data['logo'] ?? '')) === '') {
            return back()->withErrors(['logo_file' => 'Logo upload is required.'])->withInput();
        }
        EventCompany::query()->create($data);

        return redirect()->route('admin.events.companies.index')->with('success', 'Company added to the list.');
    }

    public function edit(string $id)
    {
        $company = EventCompany::query()->findOrFail($id);

        return view('admin.events.company-form', compact('company'));
    }

    public function update(Request $request, string $id)
    {
        $company = EventCompany::query()->findOrFail($id);
        $logoRequired = trim((string) ($company->logo ?? '')) === '';
        $data = $this->validated($request, $logoRequired);
        $data['logo'] = $this->storeLogo($request, $company->logo);
        if (trim((string) ($data['logo'] ?? '')) === '') {
            return back()->withErrors(['logo_file' => 'Logo upload is required.'])->withInput();
        }
        $company->fill($data)->save();

        return redirect()->route('admin.events.companies.index')->with('success', 'Company updated.');
    }

    public function destroy(string $id)
    {
        $company = EventCompany::query()->findOrFail($id);
        if (EventPartner::ensureTable() && EventPartner::query()->where('company_id', $company->id)->exists()) {
            return back()->withErrors(['company' => 'Remove this company from events before deleting it.']);
        }
        $company->delete();

        return redirect()->route('admin.events.companies.index')->with('success', 'Company removed.');
    }

    private function validated(Request $request, bool $logoRequired = false): array
    {
        $logoRule = $logoRequired ? 'required' : 'nullable';
        $data = $request->validate([
            'company_name' => 'required|string|max:180',
            'website_url' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'country' => 'nullable|string|max:120',
            'logo_file' => function_exists('lms_image_upload_rule') ? lms_image_upload_rule($logoRule, false) : $logoRule . '|image|max:5120',
            'logo' => 'nullable|string|max:255',
        ]);
        unset($data['logo_file']);
        $data['company_name'] = trim((string) $data['company_name']);
        $data['website_url'] = trim((string) ($data['website_url'] ?? '')) ?: null;
        $data['bio'] = trim((string) ($data['bio'] ?? '')) ?: null;
        EventCompany::ensureExtraColumns();
        if (! \Illuminate\Support\Facades\Schema::hasColumn('event_companies', 'country')) {
            unset($data['country']);
        } else {
            $data['country'] = trim((string) ($data['country'] ?? '')) ?: null;
        }

        return $data;
    }

    private function storeLogo(Request $request, ?string $current): ?string
    {
        if ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $name = 'event-company-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $dir = public_path('images/events/partners');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $dir, $name);
            } else {
                $file->move($dir, $name);
            }

            return 'images/events/partners/' . $name;
        }

        $path = trim((string) $request->input('logo', ''));

        return $path !== '' ? $path : ($current ?: null);
    }
}
