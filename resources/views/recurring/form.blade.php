<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">
            {{ $recurringErrand->exists ? __('Edit monthly errand') : __('Add monthly errand') }}
        </h2>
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
                            <form method="POST"
                                  action="{{ $recurringErrand->exists ? route('recurring.update', $recurringErrand) : route('recurring.store') }}">
                                @csrf
                                @if ($recurringErrand->exists)
                                    @method('PUT')
                                @endif

                                <!-- Family member -->
                                <div class="mb-3">
                                    <x-input-label for="family_member_id" :value="__('Who is it for?')" />
                                    <select id="family_member_id" name="family_member_id" class="form-select" required autofocus>
                                        <option value="">{{ __('Choose a family member') }}</option>
                                        @foreach ($familyMembers as $familyMember)
                                            <option value="{{ $familyMember->id }}"
                                                    @selected(old('family_member_id', $recurringErrand->family_member_id) == $familyMember->id)>
                                                {{ $familyMember->name }} ({{ $familyMember->relation }}, {{ $familyMember->district }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('family_member_id')" />
                                </div>

                                <!-- Category -->
                                <div class="mb-3">
                                    <x-input-label for="errand_category_id" :value="__('Category')" />
                                    <select id="errand_category_id" name="errand_category_id" class="form-select" required>
                                        <option value="">{{ __('Choose a category') }}</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}"
                                                    @selected(old('errand_category_id', $recurringErrand->errand_category_id) == $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('errand_category_id')" />
                                </div>

                                <!-- Description -->
                                <div class="mb-3">
                                    <x-input-label for="description" :value="__('What should the runner do each month?')" />
                                    <textarea id="description" name="description" rows="3" class="form-control" maxlength="1000" required
                                              placeholder="Pick up the monthly insulin from Lazz Pharma and deliver it home.">{{ old('description', $recurringErrand->description) }}</textarea>
                                    <x-input-error :messages="$errors->get('description')" />
                                </div>

                                <div class="row">
                                    <!-- Day of the month -->
                                    <div class="col-sm-6 mb-3">
                                        <x-input-label for="day_of_month" :value="__('Day of the month')" />
                                        <select id="day_of_month" name="day_of_month" class="form-select" required>
                                            <option value="">{{ __('Choose a day') }}</option>
                                            @foreach (range(1, 28) as $day)
                                                <option value="{{ $day }}" @selected(old('day_of_month', $recurringErrand->day_of_month) == $day)>
                                                    {{ $day }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="form-text">{{ __('1 to 28, so the day exists in every month.') }}</div>
                                        <x-input-error :messages="$errors->get('day_of_month')" />
                                    </div>

                                    <!-- Time -->
                                    <div class="col-sm-6 mb-3">
                                        <x-input-label for="scheduled_time" :value="__('Time')" />
                                        <x-text-input id="scheduled_time" name="scheduled_time" type="time"
                                                      :value="old('scheduled_time', substr($recurringErrand->scheduled_time ?? '10:00', 0, 5))" required />
                                        <x-input-error :messages="$errors->get('scheduled_time')" />
                                    </div>
                                </div>

                                <!-- Item cost -->
                                <div class="mb-4">
                                    <x-input-label for="estimated_item_cost" :value="__('Estimated item cost in ৳ (optional)')" />
                                    <x-text-input id="estimated_item_cost" name="estimated_item_cost" type="number" min="0" max="1000000" step="0.01"
                                                  placeholder="0"
                                                  :value="old('estimated_item_cost', $recurringErrand->estimated_item_cost)" />
                                    <div class="form-text">{{ __('Money for things the runner buys, like medicine. Leave empty if nothing is bought.') }}</div>
                                    <x-input-error :messages="$errors->get('estimated_item_cost')" />
                                </div>

                                @if ($recurringErrand->exists)
                                    <p class="small text-body-secondary">
                                        {{ __('Changing the day moves the next errand to that day.') }}
                                    </p>
                                @endif

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('recurring.index') }}" class="btn btn-outline-secondary">
                                        {{ __('Cancel') }}
                                    </a>

                                    <x-primary-button>
                                        {{ $recurringErrand->exists ? __('Save changes') : __('Add monthly errand') }}
                                    </x-primary-button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
