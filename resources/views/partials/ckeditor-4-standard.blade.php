{{-- CKEditor 4.22.1 standard — same toolbar/config as margarielesalon (services, blogs, settings). --}}
{{-- Add class "richtext-editor" and a unique id to any textarea that should use the editor. --}}
@once
    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    <script>
        (function () {
            var ckConfig = {
                height: 250,
                removeButtons: 'About',
                toolbar: [
                    { name: 'undo', items: ['Undo', 'Redo'] },
                    { name: 'styles', items: ['Format'] },
                    { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'RemoveFormat'] },
                    { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight'] },
                    { name: 'links', items: ['Link', 'Unlink'] },
                    { name: 'insert', items: ['Table', 'HorizontalRule', 'SpecialChar'] },
                    { name: 'tools', items: ['Maximize', 'Source'] }
                ],
                versionCheck: false
            };
            window.seatingCkEditor4Config = ckConfig;

            function initSeatingCkEditors() {
                if (!window.CKEDITOR) {
                    return;
                }
                var nodes = document.querySelectorAll('textarea.richtext-editor');
                for (var i = 0; i < nodes.length; i++) {
                    var el = nodes[i];
                    if (!el.id) {
                        continue;
                    }
                    if (CKEDITOR.instances[el.id]) {
                        continue;
                    }
                    CKEDITOR.replace(el.id, ckConfig);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSeatingCkEditors);
            } else {
                initSeatingCkEditors();
            }
        })();
    </script>
@endonce
