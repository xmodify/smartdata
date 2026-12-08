<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0268c7">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SmartData">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <title>@yield('title', 'SmartData | เลือกแอปพลิเคชัน')</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials._bootstrap_fixes')

    <style>
        :root {
            --module-gradient: linear-gradient(135deg, #003d80 0%, #0268c7 55%, #0ea5e9 100%);
        }

        html,
        body {
            overflow-x: clip;
            max-width: 100%;
            -webkit-text-size-adjust: 100%;
        }

        body {
            font-family: 'Sarabun', 'Prompt', 'Nunito', system-ui, -apple-system, sans-serif;
            background:
                radial-gradient(circle at 12% 18%, rgba(14, 165, 233, 0.14) 0%, transparent 42%),
                radial-gradient(circle at 88% 15%, rgba(99, 102, 241, 0.12) 0%, transparent 40%),
                radial-gradient(circle at 50% 90%, rgba(16, 185, 129, 0.09) 0%, transparent 45%),
                #f4f7fb;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            color: #0f172a;
            padding-top: env(safe-area-inset-top);
            padding-left: env(safe-area-inset-left);
            padding-right: env(safe-area-inset-right);
            padding-bottom: env(safe-area-inset-bottom);
            -webkit-tap-highlight-color: transparent;
        }

        .hub-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            width: 100%;
            min-width: 0;
        }

        .hub-footer {
            padding: 0.75rem 0 calc(1rem + env(safe-area-inset-bottom));
            font-size: 0.74rem;
            color: #94a3b8;
        }
    </style>
    @include('layouts.partials._datatables_style')
    @stack('styles')
</head>

<body>
    <main class="hub-main">
        @yield('content')
    </main>

    <footer class="hub-footer text-center">
        <div class="container-lg px-3">
            SmartData Platform &bull; V. 69-12-02
        </div>
    </footer>

    @include('layouts.partials._change_password_modal')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if(session('success'))
                Swal.fire({ icon: 'success', title: 'สำเร็จ', text: @json(session('success')), timer: 2500, showConfirmButton: false });
            @endif
            @if(session('error'))
                Swal.fire({ icon: 'error', title: 'ข้อผิดพลาด', text: @json(session('error')), confirmButtonText: 'ตกลง' });
            @endif
            @if(session('warning'))
                Swal.fire({ icon: 'warning', title: 'แจ้งเตือน', text: @json(session('warning')), confirmButtonText: 'ตกลง' });
            @endif

            document.getElementById('changePasswordForm')?.addEventListener('submit', function (e) {
                e.preventDefault();
                const form = this;
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>กำลังบันทึก...';

                fetch('{{ route('profile.password.update') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(Object.fromEntries(new FormData(form)))
                })
                .then(response => response.json().then(data => ({ status: response.status, data })))
                .then(({ status, data }) => {
                    if (status === 200) {
                        Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: data.message, timer: 2000, showConfirmButton: false })
                            .then(() => {
                                bootstrap.Modal.getInstance(document.getElementById('changePasswordModal'))?.hide();
                                form.reset();
                            });
                    } else {
                        let errorMsg = data.message;
                        if (data.errors) errorMsg = Object.values(data.errors).flat().join('\n');
                        Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: errorMsg });
                    }
                })
                .catch(() => Swal.fire({ icon: 'error', title: 'ข้อผิดพลาดระบบ', text: 'ไม่สามารถดำเนินการได้ในขณะนี้' }))
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            });
        });
    </script>

    @include('layouts.partials._date_thai_js')
    @stack('scripts')
</body>

</html>
