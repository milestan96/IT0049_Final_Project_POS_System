@extends('layouts.main')
@section('title', 'About')
@section('description', 'Understand about our system.')
@section('content')
<div>
    @include('component.header')
    @include('component.feedback')
    <div class="about-content">
        <h5 class="about-brand">{{ config('app.name', 'CORP') }}</h5>
        <p class="about-copy italic">A point of sale (POS) system helps businesses track sales and manage inventory in one place. Manage products, customer details, and user accounts, then record a sale with an optional customer. Stock updates after each transaction, and sales history keeps a record of the product, customer, user, quantity, total price, and date.</p>
    </div>
    <section class="mt-6 mb-10" aria-labelledby="about-members-heading">
        <h3 id="about-members-heading">Members:</h3>
        <div class="record-cards mt-3 grid min-w-0 grid-cols-1 items-start gap-4 md:grid-cols-2 lg:flex lg:flex-nowrap" data-record-cards data-card-layout-media="(min-width: 768px) and (max-width: 1023px)">
            @foreach([
                ['name' => 'Ayeza Arcilla', 'email' => 'acarcilla@fit.edu.ph'],
                ['name' => 'Lorenzo Luna', 'email' => 'jmluna@fit.edu.ph'],
                ['name' => 'Ardon Reyes', 'email' => 'arreyes@fit.edu.ph'],
                ['name' => 'Miles Tan', 'email' => 'mptan@fit.edu.ph'],
            ] as $member)
                <article class="card min-w-0 p-5 sm:p-6 lg:flex-1 lg:basis-0" data-record-card>
                    <div class="card-divider aspect-square overflow-hidden rounded-full border bg-[#d9dce1] lg:mx-auto lg:w-full lg:max-w-52">
                        <img src="{{ asset('img/default-profile.jpg') }}" alt="{{ $member['name'] }} profile" class="h-full w-full object-cover">
                    </div>
                    <div class="mt-2 min-w-0 text-center">
                        <h4 class="about-member-name min-w-0 break-words">{{ $member['name'] }}</h4>
                        <span class="block break-words text-sm leading-relaxed">{{ $member['email'] }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
