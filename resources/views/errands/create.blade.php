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
                                            <option value="{{ $category->id }}" @selected(old('errand_category_id') == $category->id)>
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
</x-app-layout>
