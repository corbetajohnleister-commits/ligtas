@props(['percent' => 0])
@php($clamped = min(100, max(0, (float) $percent)))
<div {{ $attributes->class(['ui-bar', 'danger' => $clamped >= config('ligtas.pressure_danger_percent'), 'warning' => $clamped >= config('ligtas.near_capacity_percent') && $clamped < config('ligtas.pressure_danger_percent')]) }} role="progressbar" aria-valuenow="{{ $clamped }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $clamped }}%"></span></div>
