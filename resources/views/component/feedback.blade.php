@if(session('success') || session('error') || (($showValidation ?? true) && $errors->any()))
<div class="col-span-full">
    @if(session('success'))<p class="card feedback-success my-3 text-center font-bold uppercase" role="status">{{ session('success') }}</p>@endif
    @if(session('error'))<p class="card feedback-failed my-3 text-center font-bold uppercase" role="alert">{{ session('error') }}</p>@endif
    @if(($showValidation ?? true) && $errors->any())
        <div class="card feedback-failed my-3 text-center font-bold uppercase" role="alert" tabindex="-1" data-validation-summary>
            <p>Please correct the following:</p>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
</div>
@endif
