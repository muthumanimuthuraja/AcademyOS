@php($total = max(1, $correct + $wrong + $omitted))
<span class="visual-bar" aria-hidden="true">
    <span class="bar-correct" style="--bar-width:{{ 100 * $correct / $total }}%"></span>
    <span class="bar-wrong" style="--bar-width:{{ 100 * $wrong / $total }}%"></span>
    <span class="bar-omitted" style="--bar-width:{{ 100 * $omitted / $total }}%"></span>
</span>
<small>{{ $correct }} correct · {{ $wrong }} wrong · {{ $omitted }} omitted</small>
