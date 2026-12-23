<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="neutral">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Configuración') · SAFEAPP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="settings-layout page-layout layout" data-height="fill" data-content-width="1200" @hasSection('settings-index') data-settings-index="true" @endif>
        <div class="page-layout__inner">
            <div class="page-layout__middle">
                <aside class="layout-panel settings-layout__panel" role="navigation" aria-label="Configuración">
                    @include('partials.settings-nav')
                </aside>
                <div class="page-layout__content-slot">
                    <main id="settings-content" class="layout-content settings-layout__content" data-padding="4">
                        @unless ($__env->hasSection('settings-index'))
                            <div class="settings-mobile-toolbar" role="toolbar" aria-label="Volver a Configuración — @yield('title')">
                                <x-ui.button href="{{ route('configuracion.index') }}" variant="ghost" size="sm" :icon-only="true" aria-label="Volver a Configuración">
                                    <x-slot:icon><x-ui.icon name="arrow-left" size="sm" /></x-slot:icon>
                                </x-ui.button>
                                <x-ui.heading level="2">@yield('title')</x-ui.heading>
                            </div>
                        @endunless

                        @include('partials.avisos')

                        @yield('content')
                    </main>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
