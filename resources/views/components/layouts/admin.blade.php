@props([
    'title' => 'Dashboard',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <x-head-meta :title="$title" />
</head>
<body class="h-full antialiased text-slate-800 bg-slate-50 selection:bg-[#00B7FF]/20 selection:text-[#00B7FF]">
    <div
        x-data="{
            sidebarOpen: false,
            init() {
                // Mobile auto-close on resize
                window.addEventListener('resize', () => {
                    if (window.innerWidth >= 1024) this.sidebarOpen = false;
                });
            }
        }"
        class="min-h-screen flex"
    >
        <!-- Mobile Sidebar Overlay Backdrop -->
        <div
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 lg:hidden"
            x-cloak
        ></div>

        <!-- Sidebar -->
        <x-sidebar />

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 lg:pl-72 transition-all duration-300">
            <!-- Topbar -->
            <x-topbar />

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>

            <!-- Copyright Footer -->
            <footer class="mt-auto border-t border-slate-200/80 bg-white/70 px-4 sm:px-6 py-4">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                    <p class="flex items-center gap-1.5">
                        <span>&copy; {{ date('Y') }}</span>
                        <a
                            href="{{ $branding->vendor_url ?: ($website->site_url ?: 'https://madtech.my.id') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-bold bg-gradient-to-r from-[#00B7FF] to-[#FF8383] bg-clip-text text-transparent hover:opacity-80 transition-opacity"
                        >
                            {{ $branding->copyright_text ?: ($branding->vendor_name ?: ($website->copyright_text ?: ($website->organization_name ?: 'Tech Journey Mad People'))) }}
                        </a>
                        <span>- All rights reserved.</span>
                    </p>
                    <p class="text-slate-400 text-[11px]">
                        {{ $branding->app_name ?: 'Admin Panel' }} &bull; Laravel v{{ Illuminate\Foundation\Application::VERSION }}
                    </p>
                </div>
            </footer>
        </div>
    </div>

    <!-- Global Toast / Notifications -->
    <x-toast />

    <!-- Global Reusable Confirmation & Alert Modal -->
    <x-confirm-modal />
</body>
</html>
