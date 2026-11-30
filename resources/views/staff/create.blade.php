<x-app-layout title="Add staff">
    <x-slot name="header">
        <x-page-header title="Add staff account" />
    </x-slot>

    <form method="POST" action="{{ route('staff.store') }}" class="card max-w-xl p-6">
        @csrf

        <p class="mb-5 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-800">
            This creates an account with the <strong>Staff</strong> role. Owner accounts cannot be created here.
        </p>

        <div class="space-y-5">
            <div>
                <label for="name" class="form-label">Full name</label>
                <input id="name" name="name" type="text" maxlength="255" required autocomplete="off" class="form-control" value="{{ old('name') }}">
                <x-input-error for="name" class="mt-1" />
            </div>

            <div>
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" maxlength="255" required autocomplete="off" class="form-control" value="{{ old('email') }}">
                <x-input-error for="email" class="mt-1" />
            </div>

            <div>
                <label for="password" class="form-label">Temporary password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="form-control">
                <x-input-error for="password" class="mt-1" />
            </div>

            <div>
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-control">
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('staff.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Create staff account</button>
        </div>
    </form>
</x-app-layout>
