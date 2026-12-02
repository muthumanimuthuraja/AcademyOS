<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $showKey ? 'Answer key' : 'Question paper' }}</title>
    <style>
        body { max-width: 210mm; margin: auto; padding: 16px; color: #172033; font: 16px/1.45 Georgia, serif; overflow-wrap: anywhere; }
        header { text-align: center; padding-bottom: 10px; border-bottom: 1px solid; }
        h1 { margin: 0; font-size: 1.65rem; }
        header p { margin: 4px 0; }
        .print { padding: 8px 14px; margin-bottom: 16px; font: inherit; cursor: pointer; }
        .questions { padding-inline-start: 28px; }
        .question { break-inside: avoid; margin-bottom: 1em; }
        .prompt, .option { white-space: pre-wrap; }
        .options { display: flex; flex-wrap: wrap; column-gap: 1em; list-style: none; padding: 0; }
        .option { max-width: 100%; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 4px 8px; border-bottom: 1px solid #ccc; }
        tr { break-inside: avoid; }
        @media screen and (min-width: 720px) {
            .questions { column-count: 2; column-gap: 2.5em; }
        }
        @media print {
            @page { size: A4; margin: 14mm; }
            body { padding: 0; color: black; font-size: 11pt; }
            .print { display: none; }
            .questions { column-count: 2; column-gap: 2.5em; }
        }
    </style>
</head>
<body>
    <button class="print" type="button" onclick="window.print()">Print or save PDF</button>
    <header>
        <p>{{ $tenant->name }}</p>
        <h1>{{ $title }}</h1>
        @if($showKey)
            <p>Answer key · Staff copy</p>
        @else
            <p>NEET practice paper · {{ count($questions) }} questions · {{ $duration === 180 ? '3 Hrs' : $duration.' minutes' }}</p>
        @endif
    </header>
    <main>
        @if($showKey)
            <table>
                <thead><tr><th scope="col">Question</th><th scope="col">Subject</th><th scope="col">Answer</th></tr></thead>
                <tbody>
                    @foreach($questions as $question)
                        <tr><th scope="row">{{ $loop->iteration }}</th><td>{{ $question['subject'] }}</td><td>{{ $question['answer'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <ol class="questions">
                @foreach($questions as $question)
                    <li class="question">
                        <div class="prompt">{{ $question['prompt'] }}</div>
                        <ul class="options">
                            @foreach($question['options'] as $option)
                                <li class="option">({{ ['a', 'b', 'c', 'd'][$loop->index] }}) {{ $option }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        @endif
    </main>
</body>
</html>
