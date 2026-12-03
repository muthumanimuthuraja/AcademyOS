@php
    $completed = array_column($steps, 3);
    $nextStep = array_search(false, $completed, true);
@endphp
@if($nextStep !== false)
    <section aria-labelledby="institution-setup">
        <h2 id="institution-setup">Set up your institution</h2>
        <p>{{ count(array_filter($completed)) }} of {{ count($steps) }} steps complete</p>
        <ol class="visual-chart" role="list">
            @foreach($steps as $index => [$label, $description, $url, $done])
                <li>
                    @if($url)
                        <a href="{{ $url }}" @if($index === $nextStep) aria-current="step" @endif>
                    @else
                        <div class="visual-bar-card">
                    @endif
                        <strong>{{ $label }}</strong>
                        <small>{{ $description }}</small>
                        <span>
                            @if($done)
                                Complete
                            @elseif($index === $nextStep)
                                <strong>Next step <span aria-hidden="true">→</span></strong>
                            @elseif($url)
                                Ready to start
                            @else
                                Complete the earlier steps first
                            @endif
                        </span>
                    @if($url)</a>@else</div>@endif
                </li>
            @endforeach
        </ol>
    </section>
@endif
