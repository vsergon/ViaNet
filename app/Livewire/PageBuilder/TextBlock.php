<?php

namespace App\Livewire\PageBuilder;

use Livewire\Component;

class TextBlock extends Component
{
    public string $content = '';

    public function render()
    {
        return view('livewire.page-builder.text-block');
    }
}
