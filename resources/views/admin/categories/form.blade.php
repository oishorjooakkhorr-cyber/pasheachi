<x-app-layout>
    <div class="container py-4" style="max-width: 600px;">
        <h1 class="h3 mb-3">{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>

        <form method="POST"
              action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $category->name) }}">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="base_service_fee" class="form-label">Base service fee (BDT)</label>
                <input type="number" step="0.01" id="base_service_fee" name="base_service_fee"
                       class="form-control @error('base_service_fee') is-invalid @enderror"
                       value="{{ old('base_service_fee', $category->base_service_fee) }}">
                @error('base_service_fee') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <button class="btn btn-primary">Save</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Cancel</a>
        </form>
    </div>
</x-app-layout>