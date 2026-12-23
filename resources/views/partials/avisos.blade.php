@if (session('status') || session('error'))
    <div class="toast-viewport" data-position="bottom-end" aria-label="Notificaciones">
        @if (session('status'))
            <x-ui.toast>{{ session('status') }}</x-ui.toast>
        @endif
        @if (session('error'))
            <x-ui.toast type="error">{{ session('error') }}</x-ui.toast>
        @endif
    </div>
@endif
