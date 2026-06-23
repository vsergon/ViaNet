<?php

namespace App\Livewire\PageBuilder;

use Livewire\Component;

class ImageBlock extends Component
{
    public string $imageUrl = '';
    public string $altText = '';
    public string $caption = '';

    public function render()
    {
        return view('livewire.page-builder.image-block');
    }
}
