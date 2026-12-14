@extends('layouts.workspace')
@section('title', 'Yearly Teacher Timetable')
@section('content')
@include('jee.style')
<style>
.yt{background:#fff;color:#172033;border-radius:16px;padding:1rem;margin:1rem 0;overflow:auto}
.yt table{border-collapse:collapse;min-width:1100px}.yt th,.yt td{border:1px solid #cbd5e1;padding:.35rem;text-align:center}
.yt th{background:#312e81;color:#fff}.yt td.rowlabel{font-weight:800;background:#eef2ff;text-align:left}
.yt .free{background:#dcfce7}.yt .busy{background:#fee2e2}.yt .invigilation{background:#fef3c7}
.cellbtn{width:100%;min-height:2.6rem;color:#172033;border:1px solid #cbd5e1;background:transparent}
</style>
<div class="jee-surface">
 <div class="jee-hero"><h1>📅 Yearly Teacher Timetable</h1>
 <p>School-fixed for one year · Prime 6–10 classes use only FREE periods ·
 {{ $canEdit ? 'You can edit' : 'View only' }}</p></div>
 @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
 @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></section>@endif
 <p><a class="button" href="{{ route('tenant.schedule.index',$tenant) }}">🗓 Daily Schedule</a>
 @foreach($weekdays as $wd=>$name)
  <a class="button" href="{{ route('tenant.schedule.yearly',[$tenant,'weekday'=>$wd]) }}"
     {{ $wd===$weekday ? 'aria-current=page' : '' }}>{{ $name }}</a>
 @endforeach
 <a class="button" href="{{ route('tenant.schedule.yearly.download',$tenant) }}">⬇ Excel template / export</a></p>

 <div class="yt"><h2>{{ $weekdays[$weekday] }}</h2>
 <table><thead><tr><th>Teacher</th>
 @foreach($periods as $key=>$p)<th>{{ $p[0] }}<br><small>{{ $p[1] }}</small></th>@endforeach</tr></thead>
 <tbody>
 @foreach($allStaff as $s)
  <tr><td class="rowlabel">{{ $s->emp_id }} {{ $s->name }}<br><small>{{ $s->department }}</small></td>
  @foreach($periods as $key=>$p)
   @php $row = $map[$s->id][$key] ?? null; $status = $row->status ?? 'free'; @endphp
   <td class="{{ $status }}">
   @if($canEdit && $p[2])
    <button type="button" class="cellbtn" data-cell
      data-staff="{{ $s->id }}" data-name="{{ $s->name }}" data-period="{{ $key }}"
      data-period-label="{{ $p[0] }} {{ $p[1] }}" data-status="{{ $status }}"
      data-label="{{ $row->label ?? '' }}">
      {{ $status==='free' ? 'FREE' : strtoupper($status).($row->label ? ' '.$row->label : '') }}</button>
   @else
    {{ $status==='free' ? 'FREE' : strtoupper($status).($row->label ? ' '.$row->label : '') }}
   @endif
   </td>
  @endforeach</tr>
 @endforeach
 </tbody></table></div>

 @if($canEdit)
 <section class="panel" id="cell-editor" hidden><h2>Edit yearly cell</h2>
  <form method="post" action="{{ route('tenant.schedule.yearly.cell',$tenant) }}">
   @csrf <input type="hidden" name="weekday" value="{{ $weekday }}">
   <input type="hidden" name="staff_member_id" id="ce-staff">
   <input type="hidden" name="period_key" id="ce-period">
   <p id="ce-title"></p>
   <label>Status <select name="status" id="ce-status">
     <option value="free">Free</option><option value="busy">Busy class</option>
     <option value="invigilation">Invigilation</option></select></label>
   <label>Class / label <input name="label" id="ce-label" placeholder="e.g. 10F"></label>
   <button type="submit">Save cell</button>
  </form></section>

 <section class="panel"><h2>📋 Copy this day to other days</h2>
  <form method="post" action="{{ route('tenant.schedule.yearly.copy-day',$tenant) }}">
   @csrf <input type="hidden" name="from_weekday" value="{{ $weekday }}">
   @foreach($weekdays as $wd=>$name)
   @if($wd!==$weekday)
    <label><input type="checkbox" name="to_weekdays[]" value="{{ $wd }}"> {{ $name }}</label>
   @endif
   @endforeach
   <button type="submit">Copy {{ $weekdays[$weekday] }} to selected</button>
  </form></section>

 <section class="panel"><h2>⬆ Import yearly timetable Excel / CSV</h2>
  <p><small>Download template, fill FREE / BUSY: 10F / INVIGILATION / class label, upload.
  One row per teacher per weekday.</small></p>
  <form method="post" enctype="multipart/form-data" action="{{ route('tenant.schedule.yearly.upload',$tenant) }}">
   @csrf <input type="file" name="file" accept=".xlsx,.csv" required>
   <button type="submit">Upload &amp; apply</button>
  </form></section>
 <script>
 document.querySelectorAll('[data-cell]').forEach(el=>el.onclick=()=>{
   document.getElementById('cell-editor').hidden=false;
   document.getElementById('ce-staff').value=el.dataset.staff;
   document.getElementById('ce-period').value=el.dataset.period;
   document.getElementById('ce-status').value=el.dataset.status;
   document.getElementById('ce-label').value=el.dataset.label||'';
   document.getElementById('ce-title').textContent=el.dataset.name+' · {{ $weekdays[$weekday] }} · Period '+el.dataset.periodLabel;
   document.getElementById('cell-editor').scrollIntoView({behavior:'smooth'});
 });
 </script>
 @endif
</div>
@endsection
