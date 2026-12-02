<div class="fixed bottom-20 end-4 z-30 flex max-w-xs flex-col items-end gap-2 lg:bottom-6" wire:ignore>
    <button
        id="latafa-pwa-install"
        type="button"
        hidden
        class="rounded-xl bg-primary-600 px-4 py-3 text-sm font-medium text-white shadow-lg"
        onclick="window.latafaInstallAdminPwa()"
    >
        Install app
    </button>
    <div id="latafa-pwa-ios-tip" hidden class="rounded-xl border border-gray-200 bg-white p-3 text-xs text-gray-700 shadow-lg dark:border-white/10 dark:bg-gray-900 dark:text-gray-200">
        <p class="font-medium">Add to Home Screen</p>
        <p class="mt-1">On iPhone/iPad: tap Share, then “Add to Home Screen”.</p>
        <button type="button" class="mt-2 text-primary-600" onclick="window.latafaDismissAdminPwa()">Dismiss</button>
    </div>
</div>
