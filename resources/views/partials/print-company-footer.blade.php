{{-- Bill footer note from Company Settings (bottom of prints). --}}
@php
    $company = $company ?? \App\Models\CompanySetting::current();
@endphp
@if($company->bill_footer)
    <p class="text-center" style="margin-top:18px;font-size:13px;color:#555">{{ $company->bill_footer }}</p>
@endif
