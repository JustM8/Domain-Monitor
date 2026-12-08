<?php

namespace App\Modules\TelegramSupport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\TelegramSupport\Models\SupportTopic;
use App\Modules\Shared\Models\Company;
use App\Modules\TelegramSupport\Models\SupportClient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportClientController extends Controller
{
    public function companies(Request $request)
    {
        $context = $this->companyViewContext($request);
        $search = trim((string) $request->input('search', ''));
        $companies = $this->visibleCompanies($context)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('portal.support.companies.index', $context + $this->companyDisplayData($companies->getCollection()) + [
            'companies' => $companies,
            'search' => $search,
            'employees' => $context['canBrowseAll'] ? User::query()->with('role')
                ->whereHas('role', fn ($query) => $query->whereIn('name', ['manager', 'pm']))
                ->orderBy('name')->get(['id', 'name', 'full_name', 'role_id', 'is_active', 'approval_status']) : collect(),
        ]);
    }

    public function showCompany(Request $request, int $company)
    {
        $context = $this->companyViewContext($request);
        // Scope ownership before retrieving details, including direct URL requests.
        $record = $this->visibleCompanies($context)->whereKey($company)->firstOrFail();

        return view('portal.support.companies.show', $context + $this->companyDisplayData(collect([$record])) + [
            'company' => $record,
        ]);
    }

    protected function companyViewContext(Request $request): array
    {
        $actor = $request->user();
        abort_unless($actor->portalIsActive() && in_array($actor->role?->name, ['admin', 'pm', 'manager'], true), 403);
        $canBrowseAll = $actor->isAdmin() || $actor->isPm();
        $data = $request->validate([
            'scope' => ['nullable', Rule::in(['mine', 'all'])],
            'user_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $scope = $data['scope'] ?? ($actor->isAdmin() ? 'all' : 'mine');
        $requestedId = $data['user_id'] ?? null;
        if (! $canBrowseAll) {
            abort_if($scope === 'all' || ($requestedId !== null && (int) $requestedId !== (int) $actor->id), 403);
            $selectedEmployee = $actor;
        } elseif ($requestedId !== null) {
            $selectedEmployee = User::with('role')
                ->whereHas('role', fn ($query) => $query->whereIn('name', ['manager', 'pm']))
                ->findOrFail($requestedId);
        } else {
            $selectedEmployee = $scope === 'mine' ? $actor : null;
        }

        return [
            'canBrowseAll' => $canBrowseAll,
            'selectedEmployee' => $selectedEmployee,
            'scope' => $scope,
            'companyFilters' => array_filter([
                'scope' => $scope, 'user_id' => $selectedEmployee?->id,
            ], fn ($value) => $value !== null),
        ];
    }

    protected function visibleCompanies(array $context)
    {
        $employeeId = $context['selectedEmployee']?->id;

        return Company::query()->select(['companies.id', 'companies.name'])
            ->when($employeeId !== null, fn ($query) => $query
                ->whereHas('supportUsers', fn ($users) => $users->where('users.id', $employeeId)))
            ->with(['supportUsers' => fn ($users) => $users
                ->when($employeeId !== null, fn ($query) => $query->where('users.id', $employeeId))
                ->select(['users.id', 'users.name', 'users.full_name'])]);
    }

    protected function companyDisplayData($companies): array
    {
        $topicIds = $companies->flatMap(fn ($company) => $company->supportUsers->pluck('pivot.support_topic_id'))->unique();

        return [
            'assignmentTopics' => SupportTopic::whereIn('id', $topicIds)
                ->orderBy('sort_order')->orderBy('id')->get(['id', 'code', 'label', 'is_active'])->keyBy('id'),
            // Only explicit company_id links; never infer matches from company_name.
            'companyClients' => SupportClient::whereIn('company_id', $companies->pluck('id'))
                ->orderBy('id')->get(['id', 'company_id', 'company_name', 'full_name',
                    'telegram_username', 'telegram_first_name', 'telegram_last_name'])->groupBy('company_id'),
        ];
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->string('search'));

        $clients = SupportClient::query()
            ->with('company')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('telegram_username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhereHas('company', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('last_active_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('portal.support.clients.index', [
            'clients' => $clients,
            'search' => $search,
        ]);
    }

    public function add()
    {
        return view('portal.support.clients.add', [
            'client' => new SupportClient(),
            'companies' => Company::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['state'] = 'ready';

        SupportClient::create($data);

        return redirect()->route('portal.support.clients.index')->with('success', __('portal.saved'));
    }

    public function edit(SupportClient $client)
    {
        return view('portal.support.clients.edit', [
            'client' => $client->load('company'),
            'companies' => Company::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, SupportClient $client)
    {
        $data = $this->validateData($request, $client);
        $data['state'] = $client->state;

        $client->update($data);

        return redirect()->route('portal.support.clients.edit', $client)->with('success', __('portal.saved'));
    }

    protected function validateData(Request $request, ?SupportClient $client = null): array
    {
        $clientId = $client?->id;

        return $request->validate([
            'company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')],
            'company_name' => ['nullable', 'string', 'max:255'],
            'telegram_user_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('support_clients', 'telegram_user_id')->ignore($clientId),
            ],
            'telegram_chat_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('support_clients', 'telegram_chat_id')->ignore($clientId),
            ],
            'telegram_username' => ['nullable', 'string', 'max:255'],
            'telegram_first_name' => ['nullable', 'string', 'max:255'],
            'telegram_last_name' => ['nullable', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);
    }
}
