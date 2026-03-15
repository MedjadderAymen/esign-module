<div>
    <h3 class="text-lg font-medium mb-4">{{ __('My Signatures & Stamps') }}</h3>
    @if($signatures->count() > 0)
        <div class="grid grid-cols-2 gap-4">
            @foreach($signatures as $signature)
                <div class="relative border dark:border-gray-700 rounded p-2 flex flex-col items-center group">
                    <button 
                        wire:click="deleteSignature({{ $signature->id }})" 
                        wire:confirm="{{ __('Are you sure you want to delete this signature?') }}"
                        class="absolute -bottom-2 -right-2 bg-white dark:bg-gray-700 text-red-600 rounded-full p-1.5 shadow-md border border-gray-200 dark:border-gray-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all z-10 hover:scale-110 active:scale-95"
                        title="{{ __('Delete Signature') }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </button>
                    
                    <img src="{{ $signature->data }}" alt="{{ $signature->name }}" class="h-20 object-contain mb-2 dark:bg-white p-1 rounded">
                    <span class="text-sm text-gray-600 dark:text-gray-400 font-medium">{{ $signature->name }}</span>
                    <span class="text-[10px] text-gray-400 uppercase tracking-widest mt-1">{{ $signature->type }}</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-gray-500 italic text-center py-4">{{ __('No signatures added yet.') }}</p>
        <div class="mt-2 text-center">
            <a href="{{ route('esign.signatures.create') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                {{ __('Create your first signature') }}
            </a>
        </div>
    @endif
</div>

