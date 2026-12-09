@extends('exams.layout')
@section('title', 'Edit student')
@section('content')
<p><a href="{{ route('tenant.records.show', [$tenant, $record->id]) }}">← {{ $record->name }} roster</a></p>
<h1>Edit student — {{ $stu->roll }} · {{ $stu->name }}</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
<section>
<form method="post" enctype="multipart/form-data"
      action="{{ route('tenant.records.student.update', [$tenant, $record->id, $stu->id]) }}">
@csrf
<div class="grid">
<div><label for="name">Student name</label>
<input id="name" name="name" required maxlength="120" value="{{ old('name', $stu->name) }}"></div>
<div><label for="roll">Roll number</label>
<input id="roll" name="roll" required maxlength="40" value="{{ old('roll', $stu->roll) }}"></div>
<div><label for="batch">Batch / class</label>
<select id="batch" name="academic_batch_id" required>
@foreach($allBatches as $b)
<option value="{{ $b->id }}" @selected((int) old('academic_batch_id', $stu->academic_batch_id) === (int) $b->id)>{{ $b->name }} · {{ $b->branch_name }}</option>
@endforeach
</select></div>
<div><label for="phone">Phone</label>
<input id="phone" name="phone" maxlength="40" value="{{ old('phone', $stu->phone ?? '') }}"></div>
<div><label for="email">Email</label>
<input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $stu->email ?? '') }}"></div>
<div><label for="preferred">Preferred name</label>
<input id="preferred" name="preferred_name" maxlength="100" value="{{ old('preferred_name', $profile->preferred_name ?? '') }}"></div>
<div><label for="dob">Date of birth</label>
<input id="dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', $profile->date_of_birth ?? '') }}"></div>
<div><label for="contact">Contact phone</label>
<input id="contact" name="contact_phone" maxlength="30" value="{{ old('contact_phone', $profile->contact_phone ?? '') }}"></div>
<div><label for="photo">Profile photo</label>
<input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
@if(!empty($profile->photo_mime))<label><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>@endif
</div>
</div>
<div class="actions"><button>Save student profile</button></div>
</form>
</section>
@endsection
