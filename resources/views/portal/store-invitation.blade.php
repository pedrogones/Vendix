@extends('portal.layout')

@section('content')
    <main class="mx-auto max-w-md px-6 py-12">
        <h1 class="text-2xl font-semibold">Acesse {{ config('app.company.name') }}</h1>
        <form method="POST" class="mt-6 space-y-4">
            @csrf
            <label class="block">
                Nova senha
                <input name="password" type="password" required minlength="12" autocomplete="new-password"
                    class="mt-1 block w-full rounded border p-2">
            </label>
            <label class="block">
                Confirme a senha
                <input name="password_confirmation" type="password" required minlength="12" autocomplete="new-password"
                    class="mt-1 block w-full rounded border p-2">
            </label>
            @error('password')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
            <button class="rounded bg-slate-900 px-4 py-2 font-medium text-white" type="submit">Definir senha</button>
        </form>
    </main>
@endsection
