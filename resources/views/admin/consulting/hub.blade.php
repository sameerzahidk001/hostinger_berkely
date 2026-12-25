@extends('admin.layout.app')
@section('title', 'Consulting')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Consulting</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li class="active"><strong>Consulting</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    <div class="row">
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-content">
                    <h3>Pages</h3>
                    <p>Consulting pages stay separate from School and Journal.</p>
                    <a href="{{ route('pages.index', ['section' => 'consulting']) }}">Manage pages</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-content">
                    <h3>Clients</h3>
                    <p>People who sign in at the consulting site.</p>
                    <a href="{{ route('users', ['type' => 'consulting_client']) }}">Client list</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-content">
                    <h3>Public site</h3>
                    <p>Login, register, and the consulting pages.</p>
                    <a href="{{ url('/consulting') }}" target="_blank">Open /consulting</a>
                    <p style="margin-top:8px;"><a href="{{ route('admin.consulting.history') }}">History</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
