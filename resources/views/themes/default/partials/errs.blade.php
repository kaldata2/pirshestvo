{{-- Грешките: всяка отива до своето поле (скриптът в шаблона); без скрипт остават тук, отгоре. --}}
@if ($errors->any())
<div class="err-box {{ $class ?? '' }}" data-errs role="alert">
  @foreach ($errors->getMessages() as $field => $msgs)<p data-field="{{ $field }}">{{ $msgs[0] }}</p>@endforeach
</div>
@endif
