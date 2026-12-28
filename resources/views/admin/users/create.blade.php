@extends('layouts.dashboard')

@section('title', 'Create User')

@section('content')
<div class="max-w-2xl mx-auto space-y-6 pb-8">

    <div class="flex items-center justify-between bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <h1 class="text-lg font-display font-bold text-[#111315]">Create New User</h1>
            <p class="text-xs text-stone-500 mt-0.5">Add a customer or administrator account.</p>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
            <i class="fas fa-arrow-left text-[11px]"></i> Back
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white border border-stone-200/90 rounded-xl p-6">
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Full Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required
                           class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    @error('name')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="role" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Role</label>
                    <select id="role" name="role" class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="customer" @selected(old('role', 'customer') === 'customer')>Customer</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Email Address</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                           class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    @error('email')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                @if(\Illuminate\Support\Facades\Schema::hasColumn('users', 'phone'))
                    <div>
                        <label for="phone" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Phone (Optional)</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone') }}" placeholder="078..."
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-stone-100">
                <div>
                    <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Password</label>
                    <input type="password" name="password" id="password" required
                           class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    @error('password')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Confirm Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                           class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-4 border-t border-stone-100">
                <a href="{{ route('admin.users.index') }}" class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">Cancel</a>
                <button type="submit" class="h-9 px-5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                    Create User
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
