@extends('manage.master')
@section('title', 'Cập nhật vai trò')
@section('content')
  <div class="page-content-wrapper">
    <!-- BEGIN CONTENT BODY -->
    <div class="page-content">
      <!-- BEGIN PAGE HEADER-->

      <!-- BEGIN PAGE BAR -->
      <div class="page-bar">
        <ul class="page-breadcrumb">
          <li>
            <a href="{{route('manage.roles.index')}}">{{__('static.sidebars.manage.customers.roles')}}</a>
            <i class="fa fa-circle"></i>
          </li>
          <li>
            <span>Cập nhật vai trò</span>
          </li>
        </ul>
      </div>
      <!-- END PAGE BAR -->
      <!-- BEGIN PAGE TITLE-->
      <h3 class="page-title"> Cập nhật vai trò </h3>
      <!-- END PAGE TITLE-->

      <div class="row">
        <div class="col-md-12">
        {!! html()->modelForm($role, 'PATCH', action(...['Manage\RolesController@update', $role->id]))->acceptsFiles()->attributes(['class' => 'form-horizontal'])->open() !!}

        <!-- BEGIN VALIDATION STATES-->
          <div class="portlet light portlet-fit portlet-form bordered">
            <div class="portlet-title">
              <div class="caption">
                <i class="icon-user font-dark"></i>
                <span class="caption-subject font-dark sbold uppercase">Nhập thông tin vai trò</span>
              </div>
              <div class="actions">
                <a href="{{ route('manage.roles.index') }}" class="btn default">{{__('common.buttons.cancel')}}</a>
                <button type="submit" name="submit" class="btn green"
                        id="submit_form">{{__('common.buttons.save')}}</button>
              </div>
            </div>

            <div class="portlet-body">
              <div class="form-body">
                <div class="row">
                  <div class="col-md-12">
                    @php $key = 'name'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif">
                      <label class="control-label col-md-2">{{__('common.roles.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-10">
                        {!! html()->text($key, old($key,$role->{$key}))->attributes(['class' => 'form-control', 'data-required' => '1','placeholder' => __('common.roles.'.$key.'_placeholder')]) !!}
                        @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                      </div>
                    </div>
                    @php $key = 'permission'; @endphp
                    <div class="form-group">
                      <label class="control-label col-md-2">{{__('common.roles.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-10">
                        @foreach($permission as $value)
                          <label class="col-md-3 mt-checkbox mt-checkbox-outline">{{ html()->checkbox('permission[]', false, $value->id)->checked(session()->hasOldInput() ? in_array((string) $value->id, array_map('strval', (array) old('permission', [])), true) : (in_array($value->id, $rolePermissions) ? true : false)) }}{{ $value->name }}</label>
                        @endforeach
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="form-actions">
                <div class="row">
                  <div class="col-md-offset-3 col-md-9">
                    <button type="submit" class="btn green">{{__('common.buttons.save')}}</button>
                    <a href="{{ route('manage.roles.index') }}" class="btn default">{{__('common.buttons.cancel')}}</a>
                  </div>
                </div>
              </div>
            </div>
            <!-- END VALIDATION STATES-->
          </div>
          {!! html()->closeModelForm() !!}
        </div>
      </div>
    </div>
    <!-- END CONTENT BODY -->
  </div>

@endsection
@section('styles')
  @parent
  <!-- BEGIN PAGE LEVEL PLUGINS -->
  <link href="{{ asset('/manages/assets/global/plugins/select2/css/select2.min.css') }}" rel="stylesheet"
        type="text/css"/>
  <link href="{{ asset('/manages/assets/global/plugins/select2/css/select2-bootstrap.min.css') }}" rel="stylesheet"
        type="text/css"/>
  <link href="{{ asset('/manages/assets/global/plugins/bootstrap-fileinput/bootstrap-fileinput.css') }}"
        rel="stylesheet" type="text/css"/>
  <!-- END PAGE LEVEL PLUGINS -->
@stop
@section('scripts')
  @parent
  <!-- BEGIN PAGE LEVEL SCRIPTS -->
  <script defer src=" {{ asset('/manages/assets/global/plugins/select2/js/select2.full.min.js') }}"
          type="text/javascript"></script>

  <script defer src="{{ asset('/manages/assets/global/plugins/bootstrap-fileinput/bootstrap-fileinput.js') }}"
          type="text/javascript"></script>
  <!-- END PAGE LEVEL SCRIPTS -->
@stop