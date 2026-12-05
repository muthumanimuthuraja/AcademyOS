<!doctype html><html lang="en"><head><meta charset="utf-8"><style>
@page{margin:20mm}body{font-family:DejaVu Sans,sans-serif;color:#17213a;margin:0}.frame{border:4px double #493582;padding:28mm 24mm;text-align:center;min-height:110mm}small{color:#52617f;letter-spacing:2px;text-transform:uppercase}h1{font-size:30px;color:#281b5d;margin:14px 0 30px}h2{font-size:27px;margin:18px 0;color:#17213a}p{font-size:16px;line-height:1.8}.details{margin-top:35px;font-size:12px;color:#52617f}.line{border-top:1px solid #9ba8be;margin:22px auto 0;width:220px}
</style></head><body><main class="frame"><small>{{ $tenant->name }}</small><h1>Certificate of Class Completion</h1>
<p>This certifies that</p><h2>{{ $record->name }}</h2>
<p>Roll number {{ $record->roll }} completed <strong>{{ $record->class_name }}</strong><br>during the {{ $record->academic_year }} academic year at {{ $record->branch_name }}.</p>
<p>Completion date: {{ $completion->completed_on }}</p>
<div class="details">Certificate {{ $completion->certificate_number }} · Issued {{ $completion->issued_at }}<div class="line"></div>Issued by {{ $tenant->name }}</div>
</main></body></html>
