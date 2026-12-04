@extends('layouts.app')
@section('title', 'Lịch ca làm việc')
@section('page_title', 'Lịch ca làm việc')

@section('content')
    @livewire('roster-grid', ['periodId' => $selectedPeriodId, 'restaurantId' => $selectedRestaurantId])
@endsection
