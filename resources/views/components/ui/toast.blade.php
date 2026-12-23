@props([
    'type' => 'info',
])

@php($isError = $type === 'error')

<div class="toast-wrapper" data-toast-wrapper>
    <div class="toast-wrapper__inner">
        <div
            class="toast"
            data-type="{{ $type }}"
            role="{{ $isError ? 'alert' : 'status' }}"
            aria-live="{{ $isError ? 'assertive' : 'polite' }}"
            aria-atomic="true"
        >
            <div class="toast__inner">
                <div class="toast__content">{{ $slot }}</div>
                <div class="toast__end">
                    <x-ui.icon-button label="Cerrar notificación" variant="ghost" size="sm" data-toast-dismiss>
                        <x-ui.icon name="x-mark" size="sm" />
                    </x-ui.icon-button>
                </div>
            </div>
        </div>
    </div>
</div>
