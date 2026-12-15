<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1 class="h4 mb-1">My Errands</h1>
                <p class="text-muted mb-0">Update progress, upload proof and confirm handover.</p>
            </div>
            <a href="{{ route('runner.errands.index') }}" class="btn btn-outline-primary">Browse Errands</a>
        </div>
    </x-slot>

    <div class="container">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="small text-muted mb-3">{{ $errands->count() }} active errands</p>

        @forelse ($errands as $errand)
            <article class="card shadow-sm mb-4">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="text-muted small">Errand #{{ $errand->id }}</span>
                            <h2 class="h5 mt-1 mb-0">{{ $errand->category->name }}</h2>
                        </div>
                        <span class="badge {{ $errand->status->badgeClass() }}">{{ $errand->status->label() }}</span>
                    </div>

                    <p class="my-3">{{ $errand->description }}</p>

                    <dl class="row small g-2 mb-0">
                        <div class="col-sm-6 col-md-4">
                            <dt>Family member</dt>
                            <dd class="mb-0">{{ $errand->familyMember->name }}</dd>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <dt>District</dt>
                            <dd class="mb-0">{{ $errand->familyMember->district }}</dd>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <dt>Scheduled</dt>
                            <dd class="mb-0">{{ $errand->scheduled_at->format('d M Y, h:i A') }}</dd>
                        </div>
                        <div class="col-sm-6">
                            <dt>Handover address</dt>
                            <dd class="mb-0">{{ $errand->familyMember->address ?: 'Not provided' }}</dd>
                        </div>
                        <div class="col-sm-6">
                            <dt>Family contact</dt>
                            <dd class="mb-0">{{ $errand->familyMember->phone ?: 'Not provided' }}</dd>
                        </div>
                    </dl>

                    <hr>

                    <h3 class="h6">Update Progress</h3>

                    @if ($errand->status === \App\Enums\ErrandStatus::Accepted)
                        <form method="POST" action="{{ route('runner.errands.status', $errand) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="on_the_way">
                            <button type="submit" class="btn btn-primary">Mark as On the Way</button>
                        </form>
                    @elseif ($errand->status === \App\Enums\ErrandStatus::OnTheWay)
                        <form method="POST" action="{{ route('runner.errands.status', $errand) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="btn btn-primary">Mark as In Progress</button>
                        </form>
                    @else
                        <p class="small text-muted mb-0">Complete the task and upload evidence before confirming handover.</p>
                    @endif

                    <hr>

                    <h3 class="h6 mb-3">Upload Proof</h3>
                    <form method="POST" action="{{ route('runner.errands.proof', $errand) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="proof-{{ $errand->id }}" class="form-label">Photo or receipt</label>
                            <input type="file" class="form-control" id="proof-{{ $errand->id }}" name="proof"
                                   accept=".jpg,.jpeg,.png,.pdf" required>
                            <div class="form-text">JPG, PNG or PDF. Maximum 5 MB.</div>
                        </div>
                        <div class="mb-3">
                            <label for="note-{{ $errand->id }}" class="form-label">Note (optional)</label>
                            <textarea class="form-control" id="note-{{ $errand->id }}" name="note"
                                      rows="2" maxlength="2000" placeholder="Add details about this proof..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-success">Upload Proof</button>
                    </form>

                    @if ($errand->proofs->isNotEmpty())
                        <h4 class="h6 mt-4">Uploaded Proofs ({{ $errand->proofs->count() }})</h4>
                        <div class="list-group">
                            @foreach ($errand->proofs as $proof)
                                <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <strong>{{ ucfirst($proof->type) }}</strong>
                                        <div class="text-muted small">{{ $proof->uploaded_at->format('d M Y, h:i A') }}</div>
                                        @if ($proof->note)
                                            <p class="mb-0 mt-2">{{ $proof->note }}</p>
                                        @endif
                                    </div>
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($proof->file_path) }}"
                                       target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                        View Proof
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($errand->status === \App\Enums\ErrandStatus::InProgress)
                        <hr>
                        <section class="p-3 border rounded bg-light">
                            <h3 class="h6">Family OTP Confirmation</h3>
                            @if ($proofRequired && $errand->proofs->isEmpty())
                                <div class="alert alert-warning mb-0">
                                    Upload at least one photo or receipt before verifying the family OTP.
                                </div>
                            @else
                                <p class="text-muted small">Ask the family member for their six-digit OTP during handover.</p>
                                <form method="POST" action="{{ route('runner.errands.confirm', $errand) }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="otp-{{ $errand->id }}" class="form-label">Family OTP</label>
                                        <input type="text" class="form-control" id="otp-{{ $errand->id }}" name="otp_code"
                                               inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6"
                                               autocomplete="one-time-code" placeholder="Enter 6-digit OTP" required>
                                    </div>
                                    <button type="submit" class="btn btn-success">Verify OTP &amp; Complete Errand</button>
                                </form>
                            @endif
                        </section>
                    @endif
                </div>
            </article>
        @empty
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h2 class="h5">No active errands</h2>
                    <p class="text-muted mb-3">Errands you accept will appear here.</p>
                    <a href="{{ route('runner.errands.index') }}" class="btn btn-primary">Find Errands</a>
                </div>
            </div>
        @endforelse
    </div>
</x-app-layout>
