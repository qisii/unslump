<div wire:ignore
     x-data="{ show: false, message: '', timer: null }"
     x-on:toast.window="
        message = $event.detail.message;
        show = true;
        clearTimeout(timer);
        timer = setTimeout(() => show = false, 3000);
     "
     x-show="show"
     x-cloak
     x-transition
     role="status"
     class="fixed bottom-6 right-6 z-[60] flex max-w-sm items-center gap-3 rounded-xl bg-charcoal px-5 py-3 text-sm text-white shadow-lg">
    <span class="size-2 shrink-0 rounded-full bg-amberwarm"></span>
    <span x-text="message"></span>
</div>