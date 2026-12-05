@if(count($errors) > 0)
  @php
    $errorsHtml = '<ul class="list-unstyled">';
    foreach ($errors->all() as $error) {
      $errorsHtml .= '<li>'.e($error).'</li>';
    }
    $errorsHtml .= '</ul>';
  @endphp
  <script type="module">
    show_message({
      status: 'errors',
      message: @json($errorsHtml)
    })
  </script>
@endif
