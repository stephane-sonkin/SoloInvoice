<x-layout title="My business">
    <x-form title="My business" description="This information will appear on your invoices.">
        <form action="{{ route('business.update') }}" method="POST" class="space-y-4" data-test="business-form">
            @csrf
            @method('PATCH')

            {{-- The rate is stored in cents (8550) but typed in dollars (85.50). Empty stays empty. --}}
            @php
                $hourlyRate = $user->default_hourly_rate === null ? '' : number_format($user->default_hourly_rate / 100, 2, '.', '');
            @endphp

            <x-form.field name="business_name" label="Business name" :value="$user->business_name" required />

            <x-form.field name="address" label="Address" type="textarea" :value="$user->address" />

            <x-form.field name="phone" label="Phone" type="tel" :value="$user->phone" />

            <div>
                <x-form.field name="tax_number" label="GST/HST number" :value="$user->tax_number" />
                <p class="mt-2 text-sm text-muted-foreground">Leave blank if you are not registered. No tax will be added to your invoices.</p>
            </div>

            <x-form.field name="default_hourly_rate" label="Hourly rate ($)" type="number" step="0.01" min="0" :value="$hourlyRate" />

            <div>
                <x-form.field name="default_payment_days" label="Payment terms (days)" type="number" min="0" :value="$user->default_payment_days" required />
                <p class="mt-2 text-sm text-muted-foreground">Number of days your clients have to pay.</p>
            </div>

            <button type="submit" class="btn btn-block mt-2" data-test="business-submit">Save changes</button>
        </form>
    </x-form>
</x-layout>
