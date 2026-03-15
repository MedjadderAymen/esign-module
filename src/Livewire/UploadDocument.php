<?php

namespace Trae\ESign\Livewire;

use Trae\ESign\Models\Document;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class UploadDocument extends Component
{
    use WithFileUploads;

    public $documentFile;

    protected $rules = [
        'documentFile' => 'required|mimes:pdf|max:10240', // 10MB PDF
    ];

    public function save()
    {
        $this->validate();

        $path = $this->documentFile->store('documents', 'local');

        Document::create([
            'user_id' => Auth::id(),
            'name' => $this->documentFile->getClientOriginalName(),
            'path' => $path,
        ]);

        return redirect()->route(config('esign.redirect_route', 'dashboard'))->with('status', 'Document uploaded successfully!');
    }

    public function render()
    {
        return view('esign::livewire.upload-document');
    }
}




