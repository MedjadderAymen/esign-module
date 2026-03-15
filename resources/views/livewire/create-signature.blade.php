<div class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm">
    <form wire:submit.prevent="save">
        <div class="mb-4">
            <x-input-label for="name" :value="__('Signature Name')" />
            <x-text-input id="name" type="text" class="block mt-1 w-full" wire:model="name" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mb-4">
            <x-input-label :value="__('Method')" />
            <div class="mt-2 flex gap-4">
                <label class="inline-flex items-center">
                    <input type="radio" wire:model.live="type" value="drawing" class="form-radio text-indigo-600">
                    <span class="ml-2 dark:text-gray-300">{{ __('Draw Signature') }}</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="radio" wire:model.live="type" value="scan" class="form-radio text-indigo-600">
                    <span class="ml-2 dark:text-gray-300">{{ __('Upload Signature') }}</span>
                </label>
                <label class="inline-flex items-center">
                    <input type="radio" wire:model.live="type" value="stamp" class="form-radio text-indigo-600">
                    <span class="ml-2 dark:text-gray-300">{{ __('Upload Stamp') }}</span>
                </label>
            </div>
        </div>

        @if($type === 'drawing')
            <div wire:key="drawing-wrapper">
                <div class="mb-4" wire:ignore>
                    <x-input-label :value="__('Draw your signature below')" />
                    <div class="mt-1 bg-white border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden mx-auto" style="width: 450px; height: 450px;">
                        <canvas id="signature-pad" class="signature-pad block touch-none cursor-crosshair bg-white" style="width: 450px !important; height: 450px !important;"></canvas>
                    </div>
                    <div class="mt-2 flex gap-2 justify-center">
                        <x-secondary-button type="button" id="undo-signature">
                            {{ __('Undo') }}
                        </x-secondary-button>
                        <x-secondary-button type="button" id="clear-signature">
                            {{ __('Clear All') }}
                        </x-secondary-button>
                    </div>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center">
                        {{ __('Tip: Use your mouse or touch screen to sign. The large square area supports any signature style and size.') }}
                    </p>
                </div>
            </div>
        @else
            <div class="mb-4" wire:key="upload-section">
                <x-input-label for="signatureFile" :value="$type === 'stamp' ? __('Upload Stamp Image') : __('Upload Signature Image')" />
                <div class="mt-1 flex items-center gap-4">
                    <input type="file" id="signatureFile" wire:model="signatureFile" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                    <div wire:loading wire:target="signatureFile" class="text-sm text-indigo-600 animate-pulse">
                        {{ $type === 'stamp' ? __('Extracting Stamp...') : __('Scanning...') }}
                    </div>
                </div>
                <x-input-error :messages="$errors->get('signatureFile')" class="mt-2" />
            </div>

            @if($signatureData && ($type === 'scan' || $type === 'stamp'))
                <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-700 p-4 rounded-lg border border-gray-200 dark:border-gray-600">
                    <div>
                        <x-input-label :value="__('Extraction Settings')" class="mb-2" />
                        
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between">
                                    <label for="sensitivity" class="text-xs text-gray-600 dark:text-gray-300">{{ __('Sensitivity (Threshold)') }}</label>
                                    <span class="text-xs font-mono text-gray-500">{{ $sensitivity }}</span>
                                </div>
                                <input type="range" id="sensitivity" wire:model.live.debounce.300ms="sensitivity" min="0" max="255" class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer dark:bg-gray-600">
                                <p class="text-[10px] text-gray-500 mt-1">{{ __('Lower: Stricter (only dark pixels). Higher: More lenient.') }}</p>
                            </div>
                            
                            <div>
                                <div class="flex justify-between">
                                    <label for="edgeRefinement" class="text-xs text-gray-600 dark:text-gray-300">{{ __('Edge Smoothing') }}</label>
                                    <span class="text-xs font-mono text-gray-500">{{ $edgeRefinement }}</span>
                                </div>
                                <input type="range" id="edgeRefinement" wire:model.live.debounce.300ms="edgeRefinement" min="0" max="3" class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer dark:bg-gray-600">
                            </div>
                            
                            <div>
                                <label for="format" class="text-xs text-gray-600 dark:text-gray-300 block mb-1">{{ __('Output Format') }}</label>
                                <select id="format" wire:model.live="outputFormat" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                    <option value="png">PNG (Best Quality)</option>
                                    <option value="webp">WebP (Smaller File)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div wire:loading wire:target="sensitivity, edgeRefinement, outputFormat" class="mt-4 text-sm text-indigo-600 animate-pulse">
                            {{ __('Reprocessing image...') }}
                        </div>
                    </div>
                    
                    <div>
                        <x-input-label :value="$type === 'stamp' ? __('Extracted Stamp Preview') : __('Scanned Signature Preview')" />
                        <div class="mt-1 p-4 bg-white dark:bg-white rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 flex justify-center items-center h-48 checkerboard-bg relative overflow-hidden">
                            <style>
                                .checkerboard-bg {
                                    background-image: 
                                        linear-gradient(45deg, #ccc 25%, transparent 25%), 
                                        linear-gradient(-45deg, #ccc 25%, transparent 25%), 
                                        linear-gradient(45deg, transparent 75%, #ccc 75%), 
                                        linear-gradient(-45deg, transparent 75%, #ccc 75%);
                                    background-size: 20px 20px;
                                    background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
                                }
                            </style>
                            <img src="{{ $signatureData }}" alt="Extracted Image" class="max-h-full max-w-full object-contain relative z-10 filter drop-shadow-sm">
                        </div>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400 italic">
                            {{ __('Checkerboard pattern represents transparent background. Adjust settings to refine edges.') }}
                        </p>
                    </div>
                </div>
            @endif
        @endif

        <div class="mt-6 flex justify-end">
            <x-primary-button>
                {{ $type === 'stamp' ? __('Save Stamp') : __('Save Signature') }}
            </x-primary-button>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            let signaturePad;
            const canvas = document.getElementById('signature-pad');

            function resizeCanvas() {
                if (!canvas) return;
                
                // Increase the ratio significantly to capture ultra-high detail (5x original)
                const ratio = Math.max(window.devicePixelRatio || 1, 1) * 5;

                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext("2d").scale(ratio, ratio);

                if (signaturePad) {
                    signaturePad.clear(); 
                }
            }

            function initPad() {
                if (canvas) {
                    resizeCanvas();
                    
                    signaturePad = new SignaturePad(canvas, {
                        backgroundColor: 'rgba(255, 255, 255, 0)',
                        penColor: 'rgb(0, 0, 0)',
                        minWidth: 2.5,  // 5x the original 0.5 for ultra-high res
                        maxWidth: 10.0, // 4x the original 2.5 for bold visibility
                        velocityFilterWeight: 0.7
                    });

                    signaturePad.addEventListener("endStroke", () => {
                        @this.set('signatureData', signaturePad.toDataURL());
                    });
                }
            }

            // Initial init with a small delay to ensure DOM is ready
            setTimeout(initPad, 50);

            // Handle window resize
            window.addEventListener("resize", () => {
                resizeCanvas();
            });

            document.getElementById('clear-signature')?.addEventListener('click', () => {
                if (signaturePad) {
                    signaturePad.clear();
                    @this.set('signatureData', null);
                }
            });

            document.getElementById('undo-signature')?.addEventListener('click', () => {
                if (signaturePad) {
                    const data = signaturePad.toData();
                    if (data) {
                        data.pop(); // remove the last dot or line
                        signaturePad.fromData(data);
                        @this.set('signatureData', signaturePad.isEmpty() ? null : signaturePad.toDataURL());
                    }
                }
            });

            Livewire.on('type-changed', () => {
                setTimeout(initPad, 100);
            });
        });
    </script>
</div>

