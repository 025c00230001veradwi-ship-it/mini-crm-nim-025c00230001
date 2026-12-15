{{-- Lencana status. Pakai: <x-status-badge prefix="stage" :value="$lead->pipeline_status" /> --}}
@props(['prefix', 'value'])
<span {{ $attributes->merge(['class' => "pill {$prefix}-{$value}"]) }}>{{ $value }}</span>
