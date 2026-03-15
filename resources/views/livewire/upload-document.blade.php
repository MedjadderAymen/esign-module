<div class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm">
    <form wire:submit.prevent="save">
        <div class="mb-4">
            <x-input-label for="documentFile" :value="__('Select PDF Document')" />
            <input type="file" id="documentFile" wire:model="documentFile" class="block mt-1 w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
            <x-input-error :messages="$errors->get('documentFile')" class="mt-2" />
        </div>

        <div wire:loading wire:target="documentFile" class="mb-4 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Uploading...') }}
        </div>

        <div class="mt-6 flex justify-end">
            <x-primary-button wire:loading.attr="disabled">
                {{ __('Upload Document') }}
            </x-primary-button>
        </div>
    </form>
</div>

