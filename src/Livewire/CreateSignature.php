<?php

namespace Trae\ESign\Livewire;

use Trae\ESign\Models\Signature;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreateSignature extends Component
{
    use WithFileUploads;

    public $name;
    public $type = 'drawing';
    public $signatureData; // Base64 for both drawing and processed scan
    public $signatureFile; // For scan upload
    public $isScanning = false;
    
    // Image extraction settings (for stamps and signatures)
    public $sensitivity = 200; // 0-255, higher means more is considered "ink"
    public $edgeRefinement = 1; // Unused but kept for UI structure, effectively controlled by transitionBand
    public $outputFormat = 'png'; // png or webp

    protected $rules = [
        'name' => 'required|string|max:255',
        'type' => 'required|in:drawing,scan,stamp',
        'signatureData' => 'required',
        'sensitivity' => 'integer|min:0|max:255',
        'edgeRefinement' => 'integer|min:0|max:3',
        'outputFormat' => 'in:png,webp',
    ];

    public function updatedSignatureFile()
    {
        $this->validateOnly('signatureFile', [
            'signatureFile' => 'image|max:2048',
        ]);
        
        $this->processImage();
    }

    public function updatedSensitivity()
    {
        if ($this->signatureFile && ($this->type === 'stamp' || $this->type === 'scan')) {
            $this->processImage();
        }
    }

    public function updatedEdgeRefinement()
    {
        if ($this->signatureFile && ($this->type === 'stamp' || $this->type === 'scan')) {
            $this->processImage();
        }
    }
    
    public function updatedOutputFormat()
    {
        if ($this->signatureFile && ($this->type === 'stamp' || $this->type === 'scan')) {
            $this->processImage();
        }
    }
    
    private function processImage()
    {
        if (!$this->signatureFile) return;
        
        $this->isScanning = true;
        
        try {
            // Both stamp and scan now use the improved extraction logic
            if ($this->type === 'stamp' || $this->type === 'scan') {
                $this->extractImage();
            }
        } catch (\Exception $e) {
            $this->addError('signatureFile', 'Could not process image: ' . $e->getMessage());
        }

        $this->isScanning = false;
    }

    private function extractImage()
    {
        ini_set('memory_limit', '512M');
        $path = $this->signatureFile->getRealPath();
        $image = null;

        $extension = strtolower($this->signatureFile->getClientOriginalExtension());
        if ($extension === 'jpg' || $extension === 'jpeg') {
            $image = imagecreatefromjpeg($path);
        } elseif ($extension === 'png') {
            $image = imagecreatefrompng($path);
        } elseif ($extension === 'webp') {
            $image = imagecreatefromwebp($path);
        }

        if (!$image) {
            throw new \Exception('Unsupported image format or corrupt file.');
        }

        $width = imagesx($image);
        $height = imagesy($image);

        // Create a new image for the scanned result with full alpha support
        $newImage = imagecreatetruecolor($width, $height);
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        
        // Fill with complete transparency (using white as base color instead of black)
        // This prevents black backgrounds if alpha channel is ignored by some viewers/PDF engines
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefill($newImage, 0, 0, $transparent);

        // Sensitivity determines what is ink/stamp content (0-255)
        // Anything brighter than this is considered background
        $threshold = $this->sensitivity; 

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $rgb = imagecolorat($image, $x, $y);
                
                // Use imagecolorsforindex to safely get RGBA for both truecolor and indexed images
                $colors = imagecolorsforindex($image, $rgb);
                
                // Handle source image transparency if it exists
                if (isset($colors['alpha']) && $colors['alpha'] >= 120) {
                    continue; // Skip already transparent pixels
                }
                
                $r = $colors['red'];
                $g = $colors['green'];
                $b = $colors['blue'];
                
                // Calculate brightness (perceptual luminance)
                $brightness = ($r * 0.299) + ($g * 0.587) + ($b * 0.114);

                if ($brightness < $threshold) {
                    // This is ink/stamp content. Keep original color.
                    // Calculate alpha based on how close it is to the threshold for smooth edges
                    // 0 is fully opaque, 127 is fully transparent
                    $alpha = 0;
                    
                    // Soft edge transition if close to threshold
                    $transitionBand = 30; // width of the transition band in brightness values
                    if ($brightness > ($threshold - $transitionBand)) {
                        $ratio = ($brightness - ($threshold - $transitionBand)) / $transitionBand;
                        $alpha = (int)($ratio * 127);
                    }
                    
                    $color = imagecolorallocatealpha($newImage, $r, $g, $b, $alpha);
                    imagesetpixel($newImage, $x, $y, $color);
                }
            }
        }
        
        // Capture output
        ob_start();
        if ($this->outputFormat === 'webp' && function_exists('imagewebp')) {
            imagewebp($newImage, null, 100);
            $mime = 'image/webp';
        } else {
            imagepng($newImage);
            $mime = 'image/png';
        }
        $data = ob_get_clean();

        // Cleanup
        imagedestroy($image);
        imagedestroy($newImage);

        $this->signatureData = 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    public function save()
    {
        $this->validate();

        Signature::create([
            'user_id' => Auth::id(),
            'name' => $this->name,
            'type' => $this->type,
            'data' => $this->signatureData,
        ]);

        return redirect()->route(config('esign.redirect_route', 'dashboard'))->with('status', 'Signature saved successfully!');
    }

    public function render()
    {
        return view('esign::livewire.create-signature');
    }
}




