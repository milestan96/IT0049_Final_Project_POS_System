@extends('layouts.main')
@section('title', 'Add user')
@section('description', 'Enter user account details.')
@section('content')
    @include('component.header', ['backUrl' => route('staff.index'), 'backLabel' => 'Back to users'])
    @include('component.feedback', ['showValidation' => false])
    @include('pages.users._form')
@endsection
