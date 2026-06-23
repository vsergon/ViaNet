<?php

namespace App\Livewire\PageBuilder;

use Livewire\Component;

class ButtonBlock extends Component
{
    public string $text = '';
    public string $link = '';
    public string $style = 'primary';

    public function render()
    {
        return view('livewire.page-builder.button-block');
    }
}
