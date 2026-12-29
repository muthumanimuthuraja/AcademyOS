@extends('layouts.workspace')
@section('title', 'My profile')
@section('content')
<h1>My profile</h1>
<p><a class="button" href="{{ route('student.results.index') }}">📈 Academic Progress — My Results & Attendance</a></p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section>
    @if($profile?->photo_mime)
        <img src="{{ route('student.profile.photo') }}" alt="Your current profile photo" width="100" height="100" style="object-fit:cover;border-radius:16px">
    @endif
    <form method="post" action="{{ route('student.profile.update') }}" enctype="multipart/form-data">
        @csrf
        <label for="preferred_name">Preferred name</label><input id="preferred_name" name="preferred_name" maxlength="100" value="{{ old('preferred_name', $profile?->preferred_name) }}">
        <label for="date_of_birth">Date of birth</label><input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth) }}">
        <label for="contact_phone">Contact phone</label><input id="contact_phone" type="tel" name="contact_phone" maxlength="30" value="{{ old('contact_phone', $profile?->contact_phone) }}">
        <label for="photo">Profile photo</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        <p>JPEG, PNG or WebP, up to 512 KB and 1600 × 1600 pixels.</p>
        @if($profile?->photo_mime)<label><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>@endif
        <div class="actions"><button>Save profile</button></div>
    </form>
</section>
@endsection


