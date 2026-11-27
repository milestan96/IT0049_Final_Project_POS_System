
@extends('layouts.app')

@section('title', 'Edit product')

@section('content')
    <div class="page-head"><h1>Edit product</h1><a class="button secondary" href="{{ route('products.index') }}">Back to products</a></div>
    @include('products._form')
@endsection
