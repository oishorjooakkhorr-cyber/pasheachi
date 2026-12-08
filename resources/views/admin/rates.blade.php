<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Currency rates') }}</h2>
    </x-slot>

    <div class="container">
        <x-auth-session-status class="mb-3" :status="session('status')" />

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h6 mb-3">{{ __('Add a currency') }}</h3>

                <form method="POST" action="{{ route('admin.rates.store') }}" class="row g-3 align-items-start">
                    @csrf

                    <div class="col-sm-4">
                        <x-input-label for="code" :value="__('Currency code')" />
                        <x-text-input id="code" name="code" type="text" maxlength="3" placeholder="USD"
                                      :value="old('code')" required />
                    </div>

                    <div class="col-sm-5">
                        <x-input-label for="rate_to_bdt" :value="__('BDT for 1 unit')" />
                        <x-text-input id="rate_to_bdt" name="rate_to_bdt" type="number" step="0.0001" min="0.0001"
                                      placeholder="122.0000" :value="old('rate_to_bdt')" required />
                    </div>

                    <div class="col-sm-3 d-flex align-items-end">
                        <x-primary-button class="w-100 mt-sm-4">
                            {{ __('Add rate') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            @if ($rates->isEmpty())
                <div class="card-body p-4 text-center">
                    {{ __('No rates yet. Add one above.') }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Currency') }}</th>
                                <th>{{ __('BDT for 1 unit') }}</th>
                                <th>{{ __('Last updated') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rates as $rate)
                                <tr>
                                    <td class="fw-semibold">{{ $rate->code }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.rates.update', $rate) }}"
                                              class="d-flex gap-2" id="rate-{{ $rate->code }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="rate_to_bdt" step="0.0001" min="0.0001"
                                                   value="{{ $rate->rate_to_bdt }}" class="form-control form-control-sm"
                                                   style="max-width: 10rem" required>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                                {{ __('Save') }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="small text-body-secondary">{{ $rate->updated_at?->diffForHumans() }}</td>
                                    <td class="text-end text-nowrap">
                                        <form method="POST" action="{{ route('admin.rates.destroy', $rate) }}" class="d-inline"
                                              onsubmit="return confirm('{{ __('Remove this rate?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                {{ __('Remove') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
