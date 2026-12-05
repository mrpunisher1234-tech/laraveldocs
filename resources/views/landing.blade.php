@extends('layouts.docs')

@section('title', $landingTitle)
@section('description', $landingDescription)
@section('ogType', 'website')

@section('content')
    @include('landing.content')
@endsection
