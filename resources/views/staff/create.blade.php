@extends('layouts.app')

@section('title', 'Add staff member')

@section('content')
    <div class="page-head"><h1>Add staff member</h1><a class="button secondary" href="{{ route('staff.index') }}">Back to staff</a></div>
    @include('staff._form')
@endsection
