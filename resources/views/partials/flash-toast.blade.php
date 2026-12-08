@if (session()->has('success') || session()->has('error') || session()->has('warning') || session()->has('info'))
    <script>
        $(function() {
            toastr.options = {
                closeButton: true,
                progressBar: true,
                newestOnTop: true,
                preventDuplicates: true,
                positionClass: 'toast-top-right',
                timeOut: 4000,
            };

            @foreach (['success', 'error', 'warning', 'info'] as $type)
                @if (session()->has($type))
                    toastr.{{ $type }}(@json(session($type)));
                @endif
            @endforeach
        });
    </script>
@endif
