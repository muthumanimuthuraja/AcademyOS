<ol class="visual-flow" aria-labelledby="{{ $heading }}">
    @foreach($steps as [$url, $label, $description])
        <li>
            <a href="{{ $url }}">
                <strong>{{ $label }}</strong>
                <small>{{ $description }}</small>
                <span class="flow-arrow" aria-hidden="true">→</span>
            </a>
        </li>
    @endforeach
</ol>
