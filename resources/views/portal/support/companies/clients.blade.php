<div class="vstack gap-2 small support-linked-clients">
    @forelse($companyClients->get($company->id, collect()) as $client)
        <div>
            @if(filled($client->company_name))
                <span class="fw-semibold">{{ $client->company_name }}</span>
                @if($client->displayName() !== __('portal.empty'))<span class="portal-soft"> · {{ $client->displayName() }}</span>@endif
            @else
                {{ $client->displayName() }}
            @endif
        </div>
    @empty
        <span class="portal-soft">Немає пов’язаних клієнтів Support.</span>
    @endforelse
</div>