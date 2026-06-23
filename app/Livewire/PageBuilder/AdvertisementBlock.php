<?php

namespace App\Livewire\PageBuilder;

use App\Models\Advertisement;
use Livewire\Component;

class AdvertisementBlock extends Component
{
    public ?string $advertisementId = null;

    public function render()
    {
        $advertisement = null;
        if ($this->advertisementId) {
            $advertisement = Advertisement::find($this->advertisementId);
        }

        return view('livewire.page-builder.advertisement-block', [
            'advertisement' => $advertisement,
        ]);
    }
}
