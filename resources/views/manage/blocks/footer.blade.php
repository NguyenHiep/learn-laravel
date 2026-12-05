
<!-- BEGIN FOOTER -->
<div class="page-footer">
  <div class="page-footer-inner text-center display-block"> 2017 &copy; CMS NguyenHiep - Framework Laravel.</div>
  <div class="scroll-to-top">
    <i class="icon-arrow-up"></i>
  </div>
</div>
<!-- END FOOTER -->
@section('scripts')
<!--[if lt IE 9]>
<script defer src="{{asset('/manages/assets/global/plugins/respond.min.js')}}"></script>
<script defer src="{{asset('/manages/assets/global/plugins/excanvas.min.js')}}"></script>
<![endif]-->
<!-- BEGIN CORE PLUGINS -->
<script defer src="{{ asset('/manages/assets/global/plugins/tinymce/js/tinymce/jquery.tinymce.min.js') }}" type="text/javascript"></script>
<script defer src="{{ asset('/manages/assets/global/plugins/tinymce/js/tinymce/tinymce.min.js') }}" type="text/javascript"></script>
@stack('custom-scripts')
<script type="module">tinymce.init(window.editor_config)</script>
@show

@if(!empty(session('message')) && !empty(session('status')))
  <script type="module">
    show_message({
      status: @json((string) session('status')),
      message: @json(e((string) session('message')))
    })
  </script>
@endif
@include('manage.blocks.errors')
</body>

</html>
