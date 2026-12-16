@extends('skeleton')
@section('sub-content')
    <div class="alert alert-warning text-center">
        <h3>{{trans('admin.auth_msg')}}</h3>
        @if(session('access_denied_details'))
            <p>Compte connecte : {{ session('access_denied_details.user_id') }}</p>
            <p>Page demandee : {{ session('access_denied_details.path') }}</p>
            <p>Permission requise : {{ session('access_denied_details.permission') }}</p>
        @endif
    </div>
@endsection
