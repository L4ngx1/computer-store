<!-- Lucian UX/UI Prompt #444 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#444 -->
@php
    $activeStep = max(0, min(3, (int) ($currentStep ?? 0)));
    $steps = ['Giỏ hàng', 'Giao hàng', 'Thanh toán', 'Hoàn tất'];
@endphp

<div class="ux u444-wrap">
  <ol class="u444-st" aria-label="Tiến trình đặt hàng">
    @foreach($steps as $i => $label)
      @if($i > 0)
        <li class="u444-ln {{ $i <= $activeStep ? 'is-on' : '' }}" aria-hidden="true"><i></i></li>
      @endif
      @php
          $isDone = $i < $activeStep;
          $isCur = $i === $activeStep;
      @endphp
      <li class="u444-s {{ $isDone ? 'is-done' : '' }} {{ $isCur ? 'is-cur' : '' }}" @if($isCur) aria-current="step" @endif data-step-index="{{ $i }}">
        <button type="button" class="u444-dot" tabindex="{{ $isCur ? '0' : '-1' }}" aria-label="{{ $label }}">
          <b>{{ $i + 1 }}</b>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5.5 12.5 4 4 9-9.5"/></svg>
        </button>
        <span>{{ $label }}</span>
      </li>
    @endforeach
  </ol>
</div>
