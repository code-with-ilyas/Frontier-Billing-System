{{-- Company contact line for print headers (from Company Settings). --}}
@php
    $company = $company ?? \App\Models\CompanySetting::current();
@endphp
@if($company->address || $company->phone || $company->email)
    <div class="company-contact" style="font-size:12.5px;color:#555">
        {{ collect([$company->address, $company->phone ? 'Phone: '.$company->phone : null, $company->email])->filter()->implode('  |  ') }}
    </div>
@endif
