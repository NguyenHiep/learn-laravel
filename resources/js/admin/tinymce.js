export const editorConfig = {
  path_absolute: '/',
  selector: '.tinymce_editor',
  theme: 'modern',
  height: 250,
  language: 'vi_VN',
  branding: false,
  plugins: [
    'advlist autolink lists link image charmap print preview hr anchor pagebreak',
    'searchreplace wordcount visualblocks visualchars code fullscreen',
    'insertdatetime media nonbreaking save table contextmenu directionality',
    'emoticons template paste textcolor colorpicker textpattern'
  ],
  toolbar: 'insertfile undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media',
  relative_urls: false,
  file_browser_callback (fieldName, url, type) {
    const x = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth
    const y = window.innerHeight || document.documentElement.clientHeight || document.body.clientHeight
    const cmsURL = `${editorConfig.path_absolute}manage/filemanager?field_name=${fieldName}&type=${type === 'image' ? 'Images' : 'Files'}`

    window.tinyMCE.activeEditor.windowManager.open({
      file: cmsURL,
      title: 'Filemanager',
      width: x * 0.8,
      height: y * 0.8,
      resizable: 'no',
      close_previous: 'no'
    })
  }
}
