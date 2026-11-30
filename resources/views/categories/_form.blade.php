<div class="space-y-5">
    <div>
        <label for="name" class="form-label">Name <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" maxlength="100" required class="form-control" value="{{ old('name', $category->name) }}">
        <x-input-error for="name" class="mt-1" />
    </div>

    <div>
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="1000" class="form-control">{{ old('description', $category->description) }}</textarea>
        <x-input-error for="description" class="mt-1" />
    </div>
</div>
