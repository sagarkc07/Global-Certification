@extends('errors.layout')

@section('code', 'BACK SOON')
@section('title', 'We are updating the website')
@section('message', 'This only takes a minute or two. Please refresh the page shortly.')

@section('actions')
    <a class="button" href="{{ url()->current() }}">Refresh</a>
@endsection
