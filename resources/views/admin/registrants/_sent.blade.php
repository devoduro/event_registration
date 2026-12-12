{{-- Sent / not-sent pill. Pass $at (timestamp or null) and optionally $sentLabel ("Email", "SMS"). --}}
@php $sentLabel = $sentLabel ?? null; @endphp
<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $at ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/15' : 'bg-red-50 text-red-700 ring-1 ring-red-600/15' }}" @if($at) title="Sent {{ $at->format('d M Y, g:ia') }}" @endif><i class="fas {{ $at ? 'fa-check' : 'fa-xmark' }} text-[10px]"></i>{{ $sentLabel ?: ($at ? 'Sent' : 'Not sent') }}</span>
