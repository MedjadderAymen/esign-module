<?php

namespace Trae\ESign\Livewire;

use Trae\ESign\Models\Document;
use Trae\ESign\Models\Signature;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use setasign\Fpdi\Fpdi;

class SignDocument extends Component
{
    public Document $document;
    public $signatures;
    public $selectedSignatureId;
    public $signatureType = 'stored'; // 'stored' or 'draw'
    public $drawnSignature;
    public $posX;
    public $posY;
    public $width = 60; // Increased default width to 60mm
    public $height;
    public $pageNumber = 1;
    
    // Date Feature Properties
    public $activeTab = 'signature'; // 'signature' or 'date'
    public $addDate = false;
    public $customDate;
    public $datePosX;
    public $datePosY;
    public $dateFontSize = 12;

    // Multiple Entries Collection
    public $items = []; // Each item: { type: 'signature|date', page: 1, x: ..., y: ..., w: ..., h: ..., content: ..., date: ..., dateX: ..., dateY: ..., dateSize: ... }
    
    public function mount(Document $document)
    {
        $this->document = $document;
        $this->signatures = Auth::user()->signatures;
        $this->customDate = date('Y-m-d');
    }

    public function updatedAddDate($value)
    {
        $this->dispatch('dateToggled', $value);
    }
    
    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function updatedSelectedSignatureId($value)
    {
        $this->dispatch('selectedSignatureIdUpdated', $value);
    }

    public function updatedSignatureType($value)
    {
        if ($value === 'stored') {
            $this->drawnSignature = null;
        }
        $this->dispatch('signatureTypeChanged', $value);
    }

    public function confirmItem()
    {
        $rules = [];
        
        if ($this->activeTab === 'signature') {
            $rules['posX'] = 'required';
            $rules['posY'] = 'required';
            $rules['width'] = 'required|numeric|min:5';
            
            if ($this->signatureType === 'stored') {
                $rules['selectedSignatureId'] = [
                    'required',
                    \Illuminate\Validation\Rule::exists('signatures', 'id')->where(function ($query) {
                        $query->where('user_id', Auth::id());
                    }),
                ];
            } else {
                $rules['drawnSignature'] = 'required';
            }
        } elseif ($this->activeTab === 'date') {
            if (!$this->addDate) {
                // Must enable date to add it
                $this->addError('addDate', 'Please enable date stamp to add it.');
                return;
            }
            $rules['datePosX'] = 'required';
            $rules['datePosY'] = 'required';
            $rules['customDate'] = 'required|date|before_or_equal:today';
            $rules['dateFontSize'] = 'required|numeric|min:6|max:72';
        }

        $this->validate($rules, [
            'customDate.before_or_equal' => 'Future dates are not allowed.',
            'posX.required' => 'Please place the signature on the document.',
            'datePosX.required' => 'Please place the date on the document.',
        ]);

        $item = [
            'type' => $this->activeTab,
            'page' => $this->pageNumber,
        ];

        if ($this->activeTab === 'signature') {
            $imgData = null;
            if ($this->signatureType === 'stored') {
                $signature = Signature::find($this->selectedSignatureId);
                $imgData = explode(',', $signature->data)[1] ?? $signature->data;
            } else {
                $imgData = explode(',', $this->drawnSignature)[1] ?? $this->drawnSignature;
            }

            $item['x'] = $this->posX;
            $item['y'] = $this->posY;
            $item['w'] = $this->width;
            $item['h'] = $this->height;
            $item['content'] = $imgData;
        } elseif ($this->activeTab === 'date') {
            $item['date'] = $this->customDate;
            $item['x'] = $this->datePosX;
            $item['y'] = $this->datePosY;
            $item['fontSize'] = $this->dateFontSize;
        }

        $this->items[] = $item;
        
        // Reset current input for next entry
        $this->resetInput();
        
        $this->dispatch('itemConfirmed', items: $this->items); // Send updated items to frontend
    }

    public function removeItem($index)
    {
        if (isset($this->items[$index])) {
            unset($this->items[$index]);
            $this->items = array_values($this->items); // Re-index array
            $this->dispatch('itemRemoved', items: $this->items);
        }
    }

    public function resetInput()
    {
        $this->posX = null;
        $this->posY = null;
        $this->datePosX = null;
        $this->datePosY = null;
        // Keep selected signature/date settings for convenience, just reset position
        // Or reset everything if requested "fresh form"
        // Let's keep the user's preference for signature type but clear position to force re-placement
    }

    public function sign()
    {
        if (empty($this->items)) {
            $this->addError('items', 'Please add at least one signature or date to the document.');
            return;
        }
        
        ini_set('memory_limit', '512M');
        
        $imgData = null; // Unused in loop
        
        // PDF Processing
        if (!class_exists('FPDF')) {
            require_once(base_path('vendor/setasign/fpdf/fpdf.php'));
        }
        $pdf = new Fpdi();
        
        // Handle source file
        $tempSourcePath = null;
        $sourcePath = '';
        
        if (Storage::disk('local')->exists($this->document->path)) {
            $path = Storage::disk('local')->path($this->document->path);
            
            // Check if file is a PDF (starts with %PDF-)
            $handle = fopen($path, 'rb');
            $header = fread($handle, 5);
            fclose($handle);

            if ($header === '%PDF-') {
                $sourcePath = $path;
            } else {
                // Encrypted file (legacy)
                try {
                    $encrypted = Storage::disk('local')->get($this->document->path);
                    $content = \Illuminate\Support\Facades\Crypt::decryptString($encrypted);
                    $tempSourcePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'src_' . uniqid() . '.pdf';
                    file_put_contents($tempSourcePath, $content);
                    $sourcePath = $tempSourcePath;
                } catch (\Exception $e) {
                    $this->addError('document', 'Could not decrypt document.');
                    return;
                }
            }
        } else {
            // Unencrypted file (legacy)
            $sourcePath = Storage::disk('public')->path($this->document->path);
            if (!file_exists($sourcePath)) {
                 $this->addError('document', 'Document file not found.');
                 return;
            }
        }

        $pageCount = $pdf->setSourceFile($sourcePath);

        for ($n = 1; $n <= $pageCount; $n++) {
            $tplIdx = $pdf->importPage($n);
            $size = $pdf->getTemplateSize($tplIdx);
            
            $pdf->addPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplIdx);

            foreach ($this->items as $item) {
                if ($item['page'] == $n) {
                    if ($item['type'] === 'signature') {
                        $tempSignPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sign_' . uniqid() . '.png';
                        file_put_contents($tempSignPath, base64_decode($item['content']));
                        
                        // Calculate height if not provided to maintain aspect ratio
                        $sigHeight = $item['h'] ?: 0;
                        
                        $pdf->Image($tempSignPath, $item['x'], $item['y'], $item['w'], $sigHeight, 'PNG');
                        if (file_exists($tempSignPath)) {
                            unlink($tempSignPath);
                        }
                    } elseif ($item['type'] === 'date') {
                        $fontSize = $item['fontSize'] ?: 12;
                        $pdf->SetFont('Helvetica', '', $fontSize);
                        
                        // FPDF X/Y handling for text
                        // Use explicit height based on font size to align top-left correctly
                        // 1 pt = 0.352778 mm
                        $lineHeightMm = $fontSize * 0.352778;
                        
                        $pdf->SetXY($item['x'], $item['y']);
                        $pdf->Cell(0, $lineHeightMm, $item['date'], 0, 0, 'L');
                    }
                }
            }
        }

        $filename = pathinfo($this->document->name, PATHINFO_FILENAME);
        $extension = pathinfo($this->document->name, PATHINFO_EXTENSION);
        
        // Remove existing -Signed suffix if present to avoid duplication
        if (str_ends_with($filename, '-Signed')) {
            $filename = substr($filename, 0, -7);
        }
        
        $displayFilename = $filename . '-Signed' . ($extension ? '.' . $extension : '');
        $newFilename = $filename . '-signed.' . $extension;
        
        $newPath = 'signed/' . uniqid() . '_' . $newFilename;
        
        // Output to temp file
        $tempOutputPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'out_' . uniqid() . '.pdf';
        $pdf->Output('F', $tempOutputPath);
        
        // Store directly
        Storage::disk('local')->put($newPath, file_get_contents($tempOutputPath));
        
        // Cleanup temp files
        if ($tempSourcePath && file_exists($tempSourcePath)) {
            unlink($tempSourcePath);
        }
        if (file_exists($tempOutputPath)) {
            unlink($tempOutputPath);
        }

        $this->document->update([
            'name' => $displayFilename,
            'path' => $newPath,
            'is_signed' => true,
        ]);

        session()->forget('pdf_base64_' . $this->document->id);

        return redirect()->route(config('esign.redirect_route', 'dashboard'))->with('status', 'Document signed successfully!');
    }

    public function render()
    {
        ini_set('memory_limit', '512M');
        $cacheKey = 'pdf_base64_' . $this->document->id;
        
        $pdfBase64 = session()->get($cacheKey);

        if (!$pdfBase64) {
            if (Storage::disk('local')->exists($this->document->path)) {
                $path = Storage::disk('local')->path($this->document->path);

                // Check if file is a PDF (starts with %PDF-)
                $handle = fopen($path, 'rb');
                $header = fread($handle, 5);
                fclose($handle);

                if ($header === '%PDF-') {
                    // Unencrypted PDF
                    $pdfBase64 = base64_encode(file_get_contents($path));
                } else {
                    // Legacy Encrypted
                    try {
                        $encrypted = Storage::disk('local')->get($this->document->path);
                        $content = \Illuminate\Support\Facades\Crypt::decryptString($encrypted);
                        $pdfBase64 = base64_encode($content);
                    } catch (\Exception $e) {
                        // Handle decryption error if necessary
                    }
                }

                if (isset($pdfBase64)) {
                    session()->put($cacheKey, $pdfBase64);
                }
            } else {
                $path = Storage::disk('public')->path($this->document->path);
                if (file_exists($path)) {
                    $pdfBase64 = base64_encode(file_get_contents($path));
                    session()->put($cacheKey, $pdfBase64);
                }
            }
        }

        return view('esign::livewire.sign-document', [
            'pdfBase64' => $pdfBase64
        ]);
    }
}




