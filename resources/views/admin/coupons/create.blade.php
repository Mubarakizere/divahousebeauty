@extends('layouts.dashboard')

@section('title', 'Create Coupon')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.coupons.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Coupons</span>
            </a>
            <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Create Promotional Coupon</h1>
        </div>
        <span class="px-2.5 py-1 rounded-md bg-[#111315] text-[#C5A059] text-[11px] font-semibold">
            Promotions
        </span>
    </div>

    {{-- Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <div class="font-semibold mb-1">Please fix the following errors:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('admin.coupons._form')
</div>
@endsection
