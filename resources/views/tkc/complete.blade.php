@extends('layouts.app')
@section('title', 'Test Complete')
@section('content')
<div class="wrap"><div class="sheet">
  <h1>TEST SUBMITTED SUCCESSFULLY</h1>
  <p class="sub">Your EC155 B1 TKC results have been saved. Sign in to the portal to view the results and download the PDF report if your account has access.</p>
  <p style="margin-top:24px;text-align:center">
    <a class="btn" href="/login">Sign in to view the report</a>
    <a class="btn alt" href="{{ route('tkc.biodata') }}">Next Participant</a>
  </p>
</div></div>
@endsection
