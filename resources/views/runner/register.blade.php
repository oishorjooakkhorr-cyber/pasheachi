<x-guest-layout>
    <h1 class="h4 mb-1">Become a PasheAchi runner</h1>
    <p class="text-muted small mb-4">
        Fill in your details and upload your documents. An admin will check them before you can accept errands.
    </p>

    <p class="alert alert-info small">Your NID and police-clearance documents are private and are reviewed only by an administrator.</p>

    <form method="POST" action="{{ route('runner.register.store') }}" enctype="multipart/form-data" novalidate>
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="form-control @error('name') is-invalid @enderror">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Mobile number</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="01712345678" required
                   class="form-control @error('phone') is-invalid @enderror">
            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="district" class="form-label">District you will work in</label>
            <select id="district" name="district" required
                    class="form-select @error('district') is-invalid @enderror">
                <option value="">Choose your district</option>
                @foreach ($districts as $district)
                    <option value="{{ $district }}" @selected(old('district') === $district)>{{ $district }}</option>
                @endforeach
            </select>
            @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required
                   class="form-control @error('password') is-invalid @enderror">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="form-control">
        </div>

        <hr>

        <div class="mb-3">
            <label for="nid_document" class="form-label">NID (national ID)</label>
            <input id="nid_document" name="nid_document" type="file" accept=".jpg,.jpeg,.png,.pdf" required
                   class="form-control @error('nid_document') is-invalid @enderror">
            <div class="form-text">JPG, PNG or PDF, up to 5 MB.</div>
            @error('nid_document') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="police_clearance" class="form-label">Police clearance</label>
            <input id="police_clearance" name="police_clearance" type="file" accept=".jpg,.jpeg,.png,.pdf" required
                   class="form-control @error('police_clearance') is-invalid @enderror">
            <div class="form-text">JPG, PNG or PDF, up to 5 MB.</div>
            @error('police_clearance') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="profile_photo" class="form-label">Your photo</label>
            <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png" required
                   class="form-control @error('profile_photo') is-invalid @enderror">
            <div class="form-text">JPG or PNG, up to 5 MB.</div>
            @error('profile_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="{{ route('login') }}" class="small">Already registered?</a>
            <button type="submit" class="btn btn-primary">Submit for approval</button>
        </div>
    </form>
</x-guest-layout>