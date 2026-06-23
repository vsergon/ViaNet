<?php

namespace App\Livewire\PageBuilder;

use Livewire\Component;

class HeroBlock extends Component
{
    public string $title = '';
    public string $subtitle = '';
    public string $buttonText = '';
    public string $buttonLink = '';

    public function render()
    {
        return view('livewire.page-builder.hero-block');
    }
}
