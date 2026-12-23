<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Errand cost') }}</h2>
    </x-slot>

    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-body p-4">
                        <form method="GET" action="{{ route('errands.cost') }}">
                            <div class="mb-3">
                                <x-input-label for="errand_category_id" :value="__('Category')" />
                                <select id="errand_category_id" name="errand_category_id" class="form-select" required autofocus>
                                    <option value="">{{ __('Choose a category') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(request('errand_category_id') == $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('errand_category_id')" />
                            </div>

                            <div class="mb-4">
                                <x-input-label for="item_cost" :value="__('Cost of items to buy (BDT, optional)')" />
                                <x-text-input id="item_cost" name="item_cost" type="number" min="0" step="0.01"
                                              placeholder="0" :value="request('item_cost')" />
                                <x-input-error :messages="$errors->get('item_cost')" />
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="urgent" name="urgent" value="1" @checked(request()->boolean('urgent'))>
                                <label class="form-check-label" for="urgent">
                                    {{ __('Emergency errand (adds BDT :fee priority fee)', ['fee' => number_format(\App\Models\Errand::PRIORITY_FEE)]) }}
                                </label>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('errands.create') }}" class="btn btn-outline-secondary">
                                    {{ __('Post an errand') }}
                                </a>

                                <x-primary-button>
                                    {{ __('Calculate cost') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($estimate)
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <h3 class="h6 mb-3">{{ $estimate['category'] }}</h3>

                            <dl class="row mb-0">
                                <dt class="col-7 fw-normal">{{ __('Service fee') }}</dt>
                                <dd class="col-5 text-end">BDT {{ number_format($estimate['service_fee'], 2) }}</dd>

                                <dt class="col-7 fw-normal">{{ __('Item cost') }}</dt>
                                <dd class="col-5 text-end">BDT {{ number_format($estimate['item_cost'], 2) }}</dd>

                                <dt class="col-7 fw-normal">{{ __('Priority fee') }}</dt>
                                <dd class="col-5 text-end">BDT {{ number_format($estimate['priority_fee'], 2) }}</dd>

                                <dt class="col-7 border-top pt-2">{{ __('Total (BDT)') }}</dt>
                                <dd class="col-5 text-end fw-semibold border-top pt-2">BDT {{ number_format($estimate['total_bdt'], 2) }}</dd>

                                @if ($estimate['total_foreign'] !== null)
                                    <dt class="col-7 fw-normal">{{ __('Total') }} ({{ $estimate['currency'] }})</dt>
                                    <dd class="col-5 text-end mb-0">{{ $estimate['currency'] }} {{ number_format($estimate['total_foreign'], 2) }}</dd>
                                @endif
                            </dl>

                            @if ($estimate['total_foreign'] === null)
                                <p class="small text-body-secondary mt-3 mb-0">
                                    @if ($estimate['currency'])
                                        {{ __('No exchange rate for :currency yet, so only BDT is shown.', ['currency' => $estimate['currency']]) }}
                                    @else
                                        {{ __('Set your preferred currency in your profile to see the total in it.') }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
