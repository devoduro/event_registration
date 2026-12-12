@if(session('success'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><i class="fas fa-circle-check mt-0.5"></i><span>{{ session('success') }}</span></div>
@endif
@if(session('error'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><i class="fas fa-circle-exclamation mt-0.5"></i><span>{{ session('error') }}</span></div>
@endif
@if($errors->any())
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><i class="fas fa-circle-exclamation mt-0.5"></i>
        <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif
