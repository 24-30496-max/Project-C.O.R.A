@extends('errors.layout')
@section('title', 'Not allowed')
@section('heading', 'You don’t have access to this page')
@section('message', 'Your account is signed in, but it is not approved for this area. Dashboard access is approved by the Owner/Admin. Ask them, or use the contact form.')
@section('extra')<a class="btn" href="/contact">Contact the team</a>@endsection
