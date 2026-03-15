<?php

namespace Trae\ESign\Livewire;

use Trae\ESign\Models\Signature;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ManageSignatures extends Component
{
    public function deleteSignature($id)
    {
        $signature = Auth::user()->signatures()->findOrFail($id);
        $signature->delete();

        // Force refresh the relationship to ensure the deleted signature is removed from the collection
        Auth::user()->unsetRelation('signatures');

        session()->flash('status', __('Signature deleted successfully.'));
        $this->dispatch('signatureDeleted');
    }

    public function render()
    {
        return view('esign::livewire.manage-signatures', [
            'signatures' => Auth::user()->signatures
        ]);
    }
}




