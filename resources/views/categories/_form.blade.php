{{-- Expects: $action, $method ('POST'|'PUT'), optional $category --}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="mb-3">
        <label for="name" class="form-label">Name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $category->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" maxlength="255" required autofocus>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description ?? '') }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
               @checked(old('is_active', $category->is_active ?? true))>
        <label class="form-check-label" for="is_active">Active (available when creating tickets)</label>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
