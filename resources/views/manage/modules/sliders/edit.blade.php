@extends('manage.master')
@section('title', 'Cập nhật slider')
@section('content')
  <div class="page-content-wrapper">
    <!-- BEGIN CONTENT BODY -->
    <div class="page-content">
      <div class="page-bar">
        <ul class="page-breadcrumb">
          <li>
            <a href="{{route('manage.sliders.index')}}">Slider</a>
            <i class="fa fa-circle"></i>
          </li>
          <li><span>Cập nhật slider</span></li>
        </ul>
      </div>
      <!-- BEGIN PAGE TITLE-->
      <h3 class="page-title">Cập nhật slider </h3>
      <!-- END PAGE TITLE-->

      <div class="row">
        <div class="col-md-12">
        {!! html()->modelForm($record, 'PATCH', action(...['Manage\SlidersController@update',$record->id]))->acceptsFiles()->attributes(['class' => 'form-horizontal'])->open() !!}
        <!-- BEGIN VALIDATION STATES-->
          <div class="portlet light portlet-fit portlet-form bordered">
            <div class="portlet-title">
              <div class="caption">
                <i class="icon-settings font-dark"></i>
                <span class="caption-subject font-dark sbold uppercase">Cập nhật slider</span>
              </div>
              <div class="actions">
                <a href="{{ route('manage.sliders.index') }}" class="btn default">{{__('common.buttons.cancel')}}</a>
                <button type="submit" name="submit" class="btn green" id="submit_form">{{__('common.buttons.save')}}</button>
              </div>
            </div>

            <div class="portlet-body">
              <div class="form-body">
                <div class="row">
                  <div class="col-md-8">
                    @php $key = 'slider_img'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif  last">
                      <label class="control-label col-md-3">{{__('common.sliders.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-9">
                        <div class="fileinput fileinput-new" data-provides="fileinput">
                          <div class="fileinput-new thumbnail" style="width: 200px; height: 150px;">
                            @php
                              $img_url =  (!empty($record->{$key})) ? Storage::url($record->{$key}) : 'http://www.placehold.it/200x150/EFEFEF/AAAAAA';
                              echo '<img src="'.$img_url.'" alt="product" />';
                            @endphp
                          </div>
                          <div class="fileinput-preview fileinput-exists thumbnail" style="max-width: 200px; max-height: 150px;"> </div>
                          <div>
                            <span class="btn default btn-file">
                              <span class="fileinput-new"> Chọn hình ảnh </span>
                              <span class="fileinput-exists"> Ảnh khác </span>
                              {{ html()->file($key) }}</span>

                            <a href="javascript:;" class="btn red fileinput-exists" data-dismiss="fileinput"> Gỡ bỏ </a>
                          </div>
                        </div>
                        @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                      </div>
                    </div>

                    @php $key = 'slider_title'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif">
                      <label class="control-label col-md-3">{{__('common.sliders.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-9">
                        {!! html()->text($key, old($key, $record->{$key}))->attributes(['class' => 'form-control', 'data-required' => '1','placeholder' => __('common.sliders.'.$key.'_placeholder')]) !!}
                        @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                      </div>
                    </div>
                    @php $key='slider_content'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif">
                      <label class="col-md-3 control-label">{{__('common.sliders.'.$key.'')}}</label>
                      <div class="col-md-9">
                        {!! html_textarea($key, old($key, $record->{$key}))->attributes(['class' => 'form-control', 'rows' => '2', 'placeholder' => __('common.sliders.'.$key.'_placeholder') ]) !!}
                        @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                      </div>
                    </div>
                    @php $key = 'slider_url'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif">
                      <label class="control-label col-md-3">{{__('common.sliders.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-9">
                        {!! html()->text($key, old($key, $record->{$key}))->attributes(['class' => 'form-control', 'data-required' => '1','placeholder' => __('common.sliders.'.$key.'_placeholder')]) !!}
                        @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                      </div>
                    </div>
                    @php $key = 'slider_target'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif">
                      <label class="control-label col-md-3">{{__('common.sliders.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-9">
                        @if(!empty(__('selector.target')))
                          {!! html()->select($key, __('selector.target'), old($key, $record->{$key}))->attributes(['class' => 'form-control select2me']) !!}
                        @endif
                        @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                      </div>
                    </div>
                    @php $key = 'slider_status'; @endphp
                    <div class="form-group @if ($errors->has($key)) has-error  @endif">
                      <label class="control-label col-md-3">{{__('common.sliders.'.$key.'')}}
                        <span class="required"> * </span>
                      </label>
                      <div class="col-md-9">
                        <div class="radio-list">
                          @if(!empty(__('selector.status')))
                            @foreach(__('selector.status') as $k =>$val)
                              <label> {!! html()->radio($key, false, $k)->checked((string) (html()->value($key) ?? (true ? $k : null)) === (string) $k) !!}  {{ $val }} </label>
                            @endforeach
                          @endif
                          @if ($errors->has($key)) <span class="help-block">{{$errors->first($key)}}</span>  @endif
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="form-actions">
                <div class="row">
                  <div class="col-md-offset-3 col-md-9">
                    <button type="submit" class="btn green">{{__('common.buttons.save')}}</button>
                    <a href="{{ route('manage.sliders.index') }}" class="btn default">{{__('common.buttons.cancel')}}</a>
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
