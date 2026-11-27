@extends('layouts.app')

@section('title', 'Add customer')

@section('content')
    <div class="page-head"><h1>Add customer</h1><a class="button secondary" href="{{ route('customers.index') }}">Back to customers</a></div>
    @include('customers._form')
@endsection
