<p>The following tenants have invoices that need to be created:</p>

<ul>
    @foreach ($tenants as $tenant)
        <li>{{ $tenant->name }} (unit {{ $tenant->unit }})</li>
    @endforeach
</ul>
