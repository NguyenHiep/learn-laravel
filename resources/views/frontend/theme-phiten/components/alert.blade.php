@if(!empty(session('message')) && !empty(session('status')))
<script type="module">
  showNotificationMessage({
    status: @json((string) session('status')),
    message: @json((string) session('message'))
  })
</script>
@endif
