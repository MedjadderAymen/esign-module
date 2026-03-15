<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <div class="lg:col-span-1 bg-white dark:bg-gray-800 p-6 rounded-lg shadow-sm">
        <h3 class="text-lg font-medium mb-4 dark:text-white">{{ __('Sign Document') }}</h3>

        <!-- Mode Selection Tabs -->
        <div class="flex mb-4 border-b border-gray-200 dark:border-gray-700">
            <button wire:click="setActiveTab('signature')" class="flex-1 pb-2 text-sm font-medium transition-colors {{ $activeTab === 'signature' ? 'text-indigo-600 border-b-2 border-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                {{ __('Signature') }}
            </button>
            <button wire:click="setActiveTab('date')" class="flex-1 pb-2 text-sm font-medium transition-colors {{ $activeTab === 'date' ? 'text-indigo-600 border-b-2 border-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                {{ __('Date Stamp') }}
            </button>
        </div>

        @if($activeTab === 'signature')
            <!-- Signature Tabs -->
            <div class="flex mb-4 border-b border-gray-200 dark:border-gray-700">
                <button wire:click="$set('signatureType', 'stored')" class="flex-1 pb-2 text-sm font-medium transition-colors {{ $signatureType === 'stored' ? 'text-indigo-600 border-b-2 border-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                    {{ __('Saved') }}
                </button>
                <button wire:click="$set('signatureType', 'draw')" class="flex-1 pb-2 text-sm font-medium transition-colors {{ $signatureType === 'draw' ? 'text-indigo-600 border-b-2 border-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                    {{ __('Draw Signature') }}
                </button>
            </div>
    
            @if($signatureType === 'stored')
                <div class="space-y-4 max-h-[400px] overflow-y-auto">
                    @forelse($signatures as $signature)
                        <label class="block border dark:border-gray-700 rounded p-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors @if($selectedSignatureId == $signature->id) border-indigo-600 bg-indigo-50 dark:bg-indigo-900/20 @endif">
                            <input type="radio" wire:model.live="selectedSignatureId" value="{{ $signature->id }}" class="hidden">
                            <img src="{{ $signature->data }}" alt="{{ $signature->name }}" class="h-12 mx-auto dark:bg-white p-1 rounded object-contain">
                            <div class="text-center text-xs mt-2 dark:text-gray-400">{{ $signature->name }}</div>
                        </label>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">{{ __('No saved signatures found.') }}</p>
                        <a href="{{ route('esign.signatures.create') }}" class="block text-center text-sm text-indigo-600 hover:text-indigo-500">{{ __('Create one now') }}</a>
                    @endforelse
                </div>
            @else
                <div class="mb-4" x-data="{
                    signaturePad: null,
                    init() {
                        this.$nextTick(() => {
                            this.initPad();
                        });
                    },
                    initPad() {
                        const canvas = this.$refs.canvas;
                        if (!canvas) return;
    
                        const ratio = Math.max(window.devicePixelRatio || 1, 1);
                        canvas.width = canvas.offsetWidth * ratio;
                        canvas.height = canvas.offsetHeight * ratio;
                        canvas.getContext('2d').scale(ratio, ratio);
    
                        this.signaturePad = new SignaturePad(canvas, {
                            backgroundColor: 'rgba(255, 255, 255, 0)',
                            penColor: 'rgb(0, 0, 0)'
                        });
    
                        this.signaturePad.addEventListener('endStroke', () => {
                            if (this.signaturePad.isEmpty()) return;
                            const dataUrl = this.signaturePad.toDataURL();
                            $wire.set('drawnSignature', dataUrl);
                            
                            // Dispatch event for the PDF viewer
                            window.dispatchEvent(new CustomEvent('signature-drawn', { detail: { data: dataUrl } }));
                        });
                    },
                    clear() {
                        if (this.signaturePad) {
                            this.signaturePad.clear();
                            $wire.set('drawnSignature', null);
                            window.dispatchEvent(new CustomEvent('signature-cleared'));
                        }
                    }
                }">
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">{{ __('Draw your signature below:') }}</p>
                    <div class="bg-white border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden relative touch-none" style="height: 200px;" wire:ignore>
                        <canvas x-ref="canvas" class="w-full h-full cursor-crosshair"></canvas>
                    </div>
                    <div class="mt-2 flex justify-between text-xs">
                        <button type="button" @click="clear" class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 font-medium px-2 py-1 rounded hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">{{ __('Clear') }}</button>
                        <span class="text-gray-400">{{ __('Use mouse or touch') }}</span>
                    </div>
                </div>
            @endif

        @elseif($activeTab === 'date')
            <div class="space-y-4">
                <div class="bg-indigo-50 dark:bg-indigo-900/10 p-4 rounded-lg border border-indigo-100 dark:border-indigo-800">
                    <label class="inline-flex items-center cursor-pointer mb-4">
                        <input type="checkbox" wire:model.live="addDate" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600">
                        <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Add Date Stamp') }}</span>
                    </label>
                    
                    @if($addDate)
                        <div class="space-y-4">
                            <div>
                                <x-input-label for="customDate" :value="__('Date')" />
                                <x-text-input id="customDate" type="date" wire:model.live="customDate" 
                                    x-on:input="document.getElementById('date-text') ? document.getElementById('date-text').textContent = $event.target.value : null"
                                    class="block w-full mt-1 text-sm" />
                            </div>
                            
                            <div class="text-xs text-indigo-700 dark:text-indigo-300">
                                <p>{{ __('Drag to move the date on the document.') }}</p>
                                <p>{{ __('Drag corners to resize font.') }}</p>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-500">{{ __('Enable to add a date stamp to the document.') }}</p>
                    @endif
                </div>
            </div>
        @endif

        @if(($activeTab === 'signature' && (($signatureType === 'stored' && $selectedSignatureId) || ($signatureType === 'draw' && $drawnSignature))) || ($activeTab === 'date' && $addDate))
            <div class="mt-8 bg-indigo-50 dark:bg-indigo-900/10 p-4 rounded-lg border border-indigo-100 dark:border-indigo-800 transition-all duration-300">
                <p class="text-sm font-medium text-indigo-900 dark:text-indigo-100 mb-2">{{ __('Placement Instructions:') }}</p>
                <ul class="text-xs text-indigo-700 dark:text-indigo-300 space-y-1 mb-4 list-disc pl-4">
                    @if($activeTab === 'signature')
                        <li>{{ __('Click anywhere on the document to place the signature.') }}</li>
                        <li>{{ __('Drag the signature to adjust its position.') }}</li>
                        <li>{{ __('Use the edges and corners to resize.') }}</li>
                    @else
                        <li>{{ __('Click anywhere on the document to place the date.') }}</li>
                        <li>{{ __('Drag the date to adjust its position.') }}</li>
                        <li>{{ __('Resize to adjust font size.') }}</li>
                    @endif
                </ul>
                
                @if($activeTab === 'signature')
                <div class="flex flex-col gap-2 text-xs text-gray-500 mb-4 px-2 py-2 bg-white dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 font-mono">
                    <div class="flex justify-between">
                        <span>{{ __('Position:') }}</span>
                        <span>X: {{ round($posX) }}mm, Y: {{ round($posY) }}mm</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-100 dark:border-gray-700 pt-1">
                        <span>{{ __('Size:') }}</span>
                        <span>W: {{ round($width) }}mm, H: {{ round($height) }}mm</span>
                    </div>
                </div>
                @endif

                <x-primary-button wire:click="confirmItem" class="w-full justify-center py-3 text-base shadow-lg hover:scale-[1.02] active:scale-[0.98] transition-all" :disabled="!$posX && !$datePosX">
                    {{ __('Confirm & Add Another') }}
                </x-primary-button>
            </div>
        @endif

        <!-- Confirmed Items List -->
        @if(count($items) > 0)
            <div class="mt-8">
                <h4 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-3">{{ __('Confirmed Entries') }} ({{ count($items) }})</h4>
                <div class="space-y-3">
                    @foreach($items as $index => $item)
                        <div class="bg-white dark:bg-gray-700 p-3 rounded border border-gray-200 dark:border-gray-600 flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300 text-xs font-mono px-2 py-1 rounded">
                                    {{ $item['type'] === 'signature' ? 'SIG' : 'DATE' }}
                                </span>
                                <span class="text-sm text-gray-700 dark:text-gray-300">
                                    Page {{ $item['page'] }}
                                </span>
                            </div>
                            <button wire:click="removeItem({{ $index }})" class="text-red-500 hover:text-red-700 p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    @endforeach
                </div>
                
                <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <x-primary-button wire:click="sign" class="w-full justify-center py-3 text-base bg-green-600 hover:bg-green-700 focus:bg-green-700 active:bg-green-800">
                        {{ __('Finalize Document') }}
                    </x-primary-button>
                </div>
            </div>
        @endif
    </div>

    <div class="lg:col-span-3 bg-gray-200 dark:bg-gray-900 p-4 sm:p-8 rounded-lg flex flex-col items-center overflow-auto" id="pdf-viewer-container">
        <div class="mb-6 flex gap-4 bg-white dark:bg-gray-800 p-3 rounded-lg shadow-md w-full max-w-2xl justify-center border border-gray-200 dark:border-gray-700">
            <button type="button" id="prev-page" class="px-4 py-2 bg-gray-100 dark:bg-gray-700 dark:text-white rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 disabled:opacity-50 transition-colors flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                {{ __('Prev') }}
            </button>
            <div class="flex items-center px-4 border-x border-gray-200 dark:border-gray-600">
                <span class="text-sm font-semibold dark:text-white">
                    {{ __('Page') }} <span id="page-num" class="text-indigo-600 dark:text-indigo-400">1</span> / <span id="page-count">-</span>
                </span>
            </div>
            <button type="button" id="next-page" class="px-4 py-2 bg-gray-100 dark:bg-gray-700 dark:text-white rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 disabled:opacity-50 transition-colors flex items-center">
                {{ __('Next') }}
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </button>
        </div>

        <div id="pdf-wrapper" wire:ignore class="relative bg-white shadow-[0_0_50px_rgba(0,0,0,0.1)] mx-auto mb-12 transition-all duration-300" style="width: 100%; max-width: 842px;">
            <div id="pdf-loading" class="absolute inset-0 flex items-center justify-center bg-gray-50 z-20">
                <div class="flex flex-col items-center">
                    <svg class="animate-spin h-10 w-10 text-indigo-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span class="text-gray-500 font-medium">{{ __('Loading Document Content...') }}</span>
                </div>
            </div>
            <canvas id="pdf-canvas" class="w-full block bg-white"></canvas>

            <!-- Container for JS-rendered items to survive Livewire updates -->
            <div id="confirmed-items-container"></div>
            
            <div id="signature-draggable" class="absolute border-2 border-indigo-600 bg-indigo-50/30 cursor-move group shadow-[0_0_15px_rgba(79,70,229,0.2)]"
                 style="left: 50px; top: 50px; width: 220px; display: none; z-index: 30;"
                 role="application" aria-label="{{ __('Signature placement area. Use arrow keys to move, Shift+arrow keys to resize.') }}" tabindex="0">
                <img id="signature-img" src="" class="w-full h-full object-contain pointer-events-none" draggable="false">
                
                <!-- Resize handles -->
                <!-- Corners -->
                <div class="resizer ne absolute w-4 h-4 bg-white border-2 border-indigo-600 -top-2 -right-2 rounded-full cursor-ne-resize z-40 shadow-md"></div>
                <div class="resizer nw absolute w-4 h-4 bg-white border-2 border-indigo-600 -top-2 -left-2 rounded-full cursor-nw-resize z-40 shadow-md"></div>
                <div class="resizer se absolute w-6 h-6 bg-indigo-600 -bottom-3 -right-3 rounded-full cursor-se-resize z-40 shadow-lg flex items-center justify-center text-white ring-4 ring-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                </div>
                <div class="resizer sw absolute w-4 h-4 bg-white border-2 border-indigo-600 -bottom-2 -left-2 rounded-full cursor-sw-resize z-40 shadow-md"></div>
                
                <!-- Edges (Midpoints) -->
                <div class="resizer n absolute w-4 h-4 bg-white border-2 border-indigo-600 -top-2 left-1/2 -translate-x-1/2 rounded-full cursor-ns-resize z-40 shadow-md"></div>
                <div class="resizer s absolute w-4 h-4 bg-white border-2 border-indigo-600 -bottom-2 left-1/2 -translate-x-1/2 rounded-full cursor-ns-resize z-40 shadow-md"></div>
                <div class="resizer e absolute w-4 h-4 bg-white border-2 border-indigo-600 top-1/2 -translate-y-1/2 -right-2 rounded-full cursor-ew-resize z-40 shadow-md"></div>
                <div class="resizer w absolute w-4 h-4 bg-white border-2 border-indigo-600 top-1/2 -translate-y-1/2 -left-2 rounded-full cursor-ew-resize z-40 shadow-md"></div>
            </div>

            <!-- Date Draggable Element -->
            <div id="date-draggable" class="absolute border border-gray-400 bg-transparent cursor-move px-0 py-0 font-sans whitespace-nowrap group"
                 style="left: 50px; top: 120px; display: none; z-index: 30; line-height: 1;"
                 x-show="$wire.addDate && $wire.activeTab === 'date'"
                 x-transition
                 role="application" aria-label="{{ __('Date stamp placement area. Use arrow keys to move.') }}" tabindex="0">
                <span id="date-text" style="font-size: 12pt; line-height: 1; display: block; transform-origin: top left;">
                    {{ $customDate }}
                </span>
                
                <!-- Resize handles for Date -->
                <div class="resizer ne absolute w-3 h-3 bg-white border border-indigo-600 -top-1.5 -right-1.5 rounded-full cursor-ne-resize z-40 shadow-md opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="resizer nw absolute w-3 h-3 bg-white border border-indigo-600 -top-1.5 -left-1.5 rounded-full cursor-nw-resize z-40 shadow-md opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="resizer se absolute w-3 h-3 bg-indigo-600 border border-white -bottom-1.5 -right-1.5 rounded-full cursor-se-resize z-40 shadow-md opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="resizer sw absolute w-3 h-3 bg-white border border-indigo-600 -bottom-1.5 -left-1.5 rounded-full cursor-sw-resize z-40 shadow-md opacity-0 group-hover:opacity-100 transition-opacity"></div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            const pdfBase64 = @js($pdfBase64);
            const signatures = @js($signatures);
            
            // Track active state
            let currentSignatureId = @js($selectedSignatureId);
            let hasDrawnSignature = @js(!!$drawnSignature);
            
            function isSignatureActive() {
                return currentSignatureId || hasDrawnSignature;
            }

            if (!pdfBase64) {
                console.error("PDF data not found in Livewire component");
                document.getElementById('pdf-loading').innerHTML = '<p class="text-red-500">PDF data not found. Please try re-uploading the document.</p>';
                return;
            }

            const pdfjsLib = window['pdfjs-dist/build/pdf'];
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

            let pdfDoc = null;
            let pageNum = 1;
            let pageRendering = false;
            let pageNumPending = null;
            const canvas = document.getElementById('pdf-canvas');
            const ctx = canvas.getContext('2d');
            const wrapper = document.getElementById('pdf-wrapper');
            const sigBox = document.getElementById('signature-draggable');
            const dateBox = document.getElementById('date-draggable');
            const sigImg = document.getElementById('signature-img');
            const loading = document.getElementById('pdf-loading');

            let isDragging = false;
            let isDraggingDate = false;
            let isResizing = false;
            let signatureLocked = false;
            // currentSignatureId is defined above

            // Function to toggle signature lock
            function updateSignatureLockState() {
                // No longer depends on addDate
                if (sigBox) {
                    // Always unlocked for now as date is removed
                    sigBox.classList.remove('pointer-events-none', 'opacity-70');
                    sigBox.style.borderStyle = 'solid';
                    // Show resizers
                    sigBox.querySelectorAll('.resizer').forEach(el => el.style.display = 'block');
                }
            }

            // Set initial signature if exists
            if (currentSignatureId) {
                const sig = signatures.find(s => s.id == currentSignatureId);
                if (sig && sigImg) {
                    sigImg.src = sig.data;
                }
            } else if (hasDrawnSignature) {
                const drawnData = @js($drawnSignature);
                if (sigImg && drawnData) {
                    sigImg.src = drawnData;
                }
            }
            const binaryString = window.atob(pdfBase64);
            const bytes = new Uint8Array(binaryString.length);
            for (let i = 0; i < binaryString.length; i++) {
                bytes[i] = binaryString.charCodeAt(i);
            }

            const loadingTask = pdfjsLib.getDocument({
                data: bytes,
                disableRange: true,
                disableStream: true
            });

            loadingTask.promise.then(doc => {
                console.log("PDF loaded successfully from Base64");
                pdfDoc = doc;
                const pageCountEl = document.getElementById('page-count');
                if (pageCountEl) pageCountEl.textContent = doc.numPages;
                renderPage(pageNum);
            }).catch(err => {
                console.error("PDF Load Error Details: ", err);
                if (loading) {
                    loading.innerHTML = `<div class="text-red-600 p-6 text-center bg-white rounded-lg shadow-lg">
                        <p class="font-bold text-lg mb-2">Failed to load document content</p>
                        <p class="text-sm opacity-75">${err.message}</p>
                        <button onclick="window.location.reload()" class="mt-4 px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 transition">Retry</button>
                    </div>`;
                }
            });

            function renderPage(num) {
                if (loading) loading.style.display = 'flex';
                pageRendering = true;
                
                pdfDoc.getPage(num).then(page => {
                    const containerWidth = wrapper.clientWidth || 800;
                    const unscaledViewport = page.getViewport({ scale: 1.0 });
                    const scale = containerWidth / unscaledViewport.width;
                    
                    const viewport = page.getViewport({ scale: scale }); 
                    canvas.height = viewport.height;
                    canvas.width = viewport.width;

                    // Update wrapper height to match canvas height
                    wrapper.style.height = viewport.height + 'px';

                    const renderContext = {
                        canvasContext: ctx,
                        viewport: viewport
                    };
                    
                    const renderTask = page.render(renderContext);
                    renderTask.promise.then(() => {
                        console.log("Page rendered on canvas");
                        canvas.style.display = 'block';
                        pageRendering = false;
                        if (loading) loading.style.display = 'none';
                        
                        if (pageNumPending !== null) {
                            renderPage(pageNumPending);
                            pageNumPending = null;
                        }
                        
                        if (sigBox && isSignatureActive()) {
                            sigBox.style.display = 'block';
                            updateBackendCoords();
                        }
                        
                        // Ensure date box visibility is managed by Alpine x-show, but we trigger coords update
                        if (dateBox && @this.addDate) {
                            updateBackendCoords();
                        }
                        
                        renderConfirmedItems();
                    });
                });

                document.getElementById('page-num').textContent = num;
                @this.set('pageNumber', num);
            }

            // Handle resize
            let resizeTimeout;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(() => {
                    renderPage(pageNum);
                }, 200);
            });

            function queueRenderPage(num) {
                if (pageRendering) {
                    pageNumPending = num;
                } else {
                    renderPage(num);
                }
            }

            document.getElementById('prev-page').addEventListener('click', () => {
                if (pageNum <= 1) return;
                pageNum--;
                queueRenderPage(pageNum);
            });

            document.getElementById('next-page').addEventListener('click', () => {
                if (pageNum >= pdfDoc.numPages) return;
                pageNum++;
                queueRenderPage(pageNum);
            });

            // Draggable Logic
            if (sigBox) {
                let currentResizer = null;
                let startX, startY, startWidth, startHeight, startLeft, startTop;

                // Signature Box Events
                sigBox.addEventListener('mousedown', (e) => {
                    if (signatureLocked) return; // Prevent interaction if locked
                    
                    if (e.target.classList.contains('resizer')) {
                        isResizing = true;
                        isDragging = false;
                        isDraggingDate = false;
                        currentResizer = e.target;
                    } else {
                        isDragging = true;
                        isDraggingDate = false;
                        isResizing = false;
                    }
                    
                    e.stopPropagation(); // Stop bubbling
                    
                    // Bring to front
                    sigBox.style.zIndex = 31;
                    if (dateBox) dateBox.style.zIndex = 30;
                    
                    startX = e.clientX;
                    startY = e.clientY;
                    startLeft = sigBox.offsetLeft;
                    startTop = sigBox.offsetTop;
                    startWidth = sigBox.offsetWidth;
                    startHeight = sigBox.offsetHeight;
                    
                    e.preventDefault();
                });

                // Date Box Events - Touch Support
                const handleDateTouchStart = (e) => {
                    const touch = e.touches[0];
                    if (e.target.classList.contains('resizer')) {
                        isResizing = true;
                        isDraggingDate = false;
                        isDragging = false; // Ensure signature is not dragged
                        currentResizer = e.target;
                    } else {
                        isDraggingDate = true;
                        isDragging = false; // Ensure signature is not dragged
                        isResizing = false;
                    }

                    e.stopPropagation();
                    
                    // Bring to front
                    dateBox.style.zIndex = 31;
                    if (sigBox) sigBox.style.zIndex = 30;
                    
                    startX = touch.clientX;
                    startY = touch.clientY;
                    startLeft = dateBox.offsetLeft;
                    startTop = dateBox.offsetTop;
                    startWidth = dateBox.offsetWidth;
                    startHeight = dateBox.offsetHeight;
                    
                    const dateText = document.getElementById('date-text');
                    if (dateText) {
                        const currentSize = parseFloat(window.getComputedStyle(dateText).fontSize);
                        dateBox.dataset.startFontSize = currentSize;
                    }

                    // Prevent scrolling while interacting with the date box
                    e.preventDefault();
                };

                if (dateBox) {
                    dateBox.addEventListener('mousedown', (e) => {
                        if (e.target.classList.contains('resizer')) {
                            isResizing = true;
                            isDraggingDate = false; 
                            isDragging = false; // Ensure signature is not dragged
                            currentResizer = e.target;
                        } else {
                            isDraggingDate = true;
                            isDragging = false; // Ensure signature is not dragged
                            isResizing = false;
                        }

                        e.stopPropagation(); 
                        
                        // Bring to front
                        dateBox.style.zIndex = 31;
                        if (sigBox) sigBox.style.zIndex = 30;
                        
                        startX = e.clientX;
                        startY = e.clientY;
                        startLeft = dateBox.offsetLeft;
                        startTop = dateBox.offsetTop;
                        startWidth = dateBox.offsetWidth;
                        startHeight = dateBox.offsetHeight;
                        
                        const dateText = document.getElementById('date-text');
                        if (dateText) {
                            const currentSize = parseFloat(window.getComputedStyle(dateText).fontSize);
                            dateBox.dataset.startFontSize = currentSize;
                        }

                        e.preventDefault();
                    });

                    // Add Touch Listener
                    dateBox.addEventListener('touchstart', handleDateTouchStart, { passive: false });
                    
                    dateBox.addEventListener('click', (e) => {
                        e.stopPropagation();
                    });
                }
                
                sigBox.addEventListener('click', (e) => {
                    if (signatureLocked) {
                         e.preventDefault();
                         e.stopPropagation();
                         return;
                    }
                    e.stopPropagation();
                });

                const handleMove = (clientX, clientY) => {
                    if (!isDragging && !isResizing && !isDraggingDate) return;

                    const dx = clientX - startX;
                    const dy = clientY - startY;

                    if (isDragging) {
                        if (signatureLocked) return; // Double check lock state

                        let newLeft = startLeft + dx;
                        let newTop = startTop + dy;

                        newLeft = Math.max(0, Math.min(newLeft, wrapper.clientWidth - sigBox.offsetWidth));
                        newTop = Math.max(0, Math.min(newTop, wrapper.clientHeight - sigBox.offsetHeight));

                        sigBox.style.left = newLeft + 'px';
                        sigBox.style.top = newTop + 'px';
                    } else if (isDraggingDate && dateBox) {
                        let newLeft = startLeft + dx;
                        let newTop = startTop + dy;

                        newLeft = Math.max(0, Math.min(newLeft, wrapper.clientWidth - dateBox.offsetWidth));
                        newTop = Math.max(0, Math.min(newTop, wrapper.clientHeight - dateBox.offsetHeight));

                        dateBox.style.left = newLeft + 'px';
                        dateBox.style.top = newTop + 'px';
                    } else if (isResizing) {
                        if (currentResizer.parentElement === sigBox) {
                             const aspectRatio = startWidth / startHeight;
                        
                            if (currentResizer.classList.contains('se')) {
                                sigBox.style.width = Math.max(20, startWidth + dx) + 'px';
                                sigBox.style.height = (sigBox.offsetWidth / aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('sw')) {
                                const newWidth = Math.max(20, startWidth - dx);
                                sigBox.style.width = newWidth + 'px';
                                sigBox.style.left = (startLeft + (startWidth - newWidth)) + 'px';
                                sigBox.style.height = (newWidth / aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('ne')) {
                                const newWidth = Math.max(20, startWidth + dx);
                                sigBox.style.width = newWidth + 'px';
                                sigBox.style.top = (startTop + (startHeight - (newWidth / aspectRatio))) + 'px';
                                sigBox.style.height = (newWidth / aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('nw')) {
                                const newWidth = Math.max(20, startWidth - dx);
                                sigBox.style.width = newWidth + 'px';
                                sigBox.style.left = (startLeft + (startWidth - newWidth)) + 'px';
                                sigBox.style.top = (startTop + (startHeight - (newWidth / aspectRatio))) + 'px';
                                sigBox.style.height = (newWidth / aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('e')) {
                                sigBox.style.width = Math.max(20, startWidth + dx) + 'px';
                                sigBox.style.height = (sigBox.offsetWidth / aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('w')) {
                                const newWidth = Math.max(20, startWidth - dx);
                                sigBox.style.width = newWidth + 'px';
                                sigBox.style.left = (startLeft + (startWidth - newWidth)) + 'px';
                                sigBox.style.height = (newWidth / aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('s')) {
                                const newHeight = Math.max(20, startHeight + dy);
                                sigBox.style.height = newHeight + 'px';
                                sigBox.style.width = (newHeight * aspectRatio) + 'px';
                            } else if (currentResizer.classList.contains('n')) {
                                const newHeight = Math.max(20, startHeight - dy);
                                sigBox.style.height = newHeight + 'px';
                                sigBox.style.top = (startTop + (startHeight - newHeight)) + 'px';
                                sigBox.style.width = (newHeight * aspectRatio) + 'px';
                            }
                        } else if (currentResizer.parentElement === dateBox) {
                            const dateText = document.getElementById('date-text');
                            if (dateText) {
                                let scaleFactor = 1;
                                
                                if (currentResizer.classList.contains('se') || currentResizer.classList.contains('sw')) {
                                    scaleFactor = 1 + (dy / 100);
                                } else if (currentResizer.classList.contains('ne') || currentResizer.classList.contains('nw')) {
                                    scaleFactor = 1 - (dy / 100);
                                }
                                
                                const startSize = parseFloat(dateBox.dataset.startFontSize || 16); 
                                let newSizePx = Math.max(6, Math.min(100, startSize * scaleFactor)); 
                                
                                dateText.style.fontSize = newSizePx + 'px';
                            }
                        }
                    }
                };

                document.addEventListener('mousemove', (e) => {
                    handleMove(e.clientX, e.clientY);
                });

                document.addEventListener('touchmove', (e) => {
                    if (isDragging || isResizing || isDraggingDate) {
                        const touch = e.touches[0];
                        handleMove(touch.clientX, touch.clientY);
                        e.preventDefault(); // Prevent scrolling
                    }
                }, { passive: false });

                const handleEnd = () => {
                    if (isDragging || isResizing || isDraggingDate) {
                        isDragging = false;
                        isResizing = false;
                        isDraggingDate = false;
                        updateBackendCoords();
                    }
                };

                document.addEventListener('mouseup', handleEnd);
                document.addEventListener('touchend', handleEnd);
            }

            // Handle signature change
            @this.on('selectedSignatureIdUpdated', (id) => {
                currentSignatureId = id;
                hasDrawnSignature = false;
                const sig = signatures.find(s => s.id == id);
                
                if (sig && sigImg) {
                    sigImg.src = sig.data;
                    if (sigBox) {
                        sigBox.style.display = 'block';
                        updateBackendCoords();
                        updateSignatureLockState();
                    }
                }
            });
            
            // Watch for changes to addDate property specifically - Removed
            // @this.on('dateToggled', () => {
            //     updateSignatureLockState();
            // });

            // Click to place logic
            wrapper.addEventListener('click', (e) => {
                if (signatureLocked || !isSignatureActive() || !sigBox || e.target.classList.contains('resizer') || isDragging || isResizing) return;

                const rect = wrapper.getBoundingClientRect();
                const clickX = e.clientX - rect.left;
                const clickY = e.clientY - rect.top;

                // Center the box on click
                let newLeft = clickX - (sigBox.offsetWidth / 2);
                let newTop = clickY - (sigBox.offsetHeight / 2);

                // Bounds check
                newLeft = Math.max(0, Math.min(newLeft, wrapper.clientWidth - sigBox.offsetWidth));
                newTop = Math.max(0, Math.min(newTop, wrapper.clientHeight - sigBox.offsetHeight));

                sigBox.style.left = newLeft + 'px';
                sigBox.style.top = newTop + 'px';
                sigBox.style.display = 'block';
                
                updateBackendCoords();
            });

            function updateBackendCoords() {
                if (!pdfDoc || (!sigBox && !dateBox)) return;

                pdfDoc.getPage(pageNum).then(page => {
                    // Use viewport for dimensions to handle rotation correctly
                    const unscaledViewport = page.getViewport({ scale: 1.0 });
                
                    // Ensure signature lock state is correct
                    updateSignatureLockState();
                
                    // PDF.js uses points (72dpi), FPDI uses mm by default
                    // 1 point = 0.352778 mm
                    const ptToMm = 0.352778;
                    
                    // Dimensions in Points (PDF Units)
                    const pageWidthPts = unscaledViewport.width;
                    const pageHeightPts = unscaledViewport.height;
                    
                    // The canvas dimensions (CSS Pixels)
                    const cssWidth = canvas.width;
                    const cssHeight = canvas.height;

                    // Calculate scale factors (Points per Pixel)
                    const scaleX = pageWidthPts / cssWidth;
                    const scaleY = pageHeightPts / cssHeight;

                    if (sigBox && isSignatureActive()) {
                        const sigLeftPts = sigBox.offsetLeft * scaleX;
                        const sigTopPts = sigBox.offsetTop * scaleY;
                        const sigWidthPts = sigBox.offsetWidth * scaleX;
                        const sigHeightPts = sigBox.offsetHeight * scaleY;

                        // Convert to mm for FPDI
                        @this.set('posX', sigLeftPts * ptToMm);
                        @this.set('posY', sigTopPts * ptToMm);
                        @this.set('width', sigWidthPts * ptToMm);
                        @this.set('height', sigHeightPts * ptToMm);
                    }

                    // Update date coordinates if visible
                    if (dateBox && @this.addDate) {
                        const dateLeftPts = dateBox.offsetLeft * scaleX;
                        const dateTopPts = dateBox.offsetTop * scaleY;
                        @this.set('datePosX', dateLeftPts * ptToMm);
                        @this.set('datePosY', dateTopPts * ptToMm);
                        
                        // Send font size
                        const dateText = document.getElementById('date-text');
                        if (dateText) {
                             const currentFontSizePx = parseFloat(window.getComputedStyle(dateText).fontSize);
                             if (currentFontSizePx) {
                                 // Convert from CSS pixels to PDF points
                                 // scaleY is (PDF points / CSS pixels)
                                 // So: Font Size in PDF Points = Font Size in CSS Pixels * scaleY
                                 const fontSizeInPdfPoints = currentFontSizePx * scaleY;
                                 @this.set('dateFontSize', fontSizeInPdfPoints);
                                 console.log(`[Debug] Date Font Size: CSS Px=${currentFontSizePx}, ScaleY=${scaleY}, PDF Pts=${fontSizeInPdfPoints}`);
                             }
                        }
                    }
                });
            }
            
            // Keep track of items in JS memory to avoid relying strictly on Blade parsing which breaks on Livewire DOM diffing
            let confirmedItems = @js($items);
            
            // Listen for item confirmation to clear the active item view locally if needed
            @this.on('itemConfirmed', ({ items }) => {
                console.log('[Debug] itemConfirmed event received. New items count:', items ? items.length : 0);
                
                // Update local items array
                if (items) confirmedItems = items;
                
                // We rely on Livewire to re-render the view, which will clear the 'active' inputs
                // but we might need to hide the draggables immediately or reset their position visually
                if (sigBox) {
                    sigBox.style.display = 'none';
                    sigBox.style.left = '50px';
                    sigBox.style.top = '50px';
                }
                if (dateBox) {
                    dateBox.style.display = 'none';
                    dateBox.style.left = '50px';
                    dateBox.style.top = '120px';
                }
                
                // Reset hasDrawnSignature flag if needed
                hasDrawnSignature = false;
                if (sigImg) sigImg.src = '';
                
                // Clear signature pad if exists
                window.dispatchEvent(new CustomEvent('signature-cleared'));
                
                // Re-render items to show the newly added one
                renderConfirmedItems();
            });
            
            @this.on('itemRemoved', ({ items }) => {
                console.log('[Debug] itemRemoved event received. Remaining items:', items ? items.length : 0);
                if (items) confirmedItems = items;
                renderConfirmedItems();
            });
            
            // Render confirmed items dynamically
            function renderConfirmedItems() {
                console.log('[Debug] renderConfirmedItems called. Current page:', pageNum, 'Items to check:', confirmedItems.length);
                const container = document.getElementById('confirmed-items-container');
                if (!container) {
                    console.error('[Debug] confirmed-items-container NOT FOUND in DOM.');
                    return;
                }
                if (!pdfDoc) {
                    console.warn('[Debug] pdfDoc not ready yet, skipping render.');
                    return;
                }
                
                container.innerHTML = '';
                
                if (!confirmedItems || confirmedItems.length === 0) {
                    console.log('[Debug] No items to render.');
                    return;
                }
                
                pdfDoc.getPage(pageNum).then(page => {
                    const unscaledViewport = page.getViewport({ scale: 1.0 });
                    const pageWidthPts = unscaledViewport.width;
                    const pageHeightPts = unscaledViewport.height;
                    const cssWidth = canvas.width;
                    const cssHeight = canvas.height;
                    
                    if (cssWidth === 0 || cssHeight === 0) {
                        console.warn('[Debug] Canvas dimensions are 0. Waiting for render.');
                        return;
                    }

                    const scaleX = cssWidth / pageWidthPts;
                    const scaleY = cssHeight / pageHeightPts;
                    const mmToPt = 2.83465; // 1 / 0.352778
                    
                    let renderedCount = 0;
                    
                    confirmedItems.forEach((item, index) => {
                        if (item.page != pageNum) return;
                        
                        renderedCount++;
                        console.log(`[Debug] Rendering item ${index} (Type: ${item.type}) on page ${pageNum}`);
                        
                        const el = document.createElement('div');
                        el.className = 'absolute pointer-events-none z-20';
                        
                        const leftPx = (item.x * mmToPt) * scaleX;
                        const topPx = (item.y * mmToPt) * scaleY;
                        
                        el.style.left = leftPx + 'px';
                        el.style.top = topPx + 'px';
                        
                        if (item.type === 'signature') {
                            el.classList.add('border-2', 'border-green-500', 'bg-green-50/20');
                            const widthPx = (item.w * mmToPt) * scaleX;
                            const heightPx = (item.h * mmToPt) * scaleY;
                            el.style.width = widthPx + 'px';
                            el.style.height = heightPx + 'px';
                            
                            const img = document.createElement('img');
                            img.src = 'data:image/png;base64,' + item.content;
                            img.className = 'w-full h-full object-contain opacity-75';
                            el.appendChild(img);
                        } else if (item.type === 'date') {
                            el.classList.add('border', 'border-green-500', 'bg-green-50/20', 'px-0', 'py-0', 'font-sans', 'whitespace-nowrap');
                            
                            // item.fontSize is in PDF Points
                            // scaleY is (CSS pixels / PDF points) here (inverse of updateBackendCoords)
                            // So: Font Size in CSS Pixels = Font Size in PDF Points * scaleY
                            const fontSizePx = item.fontSize * scaleY;
                            
                            el.style.fontSize = fontSizePx + 'px';
                            el.style.lineHeight = '1';
                            
                            const span = document.createElement('span');
                            span.className = 'text-green-800 font-bold opacity-75';
                            span.textContent = item.date;
                            el.appendChild(span);
                        }
                        
                        container.appendChild(el);
                    });
                    console.log(`[Debug] Successfully rendered ${renderedCount} items to the DOM.`);
                }).catch(err => {
                    console.error('[Debug] Error getting page for rendering items:', err);
                });
            }

            // Fallback: Listen for Livewire DOM updates to ensure container isn't wiped out
            Livewire.hook('morph.updated', ({ el, component }) => {
                // If Livewire morphs the wrapper, re-run our JS rendering
                if (el.id === 'pdf-wrapper' || el.id === 'confirmed-items-container' || el.querySelector('#confirmed-items-container')) {
                    console.log('[Debug] Livewire morph.updated detected on pdf-wrapper or container. Re-rendering items.');
                    // Small timeout to ensure DOM is settled
                    setTimeout(renderConfirmedItems, 50);
                }
            });

            // Signature Pad Logic - Handled by Alpine now, but we need to listen for events
            window.addEventListener('signature-drawn', (e) => {
                const dataUrl = e.detail.data;
                hasDrawnSignature = true;
                currentSignatureId = null;
                
                if (sigImg) {
                    sigImg.src = dataUrl;
                    if (sigBox) {
                        sigBox.style.display = 'block';
                        updateBackendCoords();
                    }
                }
            });

            window.addEventListener('signature-cleared', () => {
                hasDrawnSignature = false;
                if (sigBox) sigBox.style.display = 'none';
            });

            // Listen for tab change
            @this.on('signatureTypeChanged', (type) => {
                if (type === 'draw') {
                    currentSignatureId = null;
                    hasDrawnSignature = false;
                    if (sigBox) sigBox.style.display = 'none';
                } else {
                    hasDrawnSignature = false;
                    @this.get('selectedSignatureId').then(id => {
                        currentSignatureId = id;
                        if (currentSignatureId) {
                            const sig = signatures.find(s => s.id == currentSignatureId);
                            if (sig && sigImg) {
                                sigImg.src = sig.data;
                                if (sigBox) {
                            sigBox.style.display = 'block';
                            updateBackendCoords();
                            updateSignatureLockState();
                        }
                            }
                        } else {
                            if (sigBox) sigBox.style.display = 'none';
                        }
                    });
                }
            });

            if (@js($signatureType) === 'draw') {
                // Alpine will handle init
            }
        });
    </script>
</div>

