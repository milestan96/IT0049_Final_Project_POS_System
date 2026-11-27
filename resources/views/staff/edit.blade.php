@extends('layouts.app')

@section('title', 'Edit staff member')

@section('content')
    <div class="page-head"><h1>Edit staff member</h1><a class="button secondary" href="{{ route('staff.index') }}">Back to staff</a></div>
    @include('staff._form')
@endsection
