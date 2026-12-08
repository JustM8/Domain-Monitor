<?php

namespace App\Modules\Shared\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Shared\Models\ActivityLog;
use App\Modules\Shared\Models\Company;
use App\Modules\Shared\Models\Role;
use App\Modules\TelegramSupport\Models\SupportTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->string('search'));
        $canAssign = $request->user()->canPortal('companies.assign');
        $companies = Company::query()
            ->when($canAssign, fn ($query) => $query->with('supportUsers'))
            ->withCount(['sites', 'ftpAccounts', 'hostingAccounts'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('manager_name', 'like', "%{$search}%")
                        ->orWhere('contact', 'like', "%{$search}%");
                });
            })->latest()->paginate(20)->withQueryString();

        return view('portal.companies.index', [
            'companies' => $companies,
            'trashedCompanies' => Company::onlyTrashed()->latest('deleted_at')->limit(20)->get(),
            'search' => $search,
            'assignmentTopics' => $canAssign ? SupportTopic::orderBy('sort_order')->orderBy('id')->get()->keyBy('id') : collect(),
            'supportManagerCounts' => $canAssign ? User::query()
                ->whereHas('role', fn ($query) => $query->whereIn('name', ['manager', 'pm']))
                ->select(['users.id', 'users.name', 'users.full_name'])
                ->selectSub(DB::table('company_support_assignments as assignments')
                    ->join('companies', 'companies.id', '=', 'assignments.company_id')
                    ->whereNull('companies.deleted_at')
                    ->whereColumn('assignments.user_id', 'users.id')
                    ->selectRaw('count(distinct assignments.company_id)'), 'companies_count')
                ->orderBy('name')->get() : collect(),
        ]);
    }

    public function add()
    {
        return view('portal.companies.add', $this->assignmentFormData());
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        DB::transaction(function () use ($data) {
            $company = Company::create(collect($data)->except('support_assignments')->all());
            $this->saveAssignments($company, $data['support_assignments'] ?? []);
            $this->log($company, 'company.created', $company->toArray());
        });

        return back()->with('success', __('portal.saved'));
    }

    public function edit(Company $company)
    {
        return view('portal.companies.edit', $this->assignmentFormData() + [
            'company' => $company->load([
                ...(auth()->user()->canPortal('companies.assign') ? ['supportUsers.role'] : []),
                'sites.status', 'sites.ftpAccounts', 'ftpAccounts.site',
                'hostingAccounts.hosting', 'hostingAccounts.sites',
            ]),
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $data = $this->validateData($request);
        DB::transaction(function () use ($company, $data) {
            $company = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            $before = $company->toArray();
            $company->update(collect($data)->except('support_assignments')->all());
            $this->saveAssignments($company, $data['support_assignments'] ?? []);
            $this->log($company, 'company.updated', ['before' => $before, 'after' => $company->fresh()->toArray()]);
        });

        return back()->with('success', __('portal.saved'));
    }

    protected function eligibleSupportUsers()
    {
        return User::query()->where('is_active', true)->where('approval_status', 'active')
            ->whereHas('role', fn ($query) => $query->whereIn('name', ['manager', 'pm']));
    }

    protected function assignmentFormData(): array
    {
        $allowed = auth()->user()->canPortal('companies.assign');

        return [
            'supportUsers' => $allowed ? $this->eligibleSupportUsers()->with('role')->orderBy('name')->get() : collect(),
            'supportTopics' => $allowed ? SupportTopic::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get() : collect(),
            'assignmentTopics' => $allowed ? SupportTopic::orderBy('sort_order')->orderBy('id')->get()->keyBy('id') : collect(),
        ];
    }

    protected function validateData(Request $request): array
    {
        if ($request->exists('support_assignments')) {
            abort_unless($request->user()->canPortal('companies.assign'), 403);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
            'support_assignments' => ['sometimes', 'array', 'max:500'],
            'support_assignments.*' => ['array:topic_id,user_ids'],
            'support_assignments.*.topic_id' => ['required', 'integer', 'distinct',
                Rule::exists('support_topics', 'id')->where('is_active', true)],
            'support_assignments.*.user_ids' => ['nullable', 'array', 'max:500'],
            'support_assignments.*.user_ids.*' => ['required', 'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)->where('approval_status', 'active')
                    ->whereIn('role_id', Role::query()->select('id')->whereIn('name', ['manager', 'pm'])))],
        ]);
    }

    protected function saveAssignments(Company $company, array $rows): void
    {
        if ($rows === []) {
            return;
        }
        // Only submitted, editable pairs can change; hidden assignments are preserved.
        $eligibleIds = $this->eligibleSupportUsers()->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($rows as $index => $row) {
            $topic = SupportTopic::whereKey($row['topic_id'])->lockForUpdate()->first();
            $selected = array_values(array_unique(array_map('intval', $row['user_ids'] ?? [])));
            if (! $topic?->is_active || array_diff($selected, $eligibleIds)) {
                throw ValidationException::withMessages([
                    "support_assignments.$index" => 'Напрям або співробітник стали недоступними. Оновіть сторінку.',
                ]);
            }
            $query = DB::table('company_support_assignments')
                ->where('company_id', $company->id)->where('support_topic_id', $topic->id);
            (clone $query)->whereIn('user_id', $eligibleIds)->whereNotIn('user_id', $selected)->delete();
            $existing = (clone $query)->pluck('user_id')->all();
            $insert = [];
            foreach (array_diff($selected, $existing) as $userId) {
                $insert[] = ['company_id' => $company->id, 'support_topic_id' => $topic->id,
                    'user_id' => $userId, 'created_at' => now(), 'updated_at' => now()];
            }
            if ($insert) {
                DB::table('company_support_assignments')->insert($insert);
            }
        }
    }

    public function destroy(Company $company)
    {
        $company->delete();
        $this->log($company, 'company.deleted', $company->toArray());

        return back()->with('success', __('portal.deleted'));
    }

    public function restore(int $company)
    {
        $record = Company::withTrashed()->findOrFail($company);
        $record->restore();
        $this->log($record, 'company.restored', []);

        return back()->with('success', __('portal.restored'));
    }

    public function forceDelete(int $company)
    {
        $record = Company::withTrashed()->findOrFail($company);
        $record->forceDelete();
        $this->log($record, 'company.force_deleted', []);

        return back()->with('success', __('portal.deleted_permanently'));
    }

    protected function log(Company $company, string $action, array $properties): void
    {
        $activity = ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'properties' => $properties,
        ]);

        $activity->subject()->associate($company);
        $activity->save();
    }
}
