{{-- EvalBee-style student result charts. Cohort figures are aggregated here; no other student is named. --}}
@php
    $ebReport = is_array($exam->report ?? null) ? $exam->report : [];
    $ebCohort = $ebReport['students'] ?? [];
    if (!is_array($ebCohort) || $ebCohort === []) {
        $ebCohort = [$result];
    }
    $ebQuestions = is_array($ebReport['questions'] ?? null) ? $ebReport['questions'] : [];
    $ebMarks = is_array($ebReport['marks'] ?? null) ? $ebReport['marks'] : [];
    $ebCorrectMark = is_numeric($ebMarks['correct'] ?? null) ? (float) $ebMarks['correct'] : null;
    $ebFmt = function ($value) {
        $text = number_format((float) $value, 1, '.', '');
        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    };
    $ebTotalMax = null;
    foreach ([$exam->maximum_marks ?? null, $ebReport['maximum'] ?? null, $ebReport['maximum_marks'] ?? null, $ebReport['total_marks'] ?? null, $ebReport['max_marks'] ?? null] as $candidate) {
        if (is_numeric($candidate) && (float) $candidate > 0) {
            $ebTotalMax = (float) $candidate;
            break;
        }
    }
    if ($ebTotalMax === null && $ebQuestions !== [] && $ebCorrectMark) {
        $ebTotalMax = count($ebQuestions) * $ebCorrectMark;
    }
    $ebPerQuestion = $ebCorrectMark ?: (($ebTotalMax && $ebQuestions !== []) ? $ebTotalMax / count($ebQuestions) : null);
    $ebSubjectMax = function ($subject, $row, $cohortScores) use ($ebQuestions, $ebPerQuestion) {
        if (is_array($row)) {
            foreach (['max', 'maximum', 'maximum_marks', 'total', 'total_marks'] as $key) {
                if (is_numeric($row[$key] ?? null) && (float) $row[$key] > 0) {
                    return (float) $row[$key];
                }
            }
        }
        $count = 0;
        foreach ($ebQuestions as $question) {
            if (is_array($question) && ($question['subject'] ?? null) === $subject) {
                $count++;
            }
        }
        if ($count > 0 && $ebPerQuestion) {
            return $count * $ebPerQuestion;
        }
        if (is_array($row) && $ebPerQuestion) {
            $seen = 0;
            foreach (['correct', 'wrong', 'skipped'] as $key) {
                if (is_numeric($row[$key] ?? null)) {
                    $seen += (float) $row[$key];
                }
            }
            if ($seen > 0) {
                return $seen * $ebPerQuestion;
            }
        }
        $best = $cohortScores !== [] ? max($cohortScores) : 0;
        return $best > 0 ? $best : 1.0;
    };
    $ebMake = function ($key, $label, $own, $max, $scores) use ($ebFmt) {
        $own = is_numeric($own) ? (float) $own : 0.0;
        $max = is_numeric($max) && (float) $max > 0 ? (float) $max : 1.0;
        $clean = [];
        foreach ((array) $scores as $score) {
            if (is_numeric($score)) {
                $clean[] = (float) $score;
            }
        }
        if ($clean === []) {
            $clean = [$own];
        }
        $n = count($clean);
        $below = 0;
        $equal = 0;
        $distinctAbove = [];
        foreach ($clean as $score) {
            if ($score < $own - 0.000001) {
                $below++;
            } elseif ($score > $own + 0.000001) {
                $distinctAbove[(string) $score] = true;
            } else {
                $equal++;
            }
        }
        $pct = $own / $max * 100;
        $percentile = ($below + $equal) / $n * 100;
        $grade = $pct >= 90 ? 'A+' : ($pct >= 80 ? 'A' : ($pct >= 70 ? 'B' : ($pct >= 60 ? 'C' : ($pct >= 50 ? 'D' : ($pct >= 33 ? 'E' : 'F')))));
        $bands = [['label' => '0% - 33%', 'count' => 0], ['label' => '33% - 66%', 'count' => 0], ['label' => '66% - 100%', 'count' => 0]];
        foreach ($clean as $score) {
            $scorePct = $score / $max * 100;
            $bands[$scorePct <= 33 ? 0 : ($scorePct <= 66 ? 1 : 2)]['count']++;
        }
        foreach ($bands as $index => $band) {
            $bands[$index]['share'] = round($band['count'] / $n * 100, 1);
        }
        $sorted = $clean;
        sort($sorted);
        $points = [];
        foreach ($sorted as $index => $score) {
            $points[] = ['marks' => $score, 'percentile' => round(($index + 1) / $n * 100, 1)];
        }
        return [
            'key' => $key,
            'label' => $label,
            'marks' => $own,
            'max' => $max,
            'marksLabel' => $ebFmt($own).' / '.$ebFmt($max),
            'pctLabel' => number_format($pct, 1).'%',
            'percentile' => round($percentile, 1),
            'percentileLabel' => $ebFmt($percentile),
            'grade' => $grade,
            'rank' => count($distinctAbove) + 1,
            'n' => $n,
            'bands' => $bands,
            'ownBand' => $pct <= 33 ? 0 : ($pct <= 66 ? 1 : 2),
            'points' => $points,
        ];
    };
    $ebOverallScores = [];
    foreach ($ebCohort as $student) {
        if (is_array($student) && is_numeric($student['score'] ?? null)) {
            $ebOverallScores[] = (float) $student['score'];
        }
    }
    if ($ebTotalMax === null) {
        $ebTotalMax = $ebOverallScores !== [] ? max($ebOverallScores) : 1.0;
        if ($ebTotalMax <= 0) {
            $ebTotalMax = 1.0;
        }
    }
    $ebRows = [$ebMake('overall', 'Overall', $result['score'] ?? 0, $ebTotalMax, $ebOverallScores)];
    foreach (($result['subjects'] ?? []) as $subject => $row) {
        $scores = [];
        foreach ($ebCohort as $student) {
            $value = $student['subjects'][$subject]['score'] ?? null;
            if (is_numeric($value)) {
                $scores[] = (float) $value;
            }
        }
        $own = is_array($row) ? ($row['score'] ?? 0) : $row;
        $ebRows[] = $ebMake((string) $subject, (string) $subject, $own, $ebSubjectMax((string) $subject, $row, $scores), $scores);
    }
@endphp
<section class="panel eb" id="result-charts" aria-labelledby="ebTitle">
    <div class="eb-head">
        <div>
            <p class="eb-eyebrow">Result - EvalBee-style analysis</p>
            <h2 id="ebTitle">Percentage, distribution &amp; percentile</h2>
            <p class="muted">Same easy structure as EvalBee: choose Overall or a subject, then read the donut, the marks line and the table.</p>
        </div>
        <label class="eb-picker"><span>View</span>
            <select id="ebScope" aria-label="Choose overall or subject">
                @foreach($ebRows as $row)
                    <option value="{{ $row['key'] }}">{{ $row['label'] }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <div class="eb-grid">
        <article class="eb-card">
            <h3>Percentage distribution</h3>
            <p class="muted eb-sub">Students scoring 0% - 33%, 33% - 66% and 66% - 100%.</p>
            <div class="eb-donut-wrap">
                <svg id="ebDonut" viewBox="0 0 200 200" role="img" aria-label="Percentage distribution donut chart"></svg>
                <div class="eb-centre"><strong id="ebPct">-</strong><span id="ebBand">Your percentage</span></div>
            </div>
            <ul class="eb-legend" id="ebBandLegend"></ul>
        </article>
        <article class="eb-card">
            <h3>Marks distribution</h3>
            <p class="muted eb-sub">Marks at each percentile, like EvalBee. Your point is marked in orange.</p>
            <div id="ebLine" class="eb-line"></div>
            <ul class="eb-legend eb-legend-row">
                <li><i class="eb-swatch"></i>Class marks by percentile</li>
                <li><i class="eb-swatch eb-swatch-you"></i>You - <span id="ebYou">-</span></li>
            </ul>
        </article>
    </div>
    <div class="table-wrap eb-table-wrap">
        <table class="eb-table">
            <thead><tr><th>Scope</th><th>Obtained Marks</th><th>Percentage</th><th>Percentile</th><th>Grade</th><th>Rank</th></tr></thead>
            <tbody>
            @foreach($ebRows as $row)
                <tr data-eb-row="{{ $row['key'] }}"><th scope="row">{{ $row['label'] }}</th><td>{{ $row['marksLabel'] }}</td><td>{{ $row['pctLabel'] }}</td><td>{{ $row['percentileLabel'] }}</td><td><span class="eb-grade">{{ $row['grade'] }}</span></td><td>{{ $row['rank'] }} of {{ $row['n'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="muted eb-note" id="ebNote"></p>
    <p class="muted eb-note">Percentile is the share of students scoring at or below you, as in EvalBee. Rank is dense ranking: tied students share a rank and the next rank follows. Grades: A+ 90%+, A 80%+, B 70%+, C 60%+, D 50%+, E 33%+, F below 33%.</p>
</section>
<style>
.eb{margin-top:18px;background:linear-gradient(135deg,rgba(138,108,255,.20),rgba(41,169,200,.12) 55%,rgba(255,255,255,.05));border:1px solid var(--line);border-radius:22px;padding:22px;backdrop-filter:blur(16px) saturate(145%);-webkit-backdrop-filter:blur(16px) saturate(145%);box-shadow:0 18px 45px rgba(20,12,60,.18);color:var(--ink)}
.eb-head{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;flex-wrap:wrap}
.eb-eyebrow{color:var(--accent);text-transform:uppercase;letter-spacing:.14em;font-size:12px;font-weight:800;margin:0 0 6px}
.eb h2{margin:0 0 6px}.eb h3{margin:0 0 4px}
.eb-picker{display:grid;gap:6px;font-weight:700}
.eb-picker select{background:linear-gradient(135deg,rgba(97,66,191,.88),rgba(56,40,120,.82));color:#fff;border:1px solid rgba(255,255,255,.28);border-radius:12px;padding:10px 14px;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);font:inherit;cursor:pointer;box-shadow:0 10px 24px rgba(56,40,120,.28)}
.eb-picker option{background:#fff;color:#221945}
.eb-grid{display:grid;grid-template-columns:minmax(260px,360px) 1fr;gap:16px;margin-top:18px}
.eb-card{background:linear-gradient(150deg,rgba(255,255,255,.14),rgba(255,255,255,.04));border:1px solid var(--line);border-radius:18px;padding:18px;backdrop-filter:blur(14px) saturate(140%);-webkit-backdrop-filter:blur(14px) saturate(140%);box-shadow:inset 0 1px 0 rgba(255,255,255,.22)}
.eb-sub{margin:0 0 12px;font-size:14px}
.eb-donut-wrap{position:relative;width:min(230px,80vw);margin:4px auto}
#ebDonut{width:100%;height:auto;display:block;filter:drop-shadow(0 10px 18px rgba(20,12,60,.22))}
.eb-centre{position:absolute;inset:0;display:grid;place-content:center;text-align:center;pointer-events:none}
.eb-centre strong{font-size:34px;line-height:1}
.eb-centre span{color:var(--muted);font-size:13px;max-width:120px}
.eb-legend{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:8px}
.eb-legend li{display:flex;align-items:center;gap:9px;padding:8px 10px;border:1px solid transparent;border-radius:12px}
.eb-legend li.is-you{background:rgba(138,108,255,.16);border-color:var(--line);font-weight:700}
.eb-count{margin-left:auto;color:var(--muted);white-space:nowrap}
.eb-dot{width:12px;height:12px;border-radius:50%;flex:0 0 auto;box-shadow:inset 0 1px 2px rgba(255,255,255,.55)}
.eb-line svg{width:100%;height:auto;display:block}
.eb-legend-row{display:flex;flex-wrap:wrap;gap:8px 18px}
.eb-legend-row li{padding:0}
.eb-swatch{width:22px;height:0;border-top:3px solid #29a9c8;border-radius:99px;flex:0 0 auto}
.eb-swatch-you{border-top-color:#e77e25}
.eb-table-wrap{margin-top:16px}
.eb-table{width:100%;border-collapse:collapse}
.eb-table th,.eb-table td{padding:11px 12px;text-align:left;border-bottom:1px solid var(--line);white-space:nowrap}
.eb-table thead th{color:var(--muted);text-transform:uppercase;font-size:12px;letter-spacing:.08em}
.eb-table tr.is-selected{background:linear-gradient(90deg,rgba(138,108,255,.22),rgba(41,169,200,.14))}
.eb-grade{display:inline-grid;place-items:center;min-width:38px;padding:4px 9px;border-radius:999px;background:linear-gradient(135deg,rgba(97,66,191,.92),rgba(41,169,200,.78));color:#fff;font-weight:800}
.eb-note{font-size:13px;margin:12px 0 0}
@media(max-width:860px){.eb-grid{grid-template-columns:1fr}.eb{padding:16px}}
@media print{.eb-picker{display:none}}
</style>
<script>
(function () {
    var rows = {!! json_encode($ebRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
    var colours = ['#f0526b', '#f0a13c', '#25b99a'];
    var bandNames = ['0% - 33% band', '33% - 66% band', '66% - 100% band'];
    var select = document.getElementById('ebScope');
    if (!select) { return; }
    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }
    function render(key) {
        var d = rows.find(function (row) { return row.key === key; }) || rows[0];
        if (!d) { return; }
        document.getElementById('ebPct').textContent = d.pctLabel;
        document.getElementById('ebBand').textContent = 'You - ' + bandNames[d.ownBand];
        document.getElementById('ebYou').textContent = d.marksLabel + ' - ' + d.percentileLabel + ' percentile';
        var radius = 78;
        var circumference = 2 * Math.PI * radius;
        var offset = 0;
        var parts = '<circle cx="100" cy="100" r="' + radius + '" fill="none" stroke="rgba(127,140,170,.25)" stroke-width="26"/>';
        d.bands.forEach(function (band, index) {
            var length = band.share / 100 * circumference;
            if (length > 0) {
                var shown = Math.max(length - 3, 1);
                parts += '<circle cx="100" cy="100" r="' + radius + '" fill="none" stroke="' + colours[index] + '" stroke-opacity=".88" stroke-width="26" stroke-dasharray="' + shown + ' ' + (circumference - shown) + '" stroke-dashoffset="' + (-offset) + '" transform="rotate(-90 100 100)"><title>' + esc(band.label) + ': ' + band.count + ' students (' + band.share + '%)</title></circle>';
            }
            offset += length;
        });
        document.getElementById('ebDonut').innerHTML = parts;
        document.getElementById('ebBandLegend').innerHTML = d.bands.map(function (band, index) {
            return '<li class="' + (index === d.ownBand ? 'is-you' : '') + '"><span class="eb-dot" style="background:' + colours[index] + '"></span>' + esc(band.label) + (index === d.ownBand ? ' - You' : '') + '<span class="eb-count">' + band.count + ' students - ' + band.share + '%</span></li>';
        }).join('');
        var W = 680, H = 320, L = 52, R = 24, T = 28, B = 48;
        var innerW = W - L - R;
        var innerH = H - T - B;
        var marks = d.points.map(function (point) { return point.marks; });
        var yMax = Math.ceil(Math.max.apply(null, marks.concat([d.marks, 10])) / 10) * 10;
        var yMin = Math.floor(Math.min.apply(null, marks.concat([0])) / 10) * 10;
        if (yMax <= yMin) { yMax = yMin + 10; }
        function x(percentile) { return L + innerW * percentile / 100; }
        function y(value) { return T + innerH - ((value - yMin) / (yMax - yMin)) * innerH; }
        var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Marks distribution by percentile for ' + esc(d.label) + '">';
        svg += '<defs><linearGradient id="ebFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#29a9c8" stop-opacity=".38"/><stop offset="1" stop-color="#8a6cff" stop-opacity=".05"/></linearGradient></defs>';
        [0, 0.25, 0.5, 0.75, 1].forEach(function (fraction) {
            var yy = T + innerH * fraction;
            var value = Math.round(yMax - (yMax - yMin) * fraction);
            svg += '<line x1="' + L + '" y1="' + yy + '" x2="' + (W - R) + '" y2="' + yy + '" stroke="currentColor" stroke-opacity=".14"/>';
            svg += '<text x="' + (L - 8) + '" y="' + (yy + 4) + '" text-anchor="end" font-size="11" fill="currentColor" opacity=".65">' + value + '</text>';
        });
        [0, 25, 50, 75, 100].forEach(function (percentile) {
            svg += '<text x="' + x(percentile) + '" y="' + (H - 26) + '" text-anchor="middle" font-size="11" fill="currentColor" opacity=".7">' + percentile + '</text>';
        });
        var points = d.points.map(function (point) { return x(point.percentile) + ',' + y(point.marks); }).join(' ');
        svg += '<polygon points="' + L + ',' + (T + innerH) + ' ' + points + ' ' + (W - R) + ',' + (T + innerH) + '" fill="url(#ebFill)"/>';
        svg += '<polyline points="' + points + '" fill="none" stroke="#29a9c8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>';
        d.points.forEach(function (point) {
            svg += '<circle cx="' + x(point.percentile) + '" cy="' + y(point.marks) + '" r="3.5" fill="#29a9c8" stroke="rgba(255,255,255,.8)" stroke-width="1.2"><title>' + point.percentile + ' percentile - ' + point.marks + ' marks</title></circle>';
        });
        var youX = x(d.percentile);
        svg += '<line x1="' + youX + '" y1="' + T + '" x2="' + youX + '" y2="' + (T + innerH) + '" stroke="#e77e25" stroke-width="2.5" stroke-dasharray="5 5"/>';
        svg += '<circle cx="' + youX + '" cy="' + y(d.marks) + '" r="6" fill="#e77e25" stroke="rgba(255,255,255,.85)" stroke-width="2"><title>You: ' + esc(d.marksLabel) + ' - ' + d.percentileLabel + ' percentile - rank ' + d.rank + ' of ' + d.n + '</title></circle>';
        var labelX = Math.min(Math.max(youX, 64), W - R - 34);
        svg += '<text x="' + labelX + '" y="' + (T - 8) + '" text-anchor="middle" font-size="12" font-weight="700" fill="#e77e25">You</text>';
        svg += '<text x="' + L + '" y="' + (H - 4) + '" font-size="11" fill="currentColor" opacity=".65">Marks</text>';
        svg += '<text x="' + (W - R) + '" y="' + (H - 4) + '" text-anchor="end" font-size="11" fill="currentColor" opacity=".65">Percentile</text></svg>';
        document.getElementById('ebLine').innerHTML = svg;
        document.querySelectorAll('[data-eb-row]').forEach(function (row) {
            row.classList.toggle('is-selected', row.getAttribute('data-eb-row') === d.key);
        });
        document.getElementById('ebNote').textContent = d.label + ': ' + d.marksLabel + ' marks (' + d.pctLabel + '), ' + d.percentileLabel + ' percentile, grade ' + d.grade + ', rank ' + d.rank + ' of ' + d.n + ' students.';
    }
    select.addEventListener('change', function () { render(select.value); });
    render(select.value || 'overall');
})();
</script>
