@extends('layouts.main')
@section('title', 'Edit user')
@section('description', 'Update user account details.')
@section('content')
    @include('component.header', ['backUrl' => route('staff.index'), 'backLabel' => 'Back to users'])
    @include('component.feedback', ['showValidation' => false])
    @include('pages.users._form')
@endsection
