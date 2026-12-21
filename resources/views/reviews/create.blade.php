<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Rate your runner') }}</h2>
    </x-slot>

    <div class="container" style="max-width: 720px;">
        <!-- Which errand is being rated -->
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h6 mb-1">#{{ $errand->id }} {{ $errand->category->name }}</h3>
                <div class="small text-body-secondary mb-2">
                    {{ __('For') }} {{ $errand->familyMember?->name }},
                    {{ __('runner') }}: {{ $errand->runner?->name ?? '-' }}
                </div>
                <p class="mb-0">{{ $errand->description }}</p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('reviews.store', $errand) }}">
                    @csrf

                    <!-- Rating: 1 to 5 stars -->
                    <div class="mb-3">
                        <x-input-label :value="__('How many stars?')" />
                        <div class="d-flex flex-wrap gap-2" role="group" aria-label="{{ __('Rating from 1 to 5 stars') }}">
                            @foreach (range(1, 5) as $stars)
                                <input type="radio" class="btn-check" name="rating" id="rating-{{ $stars }}"
                                       value="{{ $stars }}" autocomplete="off" required
                                       @checked((int) old('rating') === $stars)>
                                <label class="btn btn-outline-warning" for="rating-{{ $stars }}">
                                    {{ $stars }} {{ str_repeat('★', $stars) }}
                                </label>
                            @endforeach
                        </div>
                        <div class="form-text">{{ __('1 star is very poor, 5 stars is excellent.') }}</div>
                        <x-input-error :messages="$errors->get('rating')" />
                    </div>

                    <!-- Comment (optional) -->
                    <div class="mb-4">
                        <x-input-label for="comment" :value="__('Comment (optional)')" />
                        <textarea id="comment" name="comment" rows="4" class="form-control" maxlength="1000"
                                  placeholder="The runner bought the right medicine and was very kind.">{{ old('comment') }}</textarea>
                        <x-input-error :messages="$errors->get('comment')" />
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('client.errands.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                        <x-primary-button>{{ __('Save rating') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
