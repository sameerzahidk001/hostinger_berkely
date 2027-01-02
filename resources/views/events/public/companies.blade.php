@extends('layouts.app')

@section('content')
    <div class="h-[56px]"></div>
    @include('events.public._company-directory', [
        'directoryHeading' => 'Companies',
        'directoryIntro' => '',
    ])
@endsection
