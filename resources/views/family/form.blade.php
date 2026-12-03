<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">
            {{ $familyMember->exists ? __('Edit family member') : __('Add family member') }}
        </h2>
    </x-slot>

    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <form method="POST"
                              action="{{ $familyMember->exists ? route('family.update', $familyMember) : route('family.store') }}">
                            @csrf
                            @if ($familyMember->exists)
                                @method('PUT')
                            @endif

                            <!-- Name -->
                            <div class="mb-3">
                                <x-input-label for="name" :value="__('Name')" />
                                <x-text-input id="name" name="name" type="text"
                                              :value="old('name', $familyMember->name)" required autofocus />
                                <x-input-error :messages="$errors->get('name')" />
                            </div>

                            <!-- Relation -->
                            <div class="mb-3">
                                <x-input-label for="relation" :value="__('Relation')" />
                                <x-text-input id="relation" name="relation" type="text" placeholder="Mother"
                                              :value="old('relation', $familyMember->relation)" required />
                                <x-input-error :messages="$errors->get('relation')" />
                            </div>

                            <!-- Phone -->
                            <div class="mb-3">
                                <x-input-label for="phone" :value="__('Phone')" />
                                <x-text-input id="phone" name="phone" type="tel" placeholder="01712345678"
                                              :value="old('phone', $familyMember->phone)" required />
                                <x-input-error :messages="$errors->get('phone')" />
                            </div>

                            <!-- Address -->
                            <div class="mb-3">
                                <x-input-label for="address" :value="__('Address')" />
                                <x-text-input id="address" name="address" type="text"
                                              :value="old('address', $familyMember->address)" required />
                                <x-input-error :messages="$errors->get('address')" />
                            </div>

                            <!-- District -->
                            <div class="mb-3">
                                <x-input-label for="district" :value="__('District')" />
                                <select id="district" name="district" class="form-select">
                                    <option value="">{{ __('Choose a district') }}</option>
                                    @foreach ($districts as $district)
                                        <option value="{{ $district }}" @selected(old('district', $familyMember->district) === $district)>
                                            {{ $district }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('district')" />
                            </div>

                            <!-- Care notes -->
                            <div class="mb-4">
                                <x-input-label for="care_notes" :value="__('Care notes (optional)')" />
                                <textarea id="care_notes" name="care_notes" rows="3" class="form-control"
                                          placeholder="Diabetic, uses a wheelchair">{{ old('care_notes', $familyMember->care_notes) }}</textarea>
                                <x-input-error :messages="$errors->get('care_notes')" />
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('family.index') }}" class="btn btn-outline-secondary">
                                    {{ __('Cancel') }}
                                </a>

                                <x-primary-button>
                                    {{ $familyMember->exists ? __('Save changes') : __('Add family member') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
