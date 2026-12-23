<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Post an errand') }}</h2>
    </x-slot>

    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                @if ($familyMembers->isEmpty())
                    <div class="card shadow-sm">
                        <div class="card-body p-4 text-center">
                            <p class="mb-3">{{ __('Add a family member first, so you can choose who the errand is for.') }}</p>
                            <a href="{{ route('family.create') }}" class="btn btn-primary">
                                {{ __('Add family member') }}
                            </a>
                        </div>
                    </div>
                @else
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <form method="POST" action="{{ route('errands.store') }}">
                                @csrf

                                <!-- Category -->
                                <div class="mb-3">
                                    <x-input-label for="errand_category_id" :value="__('Category')" />
                                    <select id="errand_category_id" name="errand_category_id" class="form-select" required autofocus>
                                        <option value="">{{ __('Choose a category') }}</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" data-fee="{{ $category->base_service_fee }}" @selected(old('errand_category_id') == $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('errand_category_id')" />
                                </div>

                                <!-- Family member -->
                                <div class="mb-3">
                                    <x-input-label for="family_member_id" :value="__('Who is it for?')" />
                                    <select id="family_member_id" name="family_member_id" class="form-select" required>
                                        <option value="">{{ __('Choose a family member') }}</option>
                                        @foreach ($familyMembers as $familyMember)
                                            <option value="{{ $familyMember->id }}" @selected(old('family_member_id') == $familyMember->id)>
                                                {{ $familyMember->name }} ({{ $familyMember->relation }}, {{ $familyMember->district }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('family_member_id')" />
                                </div>

                                <!-- Cost of the items the runner buys (F3) -->
                                <div class="mb-3">
                                    <x-input-label for="item_cost" :value="__('Cost of items to buy, in BDT (optional)')" />
                                    <x-text-input id="item_cost" name="item_cost" type="number" min="0" step="0.01"
                                                  placeholder="0" :value="old('item_cost')" />
                                    <x-input-error :messages="$errors->get('item_cost')" />
                                </div>

                                <!-- Emergency errand (F17) -->
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="is_urgent" name="is_urgent" value="1" @checked(old('is_urgent'))>
                                    <label class="form-check-label" for="is_urgent">
                                        {{ __('Emergency errand') }}
                                        <span class="text-body-secondary small">
                                            ({{ __('adds a fixed priority fee of BDT :fee and shows your errand first to runners', ['fee' => number_format(\App\Models\Errand::PRIORITY_FEE)]) }})
                                        </span>
                                    </label>
                                    <x-input-error :messages="$errors->get('is_urgent')" />
                                </div>

                                <!-- Full cost before posting (F3) -->
                                <div id="cost-estimate" class="alert alert-info py-2 small" role="status">
                                    {{ __('Choose a category to see the full cost.') }}
                                </div>

                                <!-- Date and time -->
                                <div class="mb-3">
                                    <x-input-label for="scheduled_at" :value="__('Date and time')" />
                                    <x-text-input id="scheduled_at" name="scheduled_at" type="datetime-local"
                                                  :min="now()->format('Y-m-d\TH:i')"
                                                  :value="old('scheduled_at')" required />
                                    <x-input-error :messages="$errors->get('scheduled_at')" />
                                </div>

                                <!-- Description -->
                                <div class="mb-4">
                                    <x-input-label for="description" :value="__('What should the runner do?')" />
                                    <textarea id="description" name="description" rows="4" class="form-control" maxlength="1000" required
                                              placeholder="Pick up the monthly insulin from the pharmacy and deliver it home.">{{ old('description') }}</textarea>
                                    <x-input-error :messages="$errors->get('description')" />
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('client.errands.index') }}" class="btn btn-outline-secondary">
                                        {{ __('Cancel') }}
                                    </a>

                                    <x-primary-button>
                                        {{ __('Post errand') }}
                                    </x-primary-button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        (function () {
            const category = document.getElementById('errand_category_id');
            const itemCost = document.getElementById('item_cost');
            const box = document.getElementById('cost-estimate');
            const urgent = document.getElementById('is_urgent');
            const priorityFee = {{ \App\Models\Errand::PRIORITY_FEE }};

            if (!category || !itemCost || !box) {
                return;
            }

            const rate = @json($rate ? (float) $rate->rate_to_bdt : null);
            const code = @json($rate?->code);
            const money = (n) => n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

            function update() {
                const option = category.options[category.selectedIndex];

                if (!option || !option.dataset.fee) {
                    box.textContent = @json(__('Choose a category to see the full cost.'));
                    return;
                }

                const fee = parseFloat(option.dataset.fee) || 0;
                const items = parseFloat(itemCost.value) || 0;
                const priority = urgent && urgent.checked ? priorityFee : 0;
                const total = fee + items + priority;
                let text = 'Service fee BDT ' + money(fee) + ' + items BDT ' + money(items)
                    + (priority ? ' + priority fee BDT ' + money(priority) : '')
                    + ' = total BDT ' + money(total);

                if (rate) {
                    text += ' (about ' + code + ' ' + money(total / rate) + ')';
                }

                box.textContent = text;
            }

            category.addEventListener('change', update);
            itemCost.addEventListener('input', update);
            if (urgent) {
                urgent.addEventListener('change', update);
            }
            update();
        })();
    </script>
</x-app-layout>
