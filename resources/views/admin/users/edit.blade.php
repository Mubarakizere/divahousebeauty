@extends('layouts.dashboard')

@section('title', 'Edit User — ' . $user->name)

@section('content')
<div class="max-w-2xl mx-auto space-y-6 pb-8">

    <div class="flex items-center justify-between bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <h1 class="text-lg font-display font-bold text-[#111315]">Edit User</h1>
            <p class="text-xs text-stone-500 mt-0.5">Update account settings for {{ $user->name }}.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.users.show', $user) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                View Profile
            </a>
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                <i class="fas fa-arrow-left text-[11px]"></i> Back
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">{{ session('error') }}</div>
    @endif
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
        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Full Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                           class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    @error('name')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="role" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Role</label>
                    <select id="role" name="role" class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="customer" @selected(old('role', $user->role) === 'customer')>Customer</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrator</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Email Address</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                           class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    @error('email')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                @if(\Illuminate\Support\Facades\Schema::hasColumn('users', 'phone'))
                    <div>
                        <label for="phone" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Phone (Optional)</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}"
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-stone-100 space-y-4">
                <div class="rounded-lg bg-stone-50 border border-stone-200/70 px-3.5 py-2.5 text-xs text-stone-600">
                    Leave password fields blank if you do not want to change the user's password.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">New Password</label>
                        <input type="password" name="password" id="password"
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                        @error('password')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-4 border-t border-stone-100">
                <a href="{{ route('admin.users.index') }}" class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">Cancel</a>
                <button type="submit" class="h-9 px-5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
