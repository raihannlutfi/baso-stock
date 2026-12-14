<x-layouts.guest title="Masuk">
    <h1 class="mb-4 text-lg font-semibold">Masuk</h1>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" data-once>
        @csrf
        <x-field label="Username" name="username">
            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                   autocomplete="username" autocapitalize="none" class="input @error('username') input-invalid @enderror">
        </x-field>
        <x-field label="Password" name="password">
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
        </x-field>
        <button type="submit" class="btn-primary w-full">Masuk</button>
    </form>
</x-layouts.guest>
