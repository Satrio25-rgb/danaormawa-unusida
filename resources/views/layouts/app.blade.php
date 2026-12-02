<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => $title ?? 'DanaOrmawa UNUSIDA Workspace'])
</head>
<body class="bg-canvas text-slate-900 antialiased min-h-screen flex flex-col">
    {{-- Top Floating Navigation Bar (Single Source of Navigation) --}}
    <x-navbar :pageTitle="$pageTitle ?? 'DanaOrmawa UNUSIDA'" />

    {{-- Main Workspace Canvas --}}
    <main class="flex-1 pt-6 pb-12 px-4 md:px-6">
        <div class="w-full max-w-7xl mx-auto">
            <x-alert />
            @yield('content')
        </div>
    </main>

    <script>
        function toggleMobileNav() {
            const menu = document.getElementById('mobile-nav-menu');
            if (menu) menu.classList.toggle('hidden');
        }

        function toggleProfileMenu() {
            const menu = document.getElementById('profile-dropdown');
            if (menu) menu.classList.toggle('hidden');
        }

        function toggleQuickSearch() {
            const modal = document.getElementById('quick-search-modal');
            if (!modal) return;
            modal.classList.toggle('hidden');
            if (!modal.classList.contains('hidden')) {
                setTimeout(() => document.getElementById('quick-search-input')?.focus(), 50);
            }
        }

        document.addEventListener('click', (e) => {
            const profileMenu = document.getElementById('profile-dropdown');
            if (profileMenu && !profileMenu.classList.contains('hidden')) {
                if (!e.target.closest('#profile-dropdown') && !e.target.closest('button[onclick="toggleProfileMenu()"]')) {
                    profileMenu.classList.add('hidden');
                }
            }

            const mobileNav = document.getElementById('mobile-nav-menu');
            if (mobileNav && !mobileNav.classList.contains('hidden')) {
                if (!e.target.closest('#mobile-nav-menu') && !e.target.closest('button[onclick="toggleMobileNav()"]')) {
                    mobileNav.classList.add('hidden');
                }
            }
        });

        function openChangePasswordModal() {
            document.getElementById('profile-dropdown')?.classList.add('hidden');
            document.getElementById('change-password-modal')?.classList.remove('hidden');
        }

        function closeChangePasswordModal() {
            document.getElementById('change-password-modal')?.classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.getElementById('quick-search-modal')?.classList.add('hidden');
                document.getElementById('profile-dropdown')?.classList.add('hidden');
                document.getElementById('mobile-nav-menu')?.classList.add('hidden');
                document.getElementById('change-password-modal')?.classList.add('hidden');
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
