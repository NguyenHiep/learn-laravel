// Admin (Metronic) layout. Order matches the former public/assets/manage/js/app.js bundle.
// Metronic plugins target the jQuery 1.11 bundled with the theme (as before the Vite migration).
import '@manage/global/plugins/jquery.min.js?classic'
import '@manage/global/plugins/bootstrap/js/bootstrap.min.js?classic'
import '@manage/global/plugins/bootstrap-toastr/toastr.min.js?classic'
import '@manage/global/plugins/js.cookie.min.js?classic'
import '@manage/global/plugins/bootstrap-hover-dropdown/bootstrap-hover-dropdown.min.js?classic'
import '@manage/global/plugins/jquery-slimscroll/jquery.slimscroll.min.js?classic'
import '@manage/global/plugins/jquery.blockui.min.js?classic'
import '@manage/global/plugins/uniform/jquery.uniform.min.js?classic'
import '@manage/global/plugins/bootstrap-switch/js/bootstrap-switch.min.js?classic'
import '@manage/global/scripts/app.min.js?classic'
import '@manage/layouts/layout/scripts/layout.min.js?classic'
import '@manage/layouts/layout/scripts/demo.min.js?classic'
import '@manage/layouts/global/scripts/quick-sidebar.min.js?classic'
import '@manage/js/layouts.js?classic'
import '@manage/js/action.js?classic'
import { configureToastr, showMessage } from './admin/notifications'
import { editorConfig } from './admin/tinymce'

configureToastr(window.toastr)

// Used by legacy page scripts and Blade-rendered flash/error messages.
window.show_message = showMessage
window.editor_config = editorConfig
