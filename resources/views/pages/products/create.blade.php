@extends('layouts.main')
@section('title', 'Add product')
@section('description', 'Enter product details and inventory.')
@section('content')
    @include('component.header', ['backUrl' => route('products.index'), 'backLabel' => 'Back to products'])
    @include('component.feedback', ['showValidation' => false])
    @include('pages.products._form')
@endsection
