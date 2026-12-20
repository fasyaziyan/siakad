<div>
    <x-input label="Password Sekarang" name="oldPassword" type="password" wire:model.live="oldPassword" />
    <x-input label="Password Baru" name="newPassword" type="password" wire:model.live="newPassword" />
    <x-input label="Konfirmasi Password Baru" name="newPasswordConfirmation" type="password" wire:model.live="newPasswordConfirmation" />
    <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
        <button wire:click="changePassword" type="submit" class="btn btn-primary">
            <span wire:loading.remove wire:target="changePassword" class="icon-[lucide--key-round] size-4"></span>
            <span wire:loading wire:target="changePassword" class="loading loading-spinner loading-sm"></span>
            Simpan password
        </button>
    </div>
</div>
