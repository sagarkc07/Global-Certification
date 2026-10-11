@extends('errors.layout')

@section('code', 'ERROR 404')
@section('title', 'Page not found')
@section('message', 'The page you are looking for has moved or no longer exists. Check the address, or start again from the homepage.')

@section('actions')
    <a class="button" href="{{ url('/') }}">Go to the homepage</a>
    <a class="button secondary" href="{{ url('/iso-certification') }}">ISO certification</a>
    <a class="button secondary" href="{{ url('/products') }}">Products</a>
@endsection
