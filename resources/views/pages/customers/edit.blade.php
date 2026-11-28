@extends('layouts.main')
@section('title', 'Edit customer')
@section('description', 'Update customer contact details.')
@section('content')
    @include('component.header', ['backUrl' => route('customers.index'), 'backLabel' => 'Back to customers'])
    @include('component.feedback', ['showValidation' => false])
    @include('pages.customers._form')
@endsection
